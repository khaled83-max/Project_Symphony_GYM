<?php
// ============================================================
//  GymPulse OOP — Base Model
//  All models extend this to access PDO and shared helpers.
// ============================================================

namespace App\Models;

use App\Core\Database;
use PDO;
use PDOStatement;

abstract class Model
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // ---- Query helpers ---------------------------------------

    /**
     * Run a SELECT and return all rows.
     */
    protected function query(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Run a SELECT and return a single row (or null).
     */
    protected function queryOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /**
     * Run an INSERT / UPDATE / DELETE and return affected rows.
     */
    protected function execute(string $sql, array $params = []): int
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /**
     * Run an INSERT and return the last inserted ID.
     */
    protected function insert(string $sql, array $params = []): int
    {
        $this->execute($sql, $params);
        return (int)$this->db->lastInsertId();
    }

    /**
     * Return a scalar value (e.g. COUNT).
     */
    protected function scalar(string $sql, array $params = []): mixed
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }
}
