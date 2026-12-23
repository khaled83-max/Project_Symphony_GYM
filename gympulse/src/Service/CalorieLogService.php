<?php

namespace App\Service;

use App\Entity\CalorieLog;
use App\Entity\Food;
use App\Entity\User;
use App\Enum\MealType;
use App\Repository\CalorieLogRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class CalorieLogService
{
    public function __construct(
        private EntityManagerInterface $em,
        private CalorieLogRepository $logs,
    ) {
    }

    public function log(User $user, int $foodId, float $servings, MealType $mealType, ?\DateTimeImmutable $date = null): CalorieLog
    {
        $log = (new CalorieLog())->setUser($user);
        $this->applyServing($log, $foodId, $servings, $mealType, $date ?? new \DateTimeImmutable('today'));
        $this->em->persist($log);
        $this->em->flush();

        return $log;
    }

    public function update(CalorieLog $log, int $foodId, float $servings, MealType $mealType, ?\DateTimeImmutable $date = null): void
    {
        $this->applyServing($log, $foodId, $servings, $mealType, $date ?? $log->getLoggedDate());
        $log->setUpdatedAt(new \DateTimeImmutable());
        $this->em->flush();
    }

    public function delete(CalorieLog $log): void
    {
        $this->em->remove($log);
        $this->em->flush();
    }

    public function dailyTotals(User $user, ?\DateTimeImmutable $date = null): array
    {
        return $this->logs->getDailyTotals($user, $date ?? new \DateTimeImmutable('today'));
    }

    public function sevenDayHistory(User $user): array
    {
        return $this->logs->getDailySummary($user, 7);
    }

    private function applyServing(CalorieLog $log, int $foodId, float $servings, MealType $mealType, \DateTimeImmutable $date): void
    {
        $date = $date->setTime(0, 0);
        if ($date > new \DateTimeImmutable('today') || !is_finite($servings) || $servings <= 0) {
            throw new \InvalidArgumentException('Use a positive serving count and a date no later than today.');
        }

        $food = $this->em->find(Food::class, $foodId);
        if (!$food) {
            throw new \InvalidArgumentException('Unknown food.');
        }
        // Discard any unsaved changes to the managed food before taking the snapshot.
        $this->em->refresh($food);
        $calories = round($food->getCalories() * $servings);
        $protein = $this->scaleMacro($food->getProteinG(), $servings);
        $carbs = $this->scaleMacro($food->getCarbsG(), $servings);
        $fat = $this->scaleMacro($food->getFatG(), $servings);
        if ($calories < 1 || $calories > 2147483647) {
            throw new \InvalidArgumentException('Serving count is outside the supported calorie range.');
        }

        $log->setFood($food)->setFoodName($food->getName())
            ->setMealType($mealType)->setLoggedDate($date)
            ->setCalories((int) $calories)
            ->setProteinG($protein)->setCarbsG($carbs)->setFatG($fat);
    }

    private function scaleMacro(string $grams, float $servings): string
    {
        $total = round((float) $grams * $servings, 2);
        if ($total < 0 || $total > 9999.99) {
            throw new \InvalidArgumentException('Macro total exceeds the supported range.');
        }

        return number_format($total, 2, '.', '');
    }
}
