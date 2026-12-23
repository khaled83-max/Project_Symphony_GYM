<?php

namespace App\Repository;

use App\Entity\CalorieLog;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CalorieLog>
 */
class CalorieLogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CalorieLog::class);
    }

    /** @return CalorieLog[] */
    public function search(string $client, string $food, string $from, string $to): array
    {
        $qb = $this->createQueryBuilder('c')->join('c.user', 'u')->addSelect('u')
            ->orderBy('c.loggedDate', 'DESC')->addOrderBy('c.id', 'DESC');
        if ('' !== $client) {
            $qb->andWhere('u.name LIKE :client OR u.email LIKE :client')->setParameter('client', '%'.$client.'%');
        }
        if ('' !== $food) {
            $qb->andWhere('c.foodName LIKE :food')->setParameter('food', '%'.$food.'%');
        }
        if ('' !== $from) {
            $qb->andWhere('c.loggedDate >= :start')->setParameter('start', $from);
        }
        if ('' !== $to) {
            $qb->andWhere('c.loggedDate <= :end')->setParameter('end', $to);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * @return CalorieLog[]
     */
    public function findByUserAndDate(User $user, \DateTimeImmutable $date): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.user = :user')
            ->andWhere('c.loggedDate = :date')
            ->setParameter('user', $user)
            ->setParameter('date', $date->format('Y-m-d'))
            ->orderBy('c.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return CalorieLog[]
     */
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.user = :user')
            ->setParameter('user', $user)
            ->orderBy('c.loggedDate', 'DESC')
            ->addOrderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Daily totals for the current day.
     *
     * @return array{calories: int, protein: float, carbs: float, fat: float}
     */
    public function getTodayTotals(User $user): array
    {
        return $this->getDailyTotals($user, new \DateTimeImmutable('today'));
    }

    public function getDailyTotals(User $user, \DateTimeImmutable $date): array
    {
        $row = $this->createQueryBuilder('c')
            ->select('COALESCE(SUM(c.calories), 0) AS calories', 'COALESCE(SUM(c.proteinG), 0) AS protein', 'COALESCE(SUM(c.carbsG), 0) AS carbs', 'COALESCE(SUM(c.fatG), 0) AS fat')
            ->andWhere('c.user = :user')
            ->andWhere('c.loggedDate = :date')
            ->setParameter('user', $user)
            ->setParameter('date', $date->format('Y-m-d'))
            ->getQuery()
            ->getOneOrNullResult();

        return [
            'calories' => (int) ($row['calories'] ?? 0),
            'protein' => (float) ($row['protein'] ?? 0),
            'carbs' => (float) ($row['carbs'] ?? 0),
            'fat' => (float) ($row['fat'] ?? 0),
        ];
    }

    /**
     * 7-day daily summary for chart. Missing days are filled with zero.
     *
     * @return array<int, array{date: string, label: string, calories: int, protein: float, carbs: float, fat: float}>
     */
    public function getDailySummary(User $user, int $days = 7): array
    {
        $start = (new \DateTimeImmutable('today'))->modify(sprintf('-%d days', $days - 1));

        $rows = $this->createQueryBuilder('c')
            ->select('c.loggedDate AS date', 'SUM(c.calories) AS calories', 'SUM(c.proteinG) AS protein', 'SUM(c.carbsG) AS carbs', 'SUM(c.fatG) AS fat')
            ->andWhere('c.user = :user')
            ->andWhere('c.loggedDate >= :start')
            ->setParameter('user', $user)
            ->setParameter('start', $start->format('Y-m-d'))
            ->groupBy('c.loggedDate')
            ->orderBy('c.loggedDate', 'ASC')
            ->getQuery()
            ->getResult();

        $indexed = [];
        foreach ($rows as $row) {
            $date = $row['date'] instanceof \DateTimeInterface ? $row['date']->format('Y-m-d') : (string) $row['date'];
            $indexed[$date] = $row;
        }

        $summary = [];
        for ($i = 0; $i < $days; $i++) {
            $day = $start->modify(sprintf('+%d days', $i));
            $key = $day->format('Y-m-d');
            $row = $indexed[$key] ?? null;
            $summary[] = [
                'date' => $key,
                'label' => $day->format('D'),
                'calories' => (int) ($row['calories'] ?? 0),
                'protein' => (float) ($row['protein'] ?? 0),
                'carbs' => (float) ($row['carbs'] ?? 0),
                'fat' => (float) ($row['fat'] ?? 0),
            ];
        }

        return $summary;
    }
}
