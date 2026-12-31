<?php
declare(strict_types=1);

class FeedingCalculator
{
    public function calculateRER(float $weight): float
    {
        if (!is_finite($weight) || $weight <= 0.0) {
            throw new InvalidArgumentException('น้ำหนักต้องมากกว่า 0 กก.');
        }
        return 70.0 * pow($weight, 0.75);
    }

    public function calculateDER(Pet $pet): float
    {
        return $this->calculateRER($pet->getWeight()) * $pet->getDERMultiplier();
    }

    public function calculateDailyPortion(Pet $pet, Food $food): float
    {
        $der = $this->calculateDER($pet);
        return $der / $food->getCaloriesPerGram();
    }

    public function calculateWaterRequirement(Pet $pet): float
    {
        return $pet->getWeight() * 55.0;
    }

    public function calculatePlan(Pet $pet, Food $food, FeedingSchedule $schedule): array
    {
        $rer = $this->calculateRER($pet->getWeight());
        $factor = $pet->getDERMultiplier();
        $der = $rer * $factor;
        $dailyGrams = $der / $food->getCaloriesPerGram();
        $mealGrams = $schedule->calculatePortionPerMeal($dailyGrams);
        $water = $this->calculateWaterRequirement($pet);

        return [
            'rer'        => round($rer, 2),
            'factor'     => $factor,
            'der'        => round($der, 2),
            'dailyGrams' => round($dailyGrams, 2),
            'mealGrams'  => round($mealGrams, 2),
            'water'      => round($water, 1),
            'slots'      => $schedule->getMealSlots($dailyGrams),
        ];
    }
}
