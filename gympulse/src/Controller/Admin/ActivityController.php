<?php

namespace App\Controller\Admin;

use App\Entity\Activity;
use App\Enum\ActivityCategory;
use App\Form\ActivityType;
use App\Repository\ActivityRepository;
use App\Repository\BookingRepository;
use App\Repository\ScheduleRepository;
use App\Repository\TrainerRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/activities', name: 'app_admin_activity_')]
#[IsGranted('ROLE_ADMIN')]
class ActivityController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(
        Request $request,
        ActivityRepository $activityRepository,
        TrainerRepository $trainerRepository
    ): Response {
        $term = $request->query->get('q');
        $categoryValue = $request->query->get('category');
        $category = is_string($categoryValue) && '' !== $categoryValue
            ? ActivityCategory::tryFrom($categoryValue)
            : null;
        $trainerId = $request->query->getInt('trainer') ?: null;

        return $this->render('admin/activity/index.html.twig', [
            'activities' => $activityRepository->search($term, $category, $trainerId),
            'trainers' => $trainerRepository->findAllOrdered(),
            'categories' => ActivityCategory::cases(),
            'filters' => [
                'q' => $term,
                'category' => $categoryValue,
                'trainer' => $trainerId,
            ],
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $activity = new Activity();
        $form = $this->createForm(ActivityType::class, $activity, ['is_edit' => false]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (null === $activity->getImageFile() && null === $activity->getImageName()) {
                $form->addError(new FormError('An image is required for new activities.'));
            } else {
                $entityManager->persist($activity);
                $entityManager->flush();

                $this->addFlash('success', sprintf('Activity "%s" has been created.', $activity->getTitle()));

                return $this->redirectToRoute('app_admin_activity_index');
            }
        }

        return $this->render('admin/activity/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id<\d+>}', name: 'show', methods: ['GET'])]
    public function show(
        #[MapEntity(id: 'id')] Activity $activity,
        ScheduleRepository $scheduleRepository
    ): Response {
        return $this->render('admin/activity/show.html.twig', [
            'activity' => $activity,
            'schedules' => $scheduleRepository->findByActivityOrdered($activity),
        ]);
    }

    #[Route('/{id<\d+>}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        #[MapEntity(id: 'id')] Activity $activity,
        EntityManagerInterface $entityManager,
        BookingRepository $bookingRepository
    ): Response {
        $form = $this->createForm(ActivityType::class, $activity, ['is_edit' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $booked = $bookingRepository->maxConfirmedPerSlot($activity);
            if ($activity->getMaxSpots() < $booked) {
                $form->get('maxSpots')->addError(new FormError(sprintf(
                    'A class of this activity already has %d confirmed bookings; capacity cannot go below that.',
                    $booked
                )));
            }
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', sprintf('Activity "%s" has been updated.', $activity->getTitle()));

            return $this->redirectToRoute('app_admin_activity_show', ['id' => $activity->getId()]);
        }

        return $this->render('admin/activity/edit.html.twig', [
            'activity' => $activity,
            'form' => $form,
        ]);
    }

    #[Route('/{id<\d+>}/delete', name: 'delete', methods: ['POST'])]
    public function delete(
        Request $request,
        #[MapEntity(id: 'id')] Activity $activity,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid('delete_activity_' . $activity->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $title = $activity->getTitle();
        $entityManager->remove($activity);
        $entityManager->flush();

        $this->addFlash('success', sprintf('Activity "%s" has been deleted.', $title));

        return $this->redirectToRoute('app_admin_activity_index');
    }
}
