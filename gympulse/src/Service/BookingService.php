<?php

namespace App\Service;

use App\Entity\Booking;
use App\Entity\Schedule;
use App\Entity\User;
use App\Enum\BookingStatus;
use App\Exception\BookingException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

class BookingService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {
    }

    /**
     * Book a schedule slot for a user inside a transaction with pessimistic write lock.
     *
     * @throws BookingException
     */
    public function book(User $user, Schedule $schedule): Booking
    {
        return $this->em->wrapInTransaction(function () use ($user, $schedule): Booking {
            $this->em->lock($schedule, LockMode::PESSIMISTIC_WRITE);

            if (!$user->isActive()) {
                throw BookingException::inactiveAccount();
            }

            $repo = $this->em->getRepository(Booking::class);

            $existing = $repo->findOneBy([
                'user' => $user,
                'schedule' => $schedule,
                'status' => BookingStatus::CONFIRMED,
            ]);
            if ($existing) {
                throw BookingException::alreadyBooked();
            }

            $this->assertScheduleHasCapacity($schedule);

            $cancelled = $repo->findOneBy([
                'user' => $user,
                'schedule' => $schedule,
                'status' => BookingStatus::CANCELLED,
            ]);

            $now = new \DateTimeImmutable();

            if ($cancelled) {
                $cancelled->setStatus(BookingStatus::CONFIRMED);
                $cancelled->setBookedAt($now);
                $cancelled->setUpdatedAt($now);
                $booking = $cancelled;
            } else {
                $booking = new Booking();
                $booking->setUser($user);
                $booking->setSchedule($schedule);
                $booking->setStatus(BookingStatus::CONFIRMED);
                $booking->setBookedAt($now);
                $this->em->persist($booking);
            }

            $this->em->flush();

            return $booking;
        });
    }

    /**
     * Cancel a confirmed booking.
     *
     * @throws BookingException
     */
    public function cancel(Booking $booking, User $actor): void
    {
        if ($booking->getStatus() !== BookingStatus::CONFIRMED) {
            throw BookingException::invalidState();
        }

        $booking->setStatus(BookingStatus::CANCELLED);
        $booking->setUpdatedAt(new \DateTimeImmutable());
        $this->em->flush();
    }

    /**
     * Update booking status (used by Admin), verifying capacity when confirming.
     *
     * @throws BookingException
     */
    public function updateStatus(Booking $booking, BookingStatus $targetStatus): void
    {
        if ($booking->getStatus() === $targetStatus) {
            return;
        }

        $this->em->wrapInTransaction(function () use ($booking, $targetStatus): void {
            $schedule = $booking->getSchedule();
            if ($schedule && $targetStatus === BookingStatus::CONFIRMED) {
                $this->em->lock($schedule, LockMode::PESSIMISTIC_WRITE);

                $user = $booking->getUser();
                if ($user) {
                    $existing = $this->em->createQueryBuilder()
                        ->select('b.id')
                        ->from(Booking::class, 'b')
                        ->where('b.user = :user')
                        ->andWhere('b.schedule = :schedule')
                        ->andWhere('b.status = :status')
                        ->andWhere('b.id != :currentId')
                        ->setParameter('user', $user)
                        ->setParameter('schedule', $schedule)
                        ->setParameter('status', BookingStatus::CONFIRMED)
                        ->setParameter('currentId', $booking->getId() ?? 0)
                        ->setMaxResults(1)
                        ->getQuery()
                        ->getOneOrNullResult();
                    if ($existing) {
                        throw BookingException::alreadyBooked();
                    }
                }

                $this->assertScheduleHasCapacity($schedule);
            }

            $booking->setStatus($targetStatus);
            $booking->setUpdatedAt(new \DateTimeImmutable());
            $this->em->flush();
        });
    }

    /**
     * @throws BookingException
     */
    private function assertScheduleHasCapacity(Schedule $schedule): void
    {
        $confirmedCount = (int) $this->em->createQueryBuilder()
            ->select('COUNT(b.id)')
            ->from(Booking::class, 'b')
            ->where('b.schedule = :schedule')
            ->andWhere('b.status = :status')
            ->setParameter('schedule', $schedule)
            ->setParameter('status', BookingStatus::CONFIRMED)
            ->getQuery()
            ->getSingleScalarResult();

        $maxSpots = $schedule->getActivity()?->getMaxSpots() ?? 0;
        if ($confirmedCount >= $maxSpots) {
            throw BookingException::classFull();
        }
    }
}
