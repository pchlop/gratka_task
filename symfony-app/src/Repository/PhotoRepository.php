<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Photo;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class PhotoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Photo::class);
    }

    public function findAllWithUsers(): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.user', 'u')
            ->addSelect('u')
            ->orderBy('p.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findFilteredWithUsers(array $filters = []): array
    {
        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.user', 'u')
            ->addSelect('u');

        if (!empty($filters['location'])) {
            $qb->andWhere('p.location = :location')
                ->setParameter('location', $filters['location']);
        }

        if (!empty($filters['camera'])) {
            $qb->andWhere('p.camera = :camera')
                ->setParameter('camera', $filters['camera']);
        }

        if (!empty($filters['username'])) {
            $qb->andWhere('u.username = :username')
            ->setParameter('username', $filters['username']);
        }

        if (!empty($filters['description'])) {
            $qb->andWhere('LOWER(p.description) LIKE LOWER(:description)')
                ->setParameter('description', '%'. $filters['description'] . '%');
        }

        if (!empty($filters['taken_at'])) {
            $date = new \DateTime($filters['taken_at']);
            $start = $date->format('Y-m-d 00:00:00');
            $end = $date->format('Y-m-d 23:59:59');
            
            $qb->andWhere('p.takenAt BETWEEN :start_date AND :end_date')
                ->setParameter('start_date', $start)
                ->setParameter('end_date', $end);
        }

        return $qb->getQuery()->getResult();
    }

    public function getFilterOptions(): array 
    {
        return [
            'locations' => array_column($this->createQueryBuilder('p')
                ->select('DISTINCT p.location')
                ->orderBy('p.location','ASC')
                ->getQuery()->getResult(), 'location'),

            'cameras' => array_column($this->createQueryBuilder('p')
                ->select('DISTINCT p.camera')
                ->orderBy('p.camera', 'ASC')
                ->getQuery()->getResult(), 'camera'),

            'usernames' => array_column($this->createQueryBuilder('p')
                ->select('DISTINCT u.username AS username')
                ->innerJoin('p.user', 'u')
                ->orderBy('u.username', 'ASC')
                ->getQuery()
                ->getResult(), 'username'),
        ];
    }
}
