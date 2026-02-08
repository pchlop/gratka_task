<?php

declare(strict_types= 1);

namespace App\Service;

use App\Entity\Photo;
use App\Entity\User;
use App\Repository\PhotoRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpKernel\Log\Logger;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class PhotoImportService {

    public function __construct(
        private EntityManagerInterface $em,
        private HttpClientInterface $client, 
        private LoggerInterface $logger,
        private PhotoRepository $photoRepository
    ) {}

    public function fetchPhotosFromApi(string $apiToken): ?array 
    {
        try {
            $response = $this->client->request('GET', 'http://phoenix:4000/api/photos', [    
                'headers' => [
                    'access-token' => $apiToken,
                    'Accept' => 'application/json',
                ],
                'timeout' => 10,
            ]);

            if ($response->getStatusCode() === 200) {
                return $response->toArray()['photos'] ?? [];
            }
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());
        }

        return null;
    }

    public function importPhotos(User $user, array $photosData): void 
    {
        foreach ($photosData as $photoData) {
            $existingPhoto = $this->photoRepository->findOneBy(['imageUrl' => $photoData['photo_url']]);

            if ($existingPhoto === null) {
                $photo = new Photo();
                $photo->setImageUrl($photoData['photo_url'] ?? '');
                $photo->setLocation($photoData['location'] ?? '');
                $photo->setDescription($photoData['description'] ?? '');
                $photo->setCamera($photoData['camera'] ?? '');
                $photo->setTakenAt(new \DateTimeImmutable($photoData['taken_at']));

                $photo->setUser($user);
                $user->addPhoto($photo);

                $this->em->persist($photo);
            }
        }

        $this->em->flush();
    }
}