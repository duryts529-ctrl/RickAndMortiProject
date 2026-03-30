<?php

namespace App\Controller;

use App\Entity\Episode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class EpisodeController
{
    public function __construct(
        private EntityManagerInterface $em
    ) {}

    #[Route('/api/episodes', methods: ['GET'])]
    public function getEpisodes(Request $request): JsonResponse
    {
        // Запрос для эпизодов
        $qb = $this->em->createQueryBuilder();
        $qb->select('e')
            ->from(Episode::class, 'e');

        // Фильтрация
        if ($season = $request->query->get('season')) {
            $qb->andWhere('e.season = :season')
                ->setParameter('season', (int)$season);
        }
        if ($charId = $request->query->get('character_id')) {
            $qb->leftJoin('e.characters', 'c')
                ->andWhere('c.id = :charId')
                ->setParameter('charId', (int)$charId);
        }
        if ($dateFrom = $request->query->get('date_from')) {
            $qb->andWhere('e.airDate >= :dateFrom')
                ->setParameter('dateFrom', $dateFrom);
        }

        // Сортировка
        $sort = $request->query->get('sort', 'date');
        $order = strtoupper($request->query->get('order', 'DESC'));

        if ($sort === 'rating') {
            $qb->leftJoin('e.reviews', 'r')
                ->addSelect('AVG(r.rating) as HIDDEN avg_rating')
                ->groupBy('e.id')
                ->orderBy('avg_rating', $order);
        } else {
            $qb->orderBy('e.airDate', $order);
        }

        // Пагинация
        $page = max(1, $request->query->getInt('page', 1));
        $limit = max(1, $request->query->getInt('limit', 10));
        $offset = ($page - 1) * $limit;

        $qb->setFirstResult($offset)
            ->setMaxResults($limit);

        // Выполняем запрос эпизодов
        $episodes = $qb->getQuery()->getResult();
        $episodeIds = array_map(fn($e) => $e->getId(), $episodes);

        // Связи

        // Загружаем персонажей
        $charactersByEpisode = [];
        if (!empty($episodeIds)) {
            $characters = $this->em->getRepository(\App\Entity\Character::class)
                ->createQueryBuilder('c')
                ->join('c.episodes', 'e')
                ->where('e.id IN (:ids)')
                ->setParameter('ids', $episodeIds)
                ->getQuery()
                ->getResult();

            foreach ($characters as $character) {
                foreach ($character->getEpisodes() as $episode) {
                    $charactersByEpisode[$episode->getId()][] = $character;
                }
            }
        }

        // Загружаем отзывы
        $reviewsByEpisode = [];
        if (!empty($episodeIds)) {
            $reviews = $this->em->getRepository(\App\Entity\Review::class)
                ->findBy(['episode' => $episodeIds]);

            foreach ($reviews as $review) {
                $epId = $review->getEpisode()->getId();
                $reviewsByEpisode[$epId][] = $review;
            }
        }

        // Формируем ответ
        $data = [];
        foreach ($episodes as $episode) {
            $episodeId = $episode->getId();

            $characters = array_map(fn($c) => [
                'id' => $c->getId(),
                'name' => $c->getName(),
                'status' => $c->getStatus(),
                'gender' => $c->getGender(),
            ], $charactersByEpisode[$episodeId] ?? []);

            $reviews = array_map(fn($r) => [
                'id' => $r->getId(),
                'author' => $r->getAuthor(),
                'text' => $r->getText(),
                'rating' => $r->getRating(),
                'publishedAt' => $r->getPublishedAt()?->format('Y-m-d H:i:s'),
            ], $reviewsByEpisode[$episodeId] ?? []);

            $avgRating = !empty($reviews)
                ? round(array_sum(array_column($reviews, 'rating')) / count($reviews), 1)
                : 0;

            $data[] = [
                'id' => $episodeId,
                'name' => $episode->getName(),
                'season' => $episode->getSeason(),
                'episodeNumber' => $episode->getEpisodeNumber(),
                'airDate' => $episode->getAirDate()?->format('Y-m-d'),
                'averageRating' => $avgRating,
                'characters' => $characters,
                'reviews' => $reviews,
            ];
        }

        // Считаем общее количество для пагинации
        $totalQb = $this->em->createQueryBuilder();
        $totalQb->select('COUNT(DISTINCT e.id)')
            ->from(Episode::class, 'e');

        if ($season = $request->query->get('season')) {
            $totalQb->andWhere('e.season = :season')
                ->setParameter('season', (int)$season);
        }
        if ($charId = $request->query->get('character_id')) {
            $totalQb->leftJoin('e.characters', 'c')
                ->andWhere('c.id = :charId')
                ->setParameter('charId', (int)$charId);
        }
        if ($dateFrom = $request->query->get('date_from')) {
            $totalQb->andWhere('e.airDate >= :dateFrom')
                ->setParameter('dateFrom', $dateFrom);
        }

        $total = (int)$totalQb->getQuery()->getSingleScalarResult();

        // Возвращаем ответ
        return new JsonResponse([
            'data' => $data,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => (int)ceil($total / $limit),
            ],
        ]);
    }
}
