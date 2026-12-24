<?php

namespace App\Controller\Admin;

use App\Entity\Schedule;
use App\Enum\DayOfWeek;
use App\Form\ScheduleType;
use App\Repository\ActivityRepository;
use App\Repository\ScheduleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/schedules', name: 'admin_schedule_')]
#[IsGranted('ROLE_ADMIN')]
class ScheduleController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(
        Request $request,
        ScheduleRepository $scheduleRepository,
        ActivityRepository $activityRepository
    ): Response {
        $dayValue = $request->query->get('day');
        $day = is_string($dayValue) && '' !== $dayValue
            ? DayOfWeek::tryFrom($dayValue)
            : null;
        $activityId = $request->query->getInt('activity') ?: null;

        return $this->render('admin/schedule/index.html.twig', [
            'schedules' => $scheduleRepository->findFiltered($day, $activityId),
            'days' => DayOfWeek::getOrderedCases(),
            'activities' => $activityRepository->findBy([], ['title' => 'ASC']),
            'filters' => [
                'day' => $dayValue,
                'activity' => $activityId,
            ],
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        ScheduleRepository $scheduleRepository,
        EntityManagerInterface $em
    ): Response {
        $schedule = new Schedule();
        $form = $this->createForm(ScheduleType::class, $schedule);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (
                $schedule->getActivity() &&
                $schedule->getDayOfWeek() &&
                $schedule->getStartTime() &&
                $scheduleRepository->existsSlot(
                    $schedule->getActivity(),
                    $schedule->getDayOfWeek(),
                    $schedule->getStartTime()
                )
            ) {
                $form->addError(new FormError('A schedule slot already exists for this activity, day, and start time.'));
            } else {
                $em->persist($schedule);
                $em->flush();
                $this->addFlash('success', 'Schedule slot created.');

                return $this->redirectToRoute('admin_schedule_index');
            }
        }

        return $this->render('admin/schedule/new.html.twig', [
            'schedule' => $schedule,
            'form' => $form,
        ]);
    }

    #[Route('/{id<\d+>}', name: 'show', methods: ['GET'])]
    public function show(#[MapEntity(id: 'id')] Schedule $schedule): Response
    {
        return $this->render('admin/schedule/show.html.twig', [
            'schedule' => $schedule,
        ]);
    }

    #[Route('/{id<\d+>}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(
        #[MapEntity(id: 'id')] Schedule $schedule,
        Request $request,
        ScheduleRepository $scheduleRepository,
        EntityManagerInterface $em
    ): Response {
        $form = $this->createForm(ScheduleType::class, $schedule);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (
                $schedule->getActivity() &&
                $schedule->getDayOfWeek() &&
                $schedule->getStartTime() &&
                $scheduleRepository->existsSlot(
                    $schedule->getActivity(),
                    $schedule->getDayOfWeek(),
                    $schedule->getStartTime(),
                    $schedule->getId()
                )
            ) {
                $form->addError(new FormError('Another schedule slot already exists for this activity, day, and start time.'));
            } elseif ($schedule->getConfirmedBookingsCount() > ($schedule->getActivity()?->getMaxSpots() ?? 0)) {
                $form->addError(new FormError('This slot has more confirmed bookings than the selected activity allows.'));
            } else {
                $schedule->setUpdatedAt(new \DateTimeImmutable());
                $em->flush();
                $this->addFlash('success', 'Schedule slot updated.');

                return $this->redirectToRoute('admin_schedule_index');
            }
        }

        return $this->render('admin/schedule/edit.html.twig', [
            'schedule' => $schedule,
            'form' => $form,
        ]);
    }

    #[Route('/{id<\d+>}/delete', name: 'delete', methods: ['POST'])]
    public function delete(
        #[MapEntity(id: 'id')] Schedule $schedule,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        if (!$this->isCsrfTokenValid('delete_schedule_' . $schedule->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        if ($schedule->getConfirmedBookingsCount() > 0) {
            $this->addFlash('warning', 'Cannot delete this schedule slot because it has active confirmed bookings.');

            return $this->redirectToRoute('admin_schedule_index');
        }

        $em->remove($schedule);
        $em->flush();
        $this->addFlash('success', 'Schedule slot deleted.');

        return $this->redirectToRoute('admin_schedule_index');
    }
}
