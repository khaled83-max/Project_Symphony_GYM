<?php

namespace App\Controller\Front;

use App\Entity\User;
use App\Enum\ActivityCategory;
use App\Enum\DayOfWeek;
use App\Repository\ActivityRepository;
use App\Repository\BookingRepository;
use App\Repository\ScheduleRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ScheduleController extends AbstractController
{
    #[Route('/schedule', name: 'app_schedule', methods: ['GET'])]
    public function index(
        Request $request,
        ScheduleRepository $scheduleRepository,
        ActivityRepository $activityRepository,
        BookingRepository $bookingRepository
    ): Response {
        $activityId = $request->query->getInt('activity') ?: null;
        $categoryValue = $request->query->get('category');
        $category = is_string($categoryValue) && '' !== $categoryValue
            ? ActivityCategory::tryFrom($categoryValue)
            : null;
        $dayValue = $request->query->get('day');
        $day = is_string($dayValue) && '' !== $dayValue
            ? DayOfWeek::tryFrom($dayValue)
            : null;

        $schedules = $scheduleRepository->findFiltered($day, $activityId, $category);

        $grouped = [];
        foreach (DayOfWeek::getOrderedCases() as $d) {
            if ($day !== null && $d !== $day) {
                continue;
            }
            $grouped[$d->value] = [];
        }

        foreach ($schedules as $schedule) {
            $slotDay = $schedule->getDayOfWeek()?->value;
            if ($slotDay !== null && array_key_exists($slotDay, $grouped)) {
                $grouped[$slotDay][] = $schedule;
            }
        }

        $user = $this->getUser();
        $userBookingsByScheduleId = $user instanceof User
            ? $bookingRepository->findConfirmedMapForUser($user)
            : [];

        return $this->render('front/schedule.html.twig', [
            'groupedSchedules' => $grouped,
            'activities' => $activityRepository->findBy([], ['title' => 'ASC']),
            'categories' => ActivityCategory::cases(),
            'days' => DayOfWeek::getOrderedCases(),
            'userBookingsByScheduleId' => $userBookingsByScheduleId,
            'filters' => [
                'activity' => $activityId,
                'category' => $categoryValue,
                'day' => $dayValue,
            ],
        ]);
    }
}
