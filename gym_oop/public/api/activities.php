<?php
require_once __DIR__ . '/../../app/Core/bootstrap.php';
use App\Controllers\ActivityController;
$ctrl   = new ActivityController();
$action = $_GET['action'] ?? 'list';
match($action) {
    'get'  => $ctrl->apiGet(),
    default => $ctrl->apiList(),
};
