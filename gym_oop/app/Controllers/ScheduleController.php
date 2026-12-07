<?php
// ============================================================
//  GymPulse OOP — ScheduleController
// ============================================================

namespace App\Controllers;

use App\Core\Session;
use App\Models\ScheduleModel;
use App\Models\ActivityModel;

class ScheduleController extends Controller
{
    private ScheduleModel  $schedules;
    private ActivityModel  $activities;

    public function __construct()
    {
        Session::start();
        $this->schedules  = new ScheduleModel();
        $this->activities = new ActivityModel();
    }

    // ---- User page -------------------------------------------

    public function index(): void
    {
        $this->render('user/schedule', [
            'pageTitle'  => 'Schedule',
            'activePage' => 'schedule',
        ]);
    }

    // ---- Admin page ------------------------------------------

    public function adminIndex(): void
    {
        Session::requireAdmin();
        $this->render('admin/schedules', [
            'pageTitle'  => 'Schedules',
            'activePage' => 'schedules',
            'schedules'  => $this->schedules->getAll(),
            'activities' => $this->activities->getAll(),
        ]);
    }

    // ---- JSON API --------------------------------------------

    public function apiList(): void
    {
        $day = $this->get('day');
        $this->json($this->schedules->getAll($day ?: null));
    }

    // ---- Admin actions ---------------------------------------

    public function store(): void
    {
        Session::requireAdmin();

        $data = [
            'activity_id' => (int)$this->post('activity_id'),
            'day_of_week' => $this->post('day_of_week'),
            'start_time'  => $this->post('start_time'),
            'end_time'    => $this->post('end_time'),
            'room'        => trim($this->post('room', 'Main Floor')),
        ];

        if (!$data['activity_id'] || !$data['day_of_week'] || !$data['start_time'] || !$data['end_time']) {
            Session::flash('error', 'All schedule fields are required.');
            $this->redirect('admin/schedules.php');
        }

        $this->schedules->create($data);
        Session::flash('success', 'Schedule slot added!');
        $this->redirect('admin/schedules.php');
    }

    public function destroy(): void
    {
        Session::requireAdmin();
        $id = (int)$this->input('id');
        $this->schedules->delete($id);
        Session::flash('success', 'Schedule slot removed.');
        $this->redirect('admin/schedules.php');
    }
}
