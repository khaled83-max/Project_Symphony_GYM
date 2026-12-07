<?php
require_once __DIR__ . '/../../app/Core/bootstrap.php';
use App\Controllers\ScheduleController;
$ctrl   = new ScheduleController();
$action = $_POST['action'] ?? '';
match($action) {
    'add'    => $ctrl->store(),
    'delete' => $ctrl->destroy(),
    default  => $ctrl->adminIndex(),
};
