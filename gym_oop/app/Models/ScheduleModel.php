<?php
// ============================================================
//  GymPulse OOP — Schedule Model
// ============================================================

namespace App\Models;

class ScheduleModel extends Model
{
    private const DAY_ORDER = '"Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday"';

    // ---- Finders ---------------------------------------------

    public function getAll(?string $day = null): array
    {
        $select = '
            SELECT s.*, a.title, a.category, a.duration_min, a.calories_burn, a.trainer, a.max_spots,
                   (SELECT COUNT(*) FROM bookings b WHERE b.schedule_id=s.id AND b.status="confirmed") AS booked
            FROM schedules s
            JOIN activities a ON a.id = s.activity_id
        ';

        if ($day) {
            return $this->query($select . ' WHERE s.day_of_week=? ORDER BY s.start_time', [$day]);
        }

        return $this->query(
            $select . ' ORDER BY FIELD(s.day_of_week,' . self::DAY_ORDER . '), s.start_time'
        );
    }

    public function findById(int $id): ?array
    {
        return $this->queryOne('
            SELECT s.*, a.title, a.category, a.max_spots,
                   (SELECT COUNT(*) FROM bookings b WHERE b.schedule_id=s.id AND b.status="confirmed") AS booked
            FROM schedules s JOIN activities a ON a.id=s.activity_id
            WHERE s.id = ?
        ', [$id]);
    }

    public function count(): int
    {
        return (int)$this->scalar('SELECT COUNT(*) FROM schedules');
    }

    // ---- Mutations -------------------------------------------

    public function create(array $data): int
    {
        return $this->insert('
            INSERT INTO schedules (activity_id, day_of_week, start_time, end_time, room)
            VALUES (?,?,?,?,?)
        ', [
            (int)$data['activity_id'],
            $data['day_of_week'],
            $data['start_time'],
            $data['end_time'],
            $data['room'] ?? 'Main Floor',
        ]);
    }

    public function delete(int $id): bool
    {
        return $this->execute('DELETE FROM schedules WHERE id=?', [$id]) > 0;
    }
}
