<?php

namespace App\Repository;

use App\Entity\Activity;
use App\Enum\ActivityCategory;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Activity>
 */

class ActivityRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
          parent::__construct($registry, Activity::class);
    }

    /**
     * Dynamic search + filtering for the front catalog and admin list.
     *
     * @return Activity[]
     */
    public function search(?string $term = null, ?ActivityCategory $category = null, ?int $trainerId = null, ?int $maxDuration = null): array
    {
        $qb = $this->createQueryBuilder('a')
            ->leftJoin('a.trainer', 't')
            ->addSelect('t')
            ->orderBy('a.title', 'ASC');

        if ($term) {
            $qb->andWhere('a.title LIKE :term OR a.description LIKE :term OR t.fullName LIKE :term')
                ->setParameter('term', '%' . $term . '%');
        }

        if ($category) {
            $qb->andWhere('a.category = :category')
                ->setParameter('category', $category);
        }

        if ($trainerId) {
            $qb->andWhere('t.id = :trainerId')
                ->setParameter('trainerId', $trainerId);
        }

        if (null !== $maxDuration) {
            $qb->andWhere('a.durationMin <= :maxDuration')
                ->setParameter('maxDuration', $maxDuration);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Top booked activities based on confirmed bookings.
     *
     * @return array<int, array{activity: Activity, total: int}>
     */
    public function findTopBooked(int $limit = 5): array
    {
        $rows = $this->createQueryBuilder('a')
            ->select('a AS activity', 'COUNT(b.id) AS total')
            ->join('a.schedules', 's')
            ->join('s.bookings', 'b')
            ->where('b.status = :confirmed')
            ->setParameter('confirmed', \App\Enum\BookingStatus::CONFIRMED)
            ->groupBy('a.id')
            ->orderBy('total', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return $rows;
    }

    /**
     * @return ActivityCategory[] categories that actually have activities
     */
    public function findUsedCategories(): array
    {
        $values = $this->createQueryBuilder('a')
            ->select('DISTINCT a.category')
            ->getQuery()
            ->getSingleColumnResult();

        return array_map(fn ($v) => $v instanceof ActivityCategory ? $v : ActivityCategory::from($v), $values);
    }
}