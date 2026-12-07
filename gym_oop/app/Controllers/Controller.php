<?php
// ============================================================
//  GymPulse OOP — Base Controller
//  Provides shared rendering, redirect, and JSON helpers.
// ============================================================

namespace App\Controllers;

use App\Core\Session;

abstract class Controller
{
    // ---- View rendering --------------------------------------

    /**
     * Render a view file. Variables passed in $data are extracted
     * and available inside the view template.
     */
    protected function render(string $view, array $data = []): void
    {
        // Always expose session helpers to views
        $data['session']    = new \App\Core\Session();
        $data['loggedIn']   = Session::isLoggedIn();
        $data['isAdmin']    = Session::isAdmin();
        $data['user']       = Session::currentUser();
        $data['flash']      = Session::getFlash();
        $data['siteUrl']    = SITE_URL;

        extract($data);

        $viewPath = __DIR__ . '/../Views/' . $view . '.php';

        if (!file_exists($viewPath)) {
            die("View not found: {$view}");
        }

        require $viewPath;
    }

    // ---- Redirect --------------------------------------------

    protected function redirect(string $path): void
    {
        header('Location: ' . SITE_URL . '/' . ltrim($path, '/'));
        exit;
    }

    protected function redirectBack(string $fallback = ''): void
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? '';
        header('Location: ' . ($ref ?: SITE_URL . '/' . $fallback));
        exit;
    }

    // ---- JSON response (for AJAX endpoints) ------------------

    protected function json(mixed $data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    // ---- Input helpers ---------------------------------------

    protected function post(string $key, mixed $default = ''): mixed
    {
        return $_POST[$key] ?? $default;
    }

    protected function get(string $key, mixed $default = ''): mixed
    {
        return $_GET[$key] ?? $default;
    }

    protected function input(string $key, mixed $default = ''): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }
}
