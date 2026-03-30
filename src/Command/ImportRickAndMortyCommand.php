<?php

namespace App\Command;

use App\Entity\{Character, Episode, Review};
use App\Service\SentimentService;
use Doctrine\ORM\EntityManagerInterface;
use Faker\Factory;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[AsCommand(name: 'app:import-data')]
class ImportRickAndMortyCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $em,
        private HttpClientInterface $httpClient,
        private SentimentService $sentimentService
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new \Symfony\Component\Console\Style\SymfonyStyle($input, $output);
        $io->title('Импорт данных из Rick and Morty API');

        $io->section('Загрузка персонажей...');
        $charData = $this->httpClient->request('GET', 'https://rickandmortyapi.com/api/character')->toArray();

        foreach ($charData['results'] as $data) {
            $char = new Character();
            $char->setName($data['name']);
            $char->setStatus($data['status'] ?? 'unknown');
            $char->setGender($data['gender'] ?? 'unknown');
            $char->setUrl($data['url']);
            $this->em->persist($char);
        }
        $this->em->flush();
        $io->success(sprintf('Загружено %d персонажей', count($charData['results'])));

        $io->section('Загрузка эпизодов...');
        $epData = $this->httpClient->request('GET', 'https://rickandmortyapi.com/api/episode')->toArray();

        foreach ($epData['results'] as $data) {
            $episode = new Episode();
            $episode->setName($data['name']);
            $episode->setAirDate(new \DateTimeImmutable($data['air_date']));
            $episode->setUrl($data['url']);

            if (preg_match('/S(\d+)E(\d+)/', $data['episode'], $matches)) {
                $episode->setSeason((int)$matches[1]);
                $episode->setEpisodeNumber((int)$matches[2]);
            }

            $this->em->persist($episode);
        }
        $this->em->flush();
        $io->success(sprintf('Загружено %d эпизодов', count($epData['results'])));

        $io->section('Связывание персонажей с эпизодами...');

        // Индексируем персонажей по url (из api)
        $charByUrl = [];
        foreach ($this->em->getRepository(Character::class)->findAll() as $char) {
            $charByUrl[$char->getUrl()] = $char;
        }

        $totalLinks = 0;
        foreach ($epData['results'] as $epApiData) {
            // Находим эпизод по имени
            $episode = $this->em->getRepository(Episode::class)
                ->findOneBy(['name' => $epApiData['name']]);

            if (!$episode) continue;

            // Связываем персонажей из этого эпизода
            foreach ($epApiData['characters'] as $charUrl) {
                $character = $charByUrl[$charUrl] ?? null;
                if ($character && !$episode->getCharacters()->contains($character)) {
                    $episode->addCharacter($character);
                    $totalLinks++;
                }
            }
        }

        $this->em->flush();
        $io->success(sprintf('Создано %d связей персонаж-эпизод', $totalLinks));

        $io->section('Генерация отзывов с Faker...');
        $faker = Factory::create('ru_RU');
        $episodes = $this->em->getRepository(Episode::class)->findAll();
        $totalReviews = 0;

        foreach ($episodes as $episode) {
            $count = random_int(50, 500);

            for ($i = 0; $i < $count; $i++) {
                $review = new Review();
                $review->setAuthor($faker->name());
                $review->setText($faker->paragraph());
                $review->setPublishedAt(\DateTimeImmutable::createFromMutable(
                    $faker->dateTimeBetween('-1 year', 'now')
                ));
                $review->setEpisode($episode);
                $review->setRating($this->sentimentService->calculateRating($review->getText()));

                $this->em->persist($review);
                $totalReviews++;
            }

            if ($totalReviews % 20 === 0) {
                $this->em->flush();
                $this->em->clear();
            }
        }

        $this->em->flush();
        $this->em->clear();

        $io->success(sprintf('Сгенерировано %d отзывов!', $totalReviews));
        $io->success('Данные успешно импортированы!');

        return Command::SUCCESS;
    }
}
