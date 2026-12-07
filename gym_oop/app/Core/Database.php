<?php
// ============================================================
//  GymPulse OOP — Database Class (Singleton)
//  Provides a single PDO instance across the entire app.
// ============================================================

namespace App\Core;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $instance = null;

    /** Prevent direct instantiation */
    private function __construct() {}

    /**
     * Returns the shared PDO connection.
     */
    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                DB_HOST, DB_NAME, DB_CHARSET
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                http_response_code(500);
                die(json_encode(['error' => 'DB connection failed: ' . $e->getMessage()]));
            }
        }

        return self::$instance;
    }

    /** Prevent cloning */
    private function __clone() {}
}
