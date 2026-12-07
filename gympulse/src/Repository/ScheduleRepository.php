<?php

namespace App\Repository;

use App\Entity\Activity;
use App\Entity\Schedule;
use App\Enum\ActivityCategory;
use App\Enum\DayOfWeek;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Schedule>
 */
class ScheduleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Schedule::class);
    }

    /**
     * @return Schedule[]
     */
    public function findAllOrdered(?DayOfWeek $day = null): array
    {
        $qb = $this->createQueryBuilder('s')
            ->leftJoin('s.activity', 'a')
            ->addSelect('a')
            ->leftJoin('a.trainer', 't')
            ->addSelect('t')
            ->orderBy('s.startTime', 'ASC');

        if ($day) {
            $qb->andWhere('s.dayOfWeek = :day')->setParameter('day', $day);
        }

        $schedules = $qb->getQuery()->getResult();

        // Sort by weekday order then start time (ENUM ordering via PHP)
        usort($schedules, function (Schedule $a, Schedule $b) {
            $dayA = $a->getDayOfWeek()?->getOrder() ?? 0;
            $dayB = $b->getDayOfWeek()?->getOrder() ?? 0;
            if ($dayA === $dayB) {
                return ($a->getStartTime()?->format('H:i') ?? '') <=> ($b->getStartTime()?->format('H:i') ?? '');
            }
            return $dayA <=> $dayB;
        });

        return $schedules;
    }

    /**
     * Group schedules by day for the weekly timetable.
     *
     * @return array<string, Schedule[]>
     */
    public function getGroupedByDay(): array
    {
        $grouped = [];
        foreach (DayOfWeek::getOrderedCases() as $day) {
            $grouped[$day->value] = [];
        }

        foreach ($this->findAllOrdered() as $schedule) {
            if ($schedule->getDayOfWeek()) {
                $grouped[$schedule->getDayOfWeek()->value][] = $schedule;
            }
        }

        return $grouped;
    }

    public function countConfirmedBookingsForSchedule(int $scheduleId): int
    {
        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(b.id)')
            ->join('s.bookings', 'b')
            ->where('s.id = :id')
            ->andWhere('b.status = :confirmed')
            ->setParameter('id', $scheduleId)
            ->setParameter('confirmed', \App\Enum\BookingStatus::CONFIRMED)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Weekly slots for a single activity, ordered by weekday then start time.
     *
     * @return Schedule[]
     */
    public function findByActivityOrdered(Activity $activity): array
    {
        $schedules = $this->createQueryBuilder('s')
            ->andWhere('s.activity = :activity')
            ->setParameter('activity', $activity)
            ->getQuery()
            ->getResult();

        usort($schedules, static function (Schedule $a, Schedule $b): int {
            $dayA = $a->getDayOfWeek()?->getOrder() ?? 0;
            $dayB = $b->getDayOfWeek()?->getOrder() ?? 0;

            if ($dayA === $dayB) {
                return ($a->getStartTime()?->format('H:i') ?? '') <=> ($b->getStartTime()?->format('H:i') ?? '');
            }

            return $dayA <=> $dayB;
        });

        return $schedules;
    }

    /**
     * @return Schedule[]
     */
    public function findFiltered(
        ?DayOfWeek $day = null,
        ?int $activityId = null,
        ?ActivityCategory $category = null
    ): array {
        $qb = $this->createQueryBuilder('s')
            ->leftJoin('s.activity', 'a')
            ->addSelect('a')
            ->leftJoin('a.trainer', 't')
            ->addSelect('t')
            ->leftJoin('s.bookings', 'b')
            ->addSelect('b');

        if ($day) {
            $qb->andWhere('s.dayOfWeek = :day')->setParameter('day', $day);
        }
        if ($activityId) {
            $qb->andWhere('a.id = :activityId')->setParameter('activityId', $activityId);
        }
        if ($category) {
            $qb->andWhere('a.category = :category')->setParameter('category', $category);
        }

        $schedules = $qb->getQuery()->getResult();

        usort($schedules, static function (Schedule $a, Schedule $b): int {
            $dayA = $a->getDayOfWeek()?->getOrder() ?? 0;
            $dayB = $b->getDayOfWeek()?->getOrder() ?? 0;

            if ($dayA === $dayB) {
                return ($a->getStartTime()?->format('H:i') ?? '') <=> ($b->getStartTime()?->format('H:i') ?? '');
            }

            return $dayA <=> $dayB;
        });

        return $schedules;
    }

    public function existsSlot(
        Activity $activity,
        DayOfWeek $dayOfWeek,
        \DateTimeImmutable $startTime,
        ?int $excludeId = null
    ): bool {
        $qb = $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->andWhere('s.activity = :activity')
            ->andWhere('s.dayOfWeek = :day')
            ->andWhere('s.startTime = :startTime')
            ->setParameter('activity', $activity)
            ->setParameter('day', $dayOfWeek)
            ->setParameter('startTime', $startTime);

        if ($excludeId !== null) {
            $qb->andWhere('s.id != :excludeId')->setParameter('excludeId', $excludeId);
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }
}