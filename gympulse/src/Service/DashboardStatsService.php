<?php

namespace App\Service;

use App\Entity\Activity;
use App\Entity\Booking;
use App\Entity\CalorieLog;
use App\Entity\Food;
use App\Entity\MembershipPlan;
use App\Entity\Subscription;
use App\Entity\Trainer;
use App\Entity\User;
use App\Enum\SubscriptionStatus;
use App\Repository\BookingRepository;
use App\Repository\SubscriptionRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DashboardStatsService
{
    public function __construct(
        private EntityManagerInterface $em,
        private BookingRepository $bookings,
        private SubscriptionRepository $subscriptions,
    ) {
    }

    public function totals(): array
    {
        $users = $this->em->getRepository(User::class);

        return [
            'users' => $users->count([]),
            'activeUsers' => $users->count(['isActive' => true]),
            'activities' => $this->em->getRepository(Activity::class)->count([]),
            'trainers' => $this->em->getRepository(Trainer::class)->count([]),
            'bookings' => $this->bookings->countConfirmed(),
            'subscriptions' => $this->subscriptions->count(['status' => SubscriptionStatus::ACTIVE]),
            'revenue' => $this->subscriptions->getTotalRevenue(),
            'foods' => $this->em->getRepository(Food::class)->count([]),
            'logs' => $this->em->getRepository(CalorieLog::class)->count([]),
        ];
    }

    public function bookingsByActivity(): array
    {
        return $this->em->createQueryBuilder()
            ->select('a.title AS label', 'COUNT(b.id) AS total')
            ->from(Activity::class, 'a')
            ->leftJoin('a.schedules', 's')->leftJoin('s.bookings', 'b')
            ->groupBy('a.id, a.title')->orderBy('total', 'DESC')->addOrderBy('a.title')
            ->getQuery()->getArrayResult();
    }

    public function subscriptionsByPlan(): array
    {
        return $this->em->createQueryBuilder()
            ->select('p.name AS label', 'COUNT(s.id) AS total')
            ->from(MembershipPlan::class, 'p')->leftJoin('p.subscriptions', 's')
            ->groupBy('p.id, p.name')->orderBy('total', 'DESC')->addOrderBy('p.name')
            ->getQuery()->getArrayResult();
    }

    /** @return list<array{label: string, logs: int, bookings: int}> */
    public function dailyActivity(): array
    {
        $today = new \DateTimeImmutable('today');
        $start = $today->modify('-6 days');
        $days = [];
        for ($day = $start; $day <= $today; $day = $day->modify('+1 day')) {
            $days[$day->format('Y-m-d')] = ['label' => $day->format('M j'), 'logs' => 0, 'bookings' => 0];
        }

        // Group the DATE and DATETIME columns separately to avoid multiplying rows.
        foreach (['logs' => [CalorieLog::class, 'loggedDate'], 'bookings' => [Booking::class, 'bookedAt']] as $key => [$entity, $field]) {
            $rows = $this->em->createQueryBuilder()
                ->select("SUBSTRING(e.$field, 1, 10) AS dayKey", 'COUNT(e.id) AS total')
                ->from($entity, 'e')
                ->where("e.$field >= :start AND e.$field < :end")
                ->setParameter('start', $start)->setParameter('end', $today->modify('+1 day'))
                ->groupBy('dayKey')->getQuery()->getArrayResult();
            foreach ($rows as $row) {
                $days[$row['dayKey']][$key] = (int) $row['total'];
            }
        }

        return array_values($days);
    }

    /** @return Booking[] */
    public function recentBookings(): array
    {
        return $this->bookings->createQueryBuilder('b')
            ->addSelect('u', 's', 'a')
            ->join('b.user', 'u')->join('b.schedule', 's')->join('s.activity', 'a')
            ->orderBy('b.bookedAt', 'DESC')->addOrderBy('b.id', 'DESC')
            ->setMaxResults(5)->getQuery()->getResult();
    }

    /** @return Subscription[] */
    public function recentSubscriptions(): array
    {
        return $this->subscriptions->createQueryBuilder('s')
            ->addSelect('u', 'p')
            ->join('s.user', 'u')->join('s.membershipPlan', 'p')
            ->orderBy('s.createdAt', 'DESC')->addOrderBy('s.id', 'DESC')
            ->setMaxResults(5)->getQuery()->getResult();
    }
}
