<?php
require_once __DIR__ . '/../../app/Core/bootstrap.php';
use App\Controllers\AdminUserController;
$ctrl   = new AdminUserController();
$action = $_POST['action'] ?? '';
match($action) {
    'delete' => $ctrl->destroy(),
    default  => $ctrl->index(),
};
