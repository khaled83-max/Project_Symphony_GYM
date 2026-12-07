<?php

namespace App\Controller\Front;

use App\Entity\Booking;
use App\Entity\Schedule;
use App\Entity\User;
use App\Exception\BookingException;
use App\Security\Voter\BookingVoter;
use App\Service\BookingService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class BookingController extends AbstractController
{
    public function __construct(
        private readonly BookingService $bookingService,
        private readonly EntityManagerInterface $em,
    ) {
    }

    #[Route('/bookings/book/{scheduleId<\d+>}', name: 'app_booking_book', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function book(int $scheduleId, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('book_schedule_' . $scheduleId, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $schedule = $this->em->getRepository(Schedule::class)->find($scheduleId);
        if (!$schedule) {
            throw $this->createNotFoundException('Schedule not found.');
        }

        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        try {
            $this->bookingService->book($user, $schedule);
            $this->addFlash('success', sprintf(
                'Spot confirmed for %s (%s at %s).',
                $schedule->getActivity()?->getTitle() ?? 'Class',
                $schedule->getDayOfWeek()?->value ?? '',
                $schedule->getStartTime()?->format('H:i') ?? ''
            ));
        } catch (BookingException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToWhitelistedTarget(
            (string) $request->request->get('return_to', 'schedule'),
            $schedule
        );
    }

    #[Route('/bookings/{id<\d+>}/cancel', name: 'app_booking_cancel', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function cancel(int $id, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('cancel_booking_' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $booking = $this->em->getRepository(Booking::class)->find($id);
        if (!$booking) {
            throw $this->createNotFoundException('Booking not found.');
        }

        $this->denyAccessUnlessGranted(BookingVoter::BOOKING_CANCEL, $booking);

        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        try {
            $this->bookingService->cancel($booking, $user);
            $this->addFlash('success', 'Your booking has been cancelled.');
        } catch (BookingException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToWhitelistedTarget(
            (string) $request->request->get('return_to', 'my_bookings'),
            $booking->getSchedule()
        );
    }

    private function redirectToWhitelistedTarget(string $returnTo, ?Schedule $schedule): RedirectResponse
    {
        if ($returnTo === 'activity' && $schedule?->getActivity()?->getId()) {
            return $this->redirectToRoute('app_activity_show', [
                'id' => $schedule->getActivity()->getId(),
            ]);
        }

        if ($returnTo === 'my_bookings') {
            return $this->redirectToRoute('app_my_bookings');
        }

        return $this->redirectToRoute('app_schedule');
    }
}
