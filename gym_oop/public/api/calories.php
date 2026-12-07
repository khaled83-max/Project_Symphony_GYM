<?php
require_once __DIR__ . '/../../app/Core/bootstrap.php';
use App\Controllers\CalorieController;
$ctrl   = new CalorieController();
$action = $_POST['action'] ?? $_GET['action'] ?? 'log';
match($action) {
    'log'     => $ctrl->apiLog(),
    'summary' => $ctrl->apiSummary(),
    'foods'   => $ctrl->apiFoods(),
    'add'     => $ctrl->apiAdd(),
    'delete'  => $ctrl->apiDelete(),
    default   => $ctrl->apiLog(),
};
