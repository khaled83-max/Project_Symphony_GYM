<?php
// ============================================================
//  GymPulse OOP — Bootstrap
//  Every public-facing page starts with:
//    require_once __DIR__ . '/../../app/Core/bootstrap.php';
// ============================================================

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Autoloader.php';

use App\Core\Session;
Session::start();
