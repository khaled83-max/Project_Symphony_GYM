<?php


namespace App\Models;

class CalorieModel extends Model
{
    // ---- Food Log --------------------------------------------

    public function getLog(int $userId, string $date): array
    {
        return $this->query('
            SELECT * FROM calorie_log
            WHERE user_id = ? AND logged_date = ?
            ORDER BY created_at
        ', [$userId, $date]);
    }

    public function getSummary(int $userId, int $days = 7): array
    {
        return $this->query('
            SELECT logged_date,
                   SUM(calories)  AS total_calories,
                   SUM(protein_g) AS total_protein,
                   SUM(carbs_g)   AS total_carbs,
                   SUM(fat_g)     AS total_fat
            FROM calorie_log
            WHERE user_id = ? AND logged_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
            GROUP BY logged_date
            ORDER BY logged_date
        ', [$userId, $days]);
    }

    public function getTodayTotals(int $userId): array
    {
        $row = $this->queryOne('
            SELECT
                COALESCE(SUM(calories),  0) AS calories,
                COALESCE(SUM(protein_g), 0) AS protein,
                COALESCE(SUM(carbs_g),   0) AS carbs,
                COALESCE(SUM(fat_g),     0) AS fat
            FROM calorie_log
            WHERE user_id = ? AND logged_date = CURDATE()
        ', [$userId]);

        return $row ?? ['calories' => 0, 'protein' => 0, 'carbs' => 0, 'fat' => 0];
    }

    public function addEntry(int $userId, array $data): int
    {
        return $this->insert('
            INSERT INTO calorie_log
                (user_id, food_name, calories, protein_g, carbs_g, fat_g, meal_type, logged_date)
            VALUES (?,?,?,?,?,?,?,?)
        ', [
            $userId,
            $data['food_name'],
            (int)$data['calories'],
            (float)($data['protein_g'] ?? 0),
            (float)($data['carbs_g']   ?? 0),
            (float)($data['fat_g']     ?? 0),
            $data['meal_type']   ?? 'snack',
            $data['logged_date'] ?? date('Y-m-d'),
        ]);
    }

    public function deleteEntry(int $id, int $userId): bool
    {
        return $this->execute(
            'DELETE FROM calorie_log WHERE id=? AND user_id=?',
            [$id, $userId]
        ) > 0;
    }

    // ---- Food Database (admin) -------------------------------

    public function searchFoods(string $query = '', int $limit = 30): array
    {
        return $this->query(
            'SELECT * FROM foods WHERE name LIKE ? ORDER BY name LIMIT ?',
            ['%' . $query . '%', $limit]
        );
    }

    public function getAllFoods(): array
    {
        return $this->query('SELECT * FROM foods ORDER BY category, name');
    }

    public function countFoods(): int
    {
        return (int)$this->scalar('SELECT COUNT(*) FROM foods');
    }

    public function addFood(array $data): int
    {
        return $this->insert('
            INSERT INTO foods (name, calories, protein_g, carbs_g, fat_g, serving_g, category)
            VALUES (?,?,?,?,?,?,?)
        ', [
            $data['name'],
            (int)$data['calories'],
            (float)($data['protein_g'] ?? 0),
            (float)($data['carbs_g']   ?? 0),
            (float)($data['fat_g']     ?? 0),
            (int)($data['serving_g']   ?? 100),
            $data['category'] ?? 'Other',
        ]);
    }

    public function deleteFood(int $id): bool
    {
        return $this->execute('DELETE FROM foods WHERE id=?', [$id]) > 0;
    }
}
