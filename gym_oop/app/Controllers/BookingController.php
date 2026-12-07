<?php
// ============================================================
//  GymPulse OOP — BookingController
// ============================================================

namespace App\Controllers;

use App\Core\Session;
use App\Models\BookingModel;

class BookingController extends Controller
{
    private BookingModel $bookings;

    public function __construct()
    {
        Session::start();
        $this->bookings = new BookingModel();
    }

    public function adminPage(): void
    {
        Session::requireAdmin();
        $this->render('admin/bookings', [
            'pageTitle'  => 'Bookings',
            'activePage' => 'bookings',
            'bookings'   => $this->bookings->getAll(),
        ]);
    }

    // ---- User page -------------------------------------------

    public function index(): void
    {
        Session::requireLogin();
        $this->render('user/bookings', [
            'pageTitle'  => 'My Bookings',
            'activePage' => 'bookings',
        ]);
    }

    // ---- JSON API --------------------------------------------

    public function apiMine(): void
    {
        Session::requireLogin();
        $userId = Session::get('user_id');
        $this->json($this->bookings->getByUser($userId));
    }

    public function apiAll(): void
    {
        Session::requireAdmin();
        $this->json($this->bookings->getAll());
    }

    public function apiBook(): void
    {
        Session::requireLogin();
        $userId     = Session::get('user_id');
        $scheduleId = (int)$this->post('schedule_id');

        if (!$scheduleId) {
            $this->json(['error' => 'Invalid schedule.'], 400);
        }

        $result = $this->bookings->book($userId, $scheduleId);

        if (isset($result['error'])) {
            $this->json($result, $result['code'] ?? 400);
        }

        $this->json(['success' => true, 'message' => $result['message']]);
    }

    public function apiCancel(): void
    {
        Session::requireLogin();
        $userId    = Session::get('user_id');
        $bookingId = (int)$this->post('booking_id');

        $this->bookings->cancel($bookingId, $userId);
        $this->json(['success' => true, 'message' => 'Booking cancelled.']);
    }
}
