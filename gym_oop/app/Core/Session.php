<?php
// ============================================================
//  GymPulse OOP — Session Class
//  Manages all session operations, flash messages, and auth.
// ============================================================

namespace App\Core;

class Session
{
    private static bool $started = false;

    // ---- Start -----------------------------------------------

    public static function start(): void
    {
        if (!self::$started && session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'lifetime' => SESSION_LIFETIME,
                'path'     => '/',
                'secure'   => false,   // set true on HTTPS
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
            self::$started = true;
        }
    }

    // ---- Get / Set / Delete ----------------------------------

    public static function set(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    public static function has(string $key): bool
    {
        self::start();
        return isset($_SESSION[$key]);
    }

    public static function delete(string $key): void
    {
        self::start();
        unset($_SESSION[$key]);
    }

    public static function destroy(): void
    {
        self::start();
        session_destroy();
        self::$started = false;
    }

    // ---- Flash messages --------------------------------------

    public static function flash(string $type, string $msg): void
    {
        self::set('flash', ['type' => $type, 'msg' => $msg]);
    }

    public static function getFlash(): ?array
    {
        $flash = self::get('flash');
        self::delete('flash');
        return $flash;
    }

    // ---- Auth helpers ----------------------------------------

    public static function isLoggedIn(): bool
    {
        return self::has('user_id');
    }

    public static function isAdmin(): bool
    {
        return self::get('role') === 'admin';
    }

    public static function requireLogin(): void
    {
        if (!self::isLoggedIn()) {
            header('Location: ' . SITE_URL . '/login.php');
            exit;
        }
    }

    public static function requireAdmin(): void
    {
        if (!self::isAdmin()) {
            header('Location: ' . SITE_URL . '/login.php?error=unauthorized');
            exit;
        }
    }

    public static function currentUser(): array
    {
        return [
            'id'    => self::get('user_id'),
            'name'  => self::get('user_name',  'Guest'),
            'email' => self::get('user_email', ''),
            'role'  => self::get('role',       'user'),
        ];
    }

    public static function loginUser(array $user): void
    {
        self::set('user_id',    $user['id']);
        self::set('user_name',  $user['name']);
        self::set('user_email', $user['email']);
        self::set('role',       $user['role']);
    }
}
