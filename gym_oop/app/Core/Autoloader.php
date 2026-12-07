<?php
// ============================================================
//  GymPulse OOP — Autoloader (PSR-4)
//  Maps App\* to /app/* automatically.
// ============================================================

spl_autoload_register(function (string $class): void {
    // e.g.  App\Models\UserModel  →  /app/Models/UserModel.php
    $prefix = 'App\\';
    $base = __DIR__ . '/../';

    if (str_starts_with($class, $prefix)) {
        $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
        $file     = $base . $relative . '.php';
        if (file_exists($file)) {
            require $file;
        }
    }
});
