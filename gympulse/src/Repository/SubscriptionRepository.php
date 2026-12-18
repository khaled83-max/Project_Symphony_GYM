<?php

namespace App\Repository;

use App\Entity\MembershipPlan;
use App\Entity\Subscription;
use App\Entity\User;
use App\Enum\SubscriptionStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Subscription>
 */
class SubscriptionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Subscription::class);
    }

    /**
     * @return Subscription[]
     */
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('s')
            ->leftJoin('s.membershipPlan', 'p')
            ->addSelect('p')
            ->andWhere('s.user = :user')
            ->setParameter('user', $user)
            ->orderBy('s.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Subscription[]
     */
    public function findAllWithRelations(?SubscriptionStatus $status = null): array
    {
        $qb = $this->createQueryBuilder('s')
            ->leftJoin('s.user', 'u')
            ->addSelect('u')
            ->leftJoin('s.membershipPlan', 'p')
            ->addSelect('p')
            ->orderBy('s.createdAt', 'DESC');

        if ($status) {
            $qb->andWhere('s.status = :status')->setParameter('status', $status);
        }

        return $qb->getQuery()->getResult();
    }

    public function getTotalRevenue(): float
    {
        $result = $this->createQueryBuilder('s')
            ->select('COALESCE(SUM(s.totalPrice), 0)')
            ->andWhere('s.status IN (:statuses)')
            ->setParameter('statuses', [SubscriptionStatus::ACTIVE, SubscriptionStatus::EXPIRED])
            ->getQuery()
            ->getSingleScalarResult();

        return (float) $result;
    }

    public function countByStatus(): array
    {
        $rows = $this->createQueryBuilder('s')
            ->select('s.status AS status', 'COUNT(s.id) AS total')
            ->groupBy('s.status')
            ->getQuery()
            ->getResult();

        $result = [];
        foreach (SubscriptionStatus::cases() as $case) {
            $result[$case->value] = 0;
        }
        foreach ($rows as $row) {
            $key = $row['status'] instanceof SubscriptionStatus ? $row['status']->value : (string) $row['status'];
            $result[$key] = (int) $row['total'];
        }
        return $result;
    }

    /**
     * Monthly revenue for the last N months.
     *
     * @return array<int, array{label: string, revenue: float}>
     */
    public function getMonthlyRevenue(int $months = 6): array
    {
        $start = (new \DateTimeImmutable('first day of this month'))->modify(sprintf('-%d months', $months - 1));

        $rows = $this->createQueryBuilder('s')
            ->select("SUBSTRING(s.createdAt, 1, 7) AS ym", 'COALESCE(SUM(s.totalPrice), 0) AS revenue')
            ->andWhere('s.createdAt >= :start')
            ->andWhere('s.status IN (:statuses)')
            ->setParameter('start', $start)
            ->setParameter('statuses', [SubscriptionStatus::ACTIVE, SubscriptionStatus::EXPIRED])
            ->groupBy('ym')
            ->orderBy('ym', 'ASC')
            ->getQuery()
            ->getResult();

        $indexed = [];
        foreach ($rows as $row) {
            $indexed[$row['ym']] = (float) $row['revenue'];
        }

        $result = [];
        for ($i = 0; $i < $months; $i++) {
            $month = $start->modify(sprintf('+%d months', $i));
            $key = $month->format('Y-m');
            $result[] = [
                'label' => $month->format('M Y'),
                'revenue' => $indexed[$key] ?? 0.0,
            ];
        }

        return $result;
    }

    /**
     * Count subscriptions for a specific plan (used for safe delete).
     *
     * @return int
     */
    public function countByPlan(MembershipPlan $plan): int
    {
        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->where('s.membershipPlan = :plan')
            ->setParameter('plan', $plan)
            ->getQuery()
            ->getSingleScalarResult();
    }
}