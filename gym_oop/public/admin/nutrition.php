<?php
require_once __DIR__ . '/../../app/Core/bootstrap.php';
use App\Controllers\CalorieController;
$ctrl   = new CalorieController();
$action = $_POST['action'] ?? '';
match($action) {
    'add_food'    => $ctrl->addFood(),
    'delete_food' => $ctrl->deleteFood(),
    default       => $ctrl->adminIndex(),
};
