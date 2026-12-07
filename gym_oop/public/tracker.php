<?php
require_once __DIR__ . '/../app/Core/bootstrap.php';
use App\Controllers\CalorieController;
(new CalorieController())->tracker();
