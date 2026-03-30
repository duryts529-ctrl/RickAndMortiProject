<?php

namespace App\Controller;

use App\Entity\{Episode, Review};
use App\Service\SentimentService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/episodes')]
class ReviewController
{
    public function __construct(
        private EntityManagerInterface $em,
        private SentimentService $sentimentService
    ) {}

    #[Route('/{id}/reviews', methods: ['POST'])]
    public function addReview(Request $request, int $id): JsonResponse
    {
        // Получаем и парсим JSON
        $rawContent = $request->getContent();
        $data = json_decode($rawContent, true);

        // Проверяем ошибки парсинга
        if (json_last_error() !== JSON_ERROR_NONE) {
            return new JsonResponse([
                'error' => 'Invalid JSON: ' . json_last_error_msg()
            ], 400);
        }

        // Проверяем что $data — массив
        if (!is_array($data)) {
            return new JsonResponse(['error' => 'Request body must be JSON object'], 400);
        }

        // Валидация
        $author = trim($data['author'] ?? '');
        $text = trim($data['text'] ?? '');

        if ($author === '' || $text === '') {
            return new JsonResponse(['error' => 'Author and text are required'], 400);
        }

        // Ищем эпизод
        $episode = $this->em->getRepository(Episode::class)->find($id);
        if (!$episode) {
            return new JsonResponse(['error' => 'Episode not found'], 404);
        }

        // Создание отзыва
        $review = new Review();
        $review->setAuthor($author);
        $review->setText($text);
        $review->setPublishedAt(new \DateTimeImmutable());
        $review->setEpisode($episode);
        $review->setRating($this->sentimentService->calculateRating($text));

        // Сохр
        $this->em->persist($review);
        $this->em->flush();

        // Возвращаем отв
        return new JsonResponse([
            'id' => $review->getId(),
            'author' => $review->getAuthor(),
            'text' => $review->getText(),
            'rating' => $review->getRating(),
            'publishedAt' => $review->getPublishedAt()->format('Y-m-d H:i:s'),
            'episode' => [
                'id' => $episode->getId(),
                'name' => $episode->getName(),
            ],
        ], 201);
    }
}
