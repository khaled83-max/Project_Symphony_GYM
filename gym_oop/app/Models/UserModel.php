<?php
// ============================================================
//  GymPulse OOP — User Model
// ============================================================

namespace App\Models;

class UserModel extends Model
{
    // ---- Finders ---------------------------------------------

    public function findById(int $id): ?array
    {
        return $this->queryOne('SELECT * FROM users WHERE id = ?', [$id]);
    }

    public function findByEmail(string $email): ?array
    {
        return $this->queryOne('SELECT * FROM users WHERE email = ?', [$email]);
    }

    public function getAll(): array
    {
        return $this->query('
            SELECT u.*,
                (SELECT COUNT(*) FROM bookings b WHERE b.user_id=u.id AND b.status="confirmed")
                AS active_bookings
            FROM users u
            ORDER BY u.created_at DESC
        ');
    }

    public function count(): int
    {
        return (int)$this->scalar('SELECT COUNT(*) FROM users WHERE role="user"');
    }

    // ---- Mutations -------------------------------------------

    /**
     * Register a new user. Returns ['ok'=>true] or ['error'=>string].
     */
    public function register(string $name, string $email, string $password, string $confirm): array
    {
        // Validate
        $errors = [];
        if (strlen($name) < 2)                         $errors[] = 'Name must be at least 2 characters.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
        if (strlen($password) < 6)                     $errors[] = 'Password must be at least 6 characters.';
        if ($password !== $confirm)                     $errors[] = 'Passwords do not match.';

        if ($errors) {
            return ['error' => implode(' ', $errors)];
        }

        if ($this->findByEmail($email)) {
            return ['error' => 'Email already registered.'];
        }

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $this->insert(
            'INSERT INTO users (name, email, password) VALUES (?,?,?)',
            [$name, $email, $hash]
        );

        return ['ok' => true];
    }

    /**
     * Verify credentials and return the user row, or null on failure.
     */
    public function authenticate(string $email, string $password): ?array
    {
        $user = $this->findByEmail($email);
        if (!$user || !password_verify($password, $user['password'])) {
            return null;
        }
        return $user;
    }

    /**
     * Delete a non-admin user.
     */
    public function delete(int $id): bool
    {
        return $this->execute(
            'DELETE FROM users WHERE id=? AND role != "admin"',
            [$id]
        ) > 0;
    }
}
