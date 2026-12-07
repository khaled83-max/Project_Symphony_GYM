<?php
// ============================================================
//  GymPulse OOP — ActivityController
//  User: list, browse
//  Admin: add, edit, delete (JSON API + page redirect)
// ============================================================

namespace App\Controllers;

use App\Core\Session;
use App\Models\ActivityModel;

class ActivityController extends Controller
{
    private ActivityModel $activities;

    public function __construct()
    {
        Session::start();
        $this->activities = new ActivityModel();
    }

    // ---- User pages ------------------------------------------

    public function index(): void
    {
        $all        = $this->activities->getAll();
        $categories = array_unique(array_column($all, 'category'));
        sort($categories);

        $this->render('user/activities', [
            'pageTitle'  => 'Activities',
            'activePage' => 'activities',
            'activities' => $all,
            'categories' => $categories,
        ]);
    }

    // ---- Admin page ------------------------------------------

    public function adminPage(): void
    {
        Session::requireAdmin();
        $all        = $this->activities->getAll();
        $categories = array_unique(array_column($all, 'category'));
        sort($categories);

        $this->render('admin/activities', [
            'pageTitle'  => 'Activities',
            'activePage' => 'activities',
            'activities' => $all,
            'categories' => $categories,
        ]);
    }

    // ---- JSON API endpoints ----------------------------------

    public function apiList(): void
    {
        $category = $this->get('category');
        $this->json($this->activities->getAll($category ?: null));
    }

    public function apiGet(): void
    {
        $id  = (int)$this->get('id');
        $row = $this->activities->findById($id);
        $row ? $this->json($row) : $this->json(['error' => 'Not found'], 404);
    }

    // ---- Admin actions (form POST → redirect) ----------------

    public function store(): void
    {
        Session::requireAdmin();

        $data = [
            'title'        => trim($this->post('title')),
            'description'  => trim($this->post('description')),
            'category'     => trim($this->post('category')),
            'duration_min' => (int)$this->post('duration_min', 60),
            'calories_burn'=> (int)$this->post('calories_burn', 0),
            'max_spots'    => (int)$this->post('max_spots', 20),
            'trainer'      => trim($this->post('trainer')),
        ];

        if (!$data['title']) {
            Session::flash('error', 'Title is required.');
            $this->redirect('admin/activities.php');
        }

        $this->activities->create($data);
        Session::flash('success', 'Activity added!');
        $this->redirect('admin/activities.php');
    }

    public function update(): void
    {
        Session::requireAdmin();

        $id   = (int)$this->post('id');
        $data = [
            'title'        => trim($this->post('title')),
            'description'  => trim($this->post('description')),
            'category'     => trim($this->post('category')),
            'duration_min' => (int)$this->post('duration_min', 60),
            'calories_burn'=> (int)$this->post('calories_burn', 0),
            'max_spots'    => (int)$this->post('max_spots', 20),
            'trainer'      => trim($this->post('trainer')),
        ];

        $this->activities->update($id, $data);
        Session::flash('success', 'Activity updated!');
        $this->redirect('admin/activities.php');
    }

    public function destroy(): void
    {
        Session::requireAdmin();
        $id = (int)$this->input('id');
        $this->activities->delete($id);
        Session::flash('success', 'Activity deleted.');
        $this->redirect('admin/activities.php');
    }
}
