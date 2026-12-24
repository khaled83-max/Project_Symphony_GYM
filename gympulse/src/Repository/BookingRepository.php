<?php

namespace App\Repository;

use App\Entity\Activity;
use App\Entity\Booking;
use App\Entity\Schedule;
use App\Entity\User;
use App\Enum\BookingStatus;
use App\Enum\DayOfWeek;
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

    /**
     * Highest number of confirmed bookings held by any single slot of an activity.
     */
    public function maxConfirmedPerSlot(Activity $activity): int
    {
        $counts = $this->createQueryBuilder('b')
            ->select('COUNT(b.id)')
            ->join('b.schedule', 's')
            ->andWhere('s.activity = :activity')
            ->andWhere('b.status = :status')
            ->setParameter('activity', $activity)
            ->setParameter('status', BookingStatus::CONFIRMED)
            ->groupBy('s.id')
            ->getQuery()
            ->getSingleColumnResult();

        return $counts ? (int) max($counts) : 0;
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

    /**
     * @return Booking[]
     */
    public function findByUserFiltered(User $user, ?BookingStatus $status = null): array
    {
        $qb = $this->createQueryBuilder('b')
            ->leftJoin('b.schedule', 's')
            ->addSelect('s')
            ->leftJoin('s.activity', 'a')
            ->addSelect('a')
            ->leftJoin('a.trainer', 't')
            ->addSelect('t')
            ->andWhere('b.user = :user')
            ->setParameter('user', $user)
            ->orderBy('b.bookedAt', 'DESC');

        if ($status !== null) {
            $qb->andWhere('b.status = :status')->setParameter('status', $status);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * @return array<int, Booking> keyed by schedule ID
     */
    public function findConfirmedMapForUser(User $user): array
    {
        $bookings = $this->createQueryBuilder('b')
            ->leftJoin('b.schedule', 's')
            ->addSelect('s')
            ->andWhere('b.user = :user')
            ->andWhere('b.status = :status')
            ->setParameter('user', $user)
            ->setParameter('status', BookingStatus::CONFIRMED)
            ->getQuery()
            ->getResult();

        $map = [];
        foreach ($bookings as $booking) {
            $scheduleId = $booking->getSchedule()?->getId();
            if ($scheduleId !== null) {
                $map[$scheduleId] = $booking;
            }
        }

        return $map;
    }

    /**
     * @return Booking[]
     */
    public function findAdminFiltered(
        ?BookingStatus $status = null,
        ?int $activityId = null,
        ?DayOfWeek $day = null,
        ?string $term = null
    ): array {
        $qb = $this->createQueryBuilder('b')
            ->leftJoin('b.user', 'u')
            ->addSelect('u')
            ->leftJoin('b.schedule', 's')
            ->addSelect('s')
            ->leftJoin('s.activity', 'a')
            ->addSelect('a')
            ->leftJoin('a.trainer', 't')
            ->addSelect('t')
            ->orderBy('b.bookedAt', 'DESC');

        if ($status !== null) {
            $qb->andWhere('b.status = :status')->setParameter('status', $status);
        }
        if ($activityId !== null) {
            $qb->andWhere('a.id = :activityId')->setParameter('activityId', $activityId);
        }
        if ($day !== null) {
            $qb->andWhere('s.dayOfWeek = :day')->setParameter('day', $day);
        }
        if ($term !== null && trim($term) !== '') {
            $qb->andWhere('LOWER(u.name) LIKE :term OR LOWER(u.email) LIKE :term')
                ->setParameter('term', '%' . mb_strtolower(trim($term)) . '%');
        }

        return $qb->getQuery()->getResult();
    }
}