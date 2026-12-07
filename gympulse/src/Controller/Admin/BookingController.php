<?php

namespace App\Controller\Admin;

use App\Entity\Booking;
use App\Entity\Schedule;
use App\Entity\User;
use App\Enum\BookingStatus;
use App\Enum\DayOfWeek;
use App\Exception\BookingException;
use App\Form\AdminBookingStatusType;
use App\Form\AdminBookingType;
use App\Repository\ActivityRepository;
use App\Repository\BookingRepository;
use App\Service\BookingService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/bookings', name: 'admin_booking_')]
#[IsGranted('ROLE_ADMIN')]
class BookingController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(
        Request $request,
        BookingRepository $bookingRepository,
        ActivityRepository $activityRepository
    ): Response {
        $statusValue = $request->query->get('status');
        $status = is_string($statusValue) && '' !== $statusValue
            ? BookingStatus::tryFrom($statusValue)
            : null;
        $activityId = $request->query->getInt('activity') ?: null;
        $dayValue = $request->query->get('day');
        $day = is_string($dayValue) && '' !== $dayValue
            ? DayOfWeek::tryFrom($dayValue)
            : null;
        $term = $request->query->get('q');

        return $this->render('admin/booking/index.html.twig', [
            'bookings' => $bookingRepository->findAdminFiltered($status, $activityId, $day, $term),
            'statuses' => BookingStatus::cases(),
            'activities' => $activityRepository->findBy([], ['title' => 'ASC']),
            'days' => DayOfWeek::getOrderedCases(),
            'filters' => [
                'status' => $statusValue,
                'activity' => $activityId,
                'day' => $dayValue,
                'q' => $term,
            ],
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, BookingService $bookingService): Response
    {
        $form = $this->createForm(AdminBookingType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var User|null $user */
            $user = $form->get('user')->getData();
            /** @var Schedule|null $schedule */
            $schedule = $form->get('schedule')->getData();

            if ($user && $schedule) {
                try {
                    $bookingService->book($user, $schedule);
                    $this->addFlash('success', 'Booking created.');

                    return $this->redirectToRoute('admin_booking_index');
                } catch (BookingException $e) {
                    $form->addError(new FormError($e->getMessage()));
                }
            }
        }

        return $this->render('admin/booking/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id<\d+>}', name: 'show', methods: ['GET'])]
    public function show(#[MapEntity(id: 'id')] Booking $booking): Response
    {
        return $this->render('admin/booking/show.html.twig', [
            'booking' => $booking,
        ]);
    }

    #[Route('/{id<\d+>}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(
        #[MapEntity(id: 'id')] Booking $booking,
        Request $request,
        BookingService $bookingService
    ): Response {
        $previousStatus = $booking->getStatus();
        $form = $this->createForm(AdminBookingStatusType::class, $booking);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $targetStatus = $booking->getStatus();
            $booking->setStatus($previousStatus);

            try {
                $bookingService->updateStatus($booking, $targetStatus);
                $this->addFlash('success', 'Booking status updated.');

                return $this->redirectToRoute('admin_booking_index');
            } catch (BookingException $e) {
                $form->addError(new FormError($e->getMessage()));
            }
        }

        return $this->render('admin/booking/edit.html.twig', [
            'booking' => $booking,
            'form' => $form,
        ]);
    }

    #[Route('/{id<\d+>}/delete', name: 'delete', methods: ['POST'])]
    public function delete(
        #[MapEntity(id: 'id')] Booking $booking,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        if (!$this->isCsrfTokenValid('delete_booking_' . $booking->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $em->remove($booking);
        $em->flush();
        $this->addFlash('success', 'Booking deleted.');

        return $this->redirectToRoute('admin_booking_index');
    }
}
