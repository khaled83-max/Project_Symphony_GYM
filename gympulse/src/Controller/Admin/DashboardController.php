<?php

namespace App\Controller\Admin;

use App\Repository\ActivityRepository;
use App\Repository\BookingRepository;
use App\Repository\FoodRepository;
use App\Repository\MembershipPlanRepository;
use App\Repository\SubscriptionRepository;
use App\Repository\TrainerRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Minimal admin landing page.
 *
 * Full statistics (Chart.js KPIs, revenue, growth) are delivered by Module 4.
 * This stub exists so /admin is reachable and RBAC can be verified in Milestone 3.
 */
#[Route('/admin', name: 'app_admin_')]
class DashboardController extends AbstractController
{
    #[Route('', name: 'dashboard', methods: ['GET'])]
    public function dashboard(
        UserRepository $userRepository,
        ActivityRepository $activityRepository,
        BookingRepository $bookingRepository,
        MembershipPlanRepository $planRepository,
        SubscriptionRepository $subscriptionRepository,
        FoodRepository $foodRepository,
        TrainerRepository $trainerRepository
    ): Response {
        return $this->render('admin/dashboard.html.twig', [
            'stats' => [
                'clients' => $userRepository->countClients(),
                'activities' => count($activityRepository->findAll()),
                'bookings' => $bookingRepository->countConfirmed(),
                'plans' => count($planRepository->findAll()),
                'subscriptions' => count($subscriptionRepository->findAll()),
                'foods' => count($foodRepository->findAll()),
                'trainers' => count($trainerRepository->findAll()),
            ],
        ]);
    }
}