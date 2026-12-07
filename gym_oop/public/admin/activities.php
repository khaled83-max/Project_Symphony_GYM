<?php
require_once __DIR__ . '/../../app/Core/bootstrap.php';
use App\Controllers\ActivityController;
$ctrl   = new ActivityController();
$action = $_POST['action'] ?? '';
match($action) {
    'add'    => $ctrl->store(),
    'edit'   => $ctrl->update(),
    'delete' => $ctrl->destroy(),
    default  => $ctrl->adminPage(),
};
