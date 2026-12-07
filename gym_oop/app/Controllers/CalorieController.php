<?php
// ============================================================
//  GymPulse OOP — CalorieController
// ============================================================

namespace App\Controllers;

use App\Core\Session;
use App\Models\CalorieModel;

class CalorieController extends Controller
{
    private CalorieModel $calories;

    public function __construct()
    {
        Session::start();
        $this->calories = new CalorieModel();
    }

    // ---- User page -------------------------------------------

    public function tracker(): void
    {
        Session::requireLogin();
        $this->render('user/tracker', [
            'pageTitle'  => 'Calorie Tracker',
            'activePage' => 'tracker',
        ]);
    }

    // ---- Admin page ------------------------------------------

    public function adminIndex(): void
    {
        Session::requireAdmin();
        $this->render('admin/nutrition', [
            'pageTitle'  => 'Nutrition DB',
            'activePage' => 'nutrition',
            'foods'      => $this->calories->getAllFoods(),
        ]);
    }

    // ---- JSON API --------------------------------------------

    public function apiLog(): void
    {
        Session::requireLogin();
        $userId = Session::get('user_id');
        $date   = $this->get('date', date('Y-m-d'));
        $this->json($this->calories->getLog($userId, $date));
    }

    public function apiSummary(): void
    {
        Session::requireLogin();
        $userId = Session::get('user_id');
        $this->json($this->calories->getSummary($userId));
    }

    public function apiFoods(): void
    {
        $q = $this->get('q', '');
        $this->json($this->calories->searchFoods($q));
    }

    public function apiAdd(): void
    {
        Session::requireLogin();
        $userId = Session::get('user_id');

        $data = [
            'food_name'   => trim($this->post('food_name')),
            'calories'    => (int)$this->post('calories'),
            'protein_g'   => (float)$this->post('protein_g', 0),
            'carbs_g'     => (float)$this->post('carbs_g', 0),
            'fat_g'       => (float)$this->post('fat_g', 0),
            'meal_type'   => $this->post('meal_type', 'snack'),
            'logged_date' => $this->post('logged_date', date('Y-m-d')),
        ];

        if (!$data['food_name'] || $data['calories'] < 1) {
            $this->json(['error' => 'Food name and calories are required.'], 400);
        }

        $id = $this->calories->addEntry($userId, $data);
        $this->json(['success' => true, 'id' => $id]);
    }

    public function apiDelete(): void
    {
        Session::requireLogin();
        $userId = Session::get('user_id');
        $id     = (int)$this->post('id');
        $this->calories->deleteEntry($id, $userId);
        $this->json(['success' => true]);
    }

    // ---- Admin food DB ---------------------------------------

    public function addFood(): void
    {
        Session::requireAdmin();

        $data = [
            'name'       => trim($this->post('name')),
            'calories'   => (int)$this->post('calories'),
            'protein_g'  => (float)$this->post('protein_g', 0),
            'carbs_g'    => (float)$this->post('carbs_g', 0),
            'fat_g'      => (float)$this->post('fat_g', 0),
            'serving_g'  => (int)$this->post('serving_g', 100),
            'category'   => trim($this->post('category', 'Other')),
        ];

        $this->calories->addFood($data);
        Session::flash('success', 'Food item added!');
        $this->redirect('admin/nutrition.php');
    }

    public function deleteFood(): void
    {
        Session::requireAdmin();
        $id = (int)$this->post('id');
        $this->calories->deleteFood($id);
        Session::flash('success', 'Food item removed.');
        $this->redirect('admin/nutrition.php');
    }
}
