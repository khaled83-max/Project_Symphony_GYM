<?php
// ============================================================
//  GymPulse OOP — DashboardController
//  Aggregates data for both user and admin dashboards.
// ============================================================

namespace App\Controllers;

use App\Core\Session;
use App\Models\ActivityModel;
use App\Models\BookingModel;
use App\Models\CalorieModel;
use App\Models\ScheduleModel;
use App\Models\UserModel;

class DashboardController extends Controller
{
    public function __construct()
    {
        Session::start();
    }

    // ---- User dashboard --------------------------------------

    public function userDashboard(): void
    {
        Session::requireLogin();

        $userId   = Session::get('user_id');
        $bookings = new BookingModel();
        $calories = new CalorieModel();
        $activities = new ActivityModel();

        $totals = $calories->getTodayTotals($userId);

        // Upcoming bookings (first 3)
        $upcoming = array_slice(
            array_filter(
                $bookings->getByUser($userId),
                fn($b) => $b['status'] === 'confirmed'
            ),
            0, 3
        );

        $this->render('user/dashboard', [
            'pageTitle'       => 'Dashboard',
            'activePage'      => 'dashboard',
            'totalBookings'   => $bookings->countByUser($userId),
            'totalCalToday'   => (int)$totals['calories'],
            'macros'          => $totals,
            'upcoming'        => $upcoming,
            'activityCount'   => $activities->count(),
            'calorieGoal'     => 2000,
        ]);
    }

    // ---- Admin dashboard -------------------------------------

    public function adminDashboard(): void
    {
        Session::requireAdmin();

        $users      = new UserModel();
        $activities = new ActivityModel();
        $bookings   = new BookingModel();
        $schedules  = new ScheduleModel();
        $calories   = new CalorieModel();

        $this->render('admin/dashboard', [
            'pageTitle'       => 'Dashboard',
            'activePage'      => 'dashboard',
            'totalUsers'      => $users->count(),
            'totalActivities' => $activities->count(),
            'totalBookings'   => $bookings->countConfirmed(),
            'totalSchedules'  => $schedules->count(),
            'totalFoods'      => $calories->countFoods(),
            'recentBookings'  => $bookings->getRecentConfirmed(8),
            'topClasses'      => $activities->getTopBooked(5),
        ]);
    }
}
