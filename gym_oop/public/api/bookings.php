<?php
require_once __DIR__ . '/../../app/Core/bootstrap.php';
use App\Controllers\BookingController;
$ctrl   = new BookingController();
$action = $_POST['action'] ?? $_GET['action'] ?? '';
match($action) {
    'book'   => $ctrl->apiBook(),
    'cancel' => $ctrl->apiCancel(),
    'mine'   => $ctrl->apiMine(),
    'all'    => $ctrl->apiAll(),
    default  => $ctrl->apiMine(),
};
