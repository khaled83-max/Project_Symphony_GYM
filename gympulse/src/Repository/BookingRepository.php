<?php

namespace App\Repository;

use App\Entity\Booking;
use App\Entity\Schedule;
use App\Entity\User;
use App\Enum\BookingStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Booking>
 */
class BookingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Booking::class);
    }

    /**
     * @return Booking[]
     */
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('b')
            ->leftJoin('b.schedule', 's')
            ->addSelect('s')
            ->leftJoin('s.activity', 'a')
            ->addSelect('a')
            ->andWhere('b.user = :user')
            ->setParameter('user', $user)
            ->orderBy('b.bookedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Booking[]
     */
    public function findAllWithRelations(?BookingStatus $status = null): array
    {
        $qb = $this->createQueryBuilder('b')
            ->leftJoin('b.user', 'u')
            ->addSelect('u')
            ->leftJoin('b.schedule', 's')
            ->addSelect('s')
            ->leftJoin('s.activity', 'a')
            ->addSelect('a')
            ->orderBy('b.bookedAt', 'DESC');

        if ($status) {
            $qb->andWhere('b.status = :status')->setParameter('status', $status);
        }

        return $qb->getQuery()->getResult();
    }

    public function findActiveForUserAndSchedule(User $user, Schedule $schedule): ?Booking
    {
        return $this->createQueryBuilder('b')
            ->andWhere('b.user = :user')
            ->andWhere('b.schedule = :schedule')
            ->andWhere('b.status = :status')
            ->setParameter('user', $user)
            ->setParameter('schedule', $schedule)
            ->setParameter('status', BookingStatus::CONFIRMED)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findLatestForUserAndSchedule(User $user, Schedule $schedule): ?Booking
    {
        return $this->createQueryBuilder('b')
            ->andWhere('b.user = :user')
            ->andWhere('b.schedule = :schedule')
            ->setParameter('user', $user)
            ->setParameter('schedule', $schedule)
            ->orderBy('b.id', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function countConfirmed(): int
    {
        return (int) $this->createQueryBuilder('b')
            ->select('COUNT(b.id)')
            ->andWhere('b.status = :status')
            ->setParameter('status', BookingStatus::CONFIRMED)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countConfirmedForUser(User $user): int
    {
        return (int) $this->createQueryBuilder('b')
            ->select('COUNT(b.id)')
            ->andWhere('b.user = :user')
            ->andWhere('b.status = :status')
            ->setParameter('user', $user)
            ->setParameter('status', BookingStatus::CONFIRMED)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countByStatus(): array
    {
        $rows = $this->createQueryBuilder('b')
            ->select('b.status AS status', 'COUNT(b.id) AS total')
            ->groupBy('b.status')
            ->getQuery()
            ->getResult();

        $result = ['confirmed' => 0, 'cancelled' => 0];
        foreach ($rows as $row) {
            $key = $row['status'] instanceof BookingStatus ? $row['status']->value : (string) $row['status'];
            $result[$key] = (int) $row['total'];
        }
        return $result;
    }

    /**
     * @return Booking[]
     */
    public function findRecentConfirmed(int $limit = 8): array
    {
        return $this->createQueryBuilder('b')
            ->leftJoin('b.user', 'u')
            ->addSelect('u')
            ->leftJoin('b.schedule', 's')
            ->addSelect('s')
            ->leftJoin('s.activity', 'a')
            ->addSelect('a')
            ->andWhere('b.status = :status')
            ->setParameter('status', BookingStatus::CONFIRMED)
            ->orderBy('b.bookedAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}