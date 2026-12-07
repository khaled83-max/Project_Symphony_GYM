<?php


namespace App\Models;

use PDOException;

class BookingModel extends Model
{

    public function getByUser(int $userId): array
    {
        return $this->query('
            SELECT bk.id, bk.booked_at, bk.status,
                   a.title, a.category, a.duration_min, a.trainer,
                   s.day_of_week, s.start_time, s.end_time, s.room
            FROM bookings bk
            JOIN schedules s ON s.id = bk.schedule_id
            JOIN activities a ON a.id = s.activity_id
            WHERE bk.user_id = ?
            ORDER BY bk.booked_at DESC
        ', [$userId]);
    }

    public function getAll(int $limit = 200): array
    {
        return $this->query('
            SELECT bk.id, bk.booked_at, bk.status,
                   u.name AS user_name, u.email AS user_email,
                   a.title, a.category,
                   s.day_of_week, s.start_time, s.end_time, s.room
            FROM bookings bk
            JOIN users u ON u.id = bk.user_id
            JOIN schedules s ON s.id = bk.schedule_id
            JOIN activities a ON a.id = s.activity_id
            ORDER BY bk.booked_at DESC
            LIMIT ?
        ', [$limit]);
    }

    public function getRecentConfirmed(int $limit = 8): array
    {
        return $this->query('
            SELECT bk.booked_at, u.name AS user_name, a.title, s.day_of_week, s.start_time
            FROM bookings bk
            JOIN users u ON u.id = bk.user_id
            JOIN schedules s ON s.id = bk.schedule_id
            JOIN activities a ON a.id = s.activity_id
            WHERE bk.status = "confirmed"
            ORDER BY bk.booked_at DESC
            LIMIT ?
        ', [$limit]);
    }

    public function countConfirmed(): int
    {
        return (int)$this->scalar('SELECT COUNT(*) FROM bookings WHERE status="confirmed"');
    }

    public function countByUser(int $userId): int
    {
        return (int)$this->scalar(
            'SELECT COUNT(*) FROM bookings WHERE user_id=? AND status="confirmed"',
            [$userId]
        );
    }



    public function book(int $userId, int $scheduleId): array
    {
        // Check schedule exists + capacity
        $slot = $this->queryOne('
            SELECT a.max_spots,
                   (SELECT COUNT(*) FROM bookings b WHERE b.schedule_id=s.id AND b.status="confirmed") AS taken
            FROM schedules s
            JOIN activities a ON a.id = s.activity_id
            WHERE s.id = ?
        ', [$scheduleId]);

        if (!$slot) {
            return ['error' => 'Schedule not found.', 'code' => 404];
        }
        if ($slot['taken'] >= $slot['max_spots']) {
            return ['error' => 'Class is full.', 'code' => 409];
        }

        try {
            $this->insert(
                'INSERT INTO bookings (user_id, schedule_id) VALUES (?,?)',
                [$userId, $scheduleId]
            );
            return ['ok' => true, 'message' => 'Booked successfully!'];
        } catch (PDOException $e) {
            return ['error' => 'You already booked this session.', 'code' => 409];
        }
    }

  
    public function cancel(int $bookingId, int $userId): bool
    {
        return $this->execute(
            'UPDATE bookings SET status="cancelled" WHERE id=? AND user_id=?',
            [$bookingId, $userId]
        ) > 0;
    }
}
