<?php
require_once __DIR__ . '/../app/Core/bootstrap.php';
use App\Controllers\AuthController;
$ctrl   = new AuthController();
$action = $_POST['action'] ?? '';
match($action) {
    'login'  => $ctrl->login(),
    default  => $ctrl->showLogin(),
};
