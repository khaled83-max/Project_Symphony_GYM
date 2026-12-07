<?php


namespace App\Models;

class ActivityModel extends Model
{
    // ---- Finders ---------------------------------------------

    public function getAll(?string $category = null): array
    {
        if ($category) {
            return $this->query(
                'SELECT * FROM activities WHERE category = ? ORDER BY title',
                [$category]
            );
        }
        return $this->query('SELECT * FROM activities ORDER BY category, title');
    }

    public function findById(int $id): ?array
    {
        return $this->queryOne('SELECT * FROM activities WHERE id = ?', [$id]);
    }

    public function count(): int
    {
        return (int)$this->scalar('SELECT COUNT(*) FROM activities');
    }

    public function getTopBooked(int $limit = 5): array
    {
        return $this->query('
            SELECT a.title, a.category, COUNT(bk.id) AS total
            FROM bookings bk
            JOIN schedules s ON s.id = bk.schedule_id
            JOIN activities a ON a.id = s.activity_id
            WHERE bk.status = "confirmed"
            GROUP BY a.id
            ORDER BY total DESC
            LIMIT ?
        ', [$limit]);
    }


    public function create(array $data): int
    {
        return $this->insert('
            INSERT INTO activities
                (title, description, category, duration_min, calories_burn, max_spots, trainer)
            VALUES (?,?,?,?,?,?,?)
        ', [
            $data['title'],
            $data['description'] ?? '',
            $data['category']    ?? '',
            (int)($data['duration_min']  ?? 60),
            (int)($data['calories_burn'] ?? 0),
            (int)($data['max_spots']     ?? 20),
            $data['trainer'] ?? '',
        ]);
    }

    public function update(int $id, array $data): bool
    {
        return $this->execute('
            UPDATE activities
            SET title=?, description=?, category=?, duration_min=?, calories_burn=?, max_spots=?, trainer=?
            WHERE id=?
        ', [
            $data['title'],
            $data['description'] ?? '',
            $data['category']    ?? '',
            (int)($data['duration_min']  ?? 60),
            (int)($data['calories_burn'] ?? 0),
            (int)($data['max_spots']     ?? 20),
            $data['trainer'] ?? '',
            $id,
        ]) > 0;
    }

    public function delete(int $id): bool
    {
        return $this->execute('DELETE FROM activities WHERE id=?', [$id]) > 0;
    }
}
