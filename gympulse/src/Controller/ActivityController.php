<?php

namespace App\Controller;

use App\Entity\Activity;
use App\Entity\User;
use App\Enum\ActivityCategory;
use App\Repository\ActivityRepository;
use App\Repository\BookingRepository;
use App\Repository\ScheduleRepository;
use App\Repository\TrainerRepository;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ActivityController extends AbstractController
{
    #[Route('/activities', name: 'app_activities', methods: ['GET'])]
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
        $maxDuration = $request->query->getInt('maxDuration') ?: null;

        return $this->render('activity/index.html.twig', [
            'activities' => $activityRepository->search($term, $category, $trainerId, $maxDuration),
            'trainers' => $trainerRepository->findAllOrdered(),
            'categories' => ActivityCategory::cases(),
            'filters' => [
                'q' => $term,
                'category' => $categoryValue,
                'trainer' => $trainerId,
                'maxDuration' => $maxDuration,
            ],
        ]);
    }

    #[Route('/activities/{id<\d+>}', name: 'app_activity_show', methods: ['GET'])]
    public function show(
        #[MapEntity(id: 'id')] Activity $activity,
        ScheduleRepository $scheduleRepository,
        BookingRepository $bookingRepository
    ): Response {
        $user = $this->getUser();
        $userBookingsByScheduleId = $user instanceof User
            ? $bookingRepository->findConfirmedMapForUser($user)
            : [];

        return $this->render('activity/show.html.twig', [
            'activity' => $activity,
            'schedules' => $scheduleRepository->findByActivityOrdered($activity),
            'userBookingsByScheduleId' => $userBookingsByScheduleId,
        ]);
    }
}
