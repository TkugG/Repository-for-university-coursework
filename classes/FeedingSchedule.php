<?php
declare(strict_types=1);

class FeedingSchedule
{
    private int $mealsPerDay;
    private string $firstMealTime;

    public function __construct(int $mealsPerDay, string $firstMealTime)
    {
        if ($mealsPerDay < 1 || $mealsPerDay > 4) {
            throw new InvalidArgumentException('จำนวนมื้อต่อวันต้องอยู่ระหว่าง 1 ถึง 4 มื้อ');
        }
        if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $firstMealTime) !== 1) {
            throw new InvalidArgumentException('รูปแบบเวลามื้อแรกต้องเป็น HH:MM (00:00 - 23:59)');
        }

        $this->mealsPerDay = $mealsPerDay;
        $this->firstMealTime = $firstMealTime;
    }

    public function getMealsPerDay(): int { return $this->mealsPerDay; }
    public function getFirstMealTime(): string { return $this->firstMealTime; }

    public function calculatePortionPerMeal(float $dailyGrams): float
    {
        return $dailyGrams / $this->mealsPerDay;
    }

    public function getMealSlots(float $dailyGrams): array
    {
        $portionPerMeal = $this->calculatePortionPerMeal($dailyGrams);

        [$startHour, $startMin] = array_map('intval', explode(':', $this->firstMealTime));
        $startTotalMinutes = ($startHour * 60) + $startMin;
        $intervalMinutes = ($this->mealsPerDay > 1)
            ? (int)round(720 / ($this->mealsPerDay - 1))
            : 0;

        $labelsByCount = [
            1 => ['มื้อหลัก'],
            2 => ['มื้อเช้า', 'มื้อเย็น'],
            3 => ['มื้อเช้า', 'มื้อเที่ยง', 'มื้อเย็น'],
            4 => ['มื้อเช้า', 'มื้อเที่ยง', 'มื้อบ่าย', 'มื้อเย็น'],
        ];
        $mealLabels = $labelsByCount[$this->mealsPerDay];

        $slots = [];
        for ($i = 0; $i < $this->mealsPerDay; $i++) {
            $totalMinutes = ($startTotalMinutes + ($i * $intervalMinutes)) % 1440;
            $currentHour = intdiv($totalMinutes, 60);
            $currentMin = $totalMinutes % 60;

            $slots[] = [
                'time'  => sprintf('%02d:%02d น.', $currentHour, $currentMin),
                'label' => $mealLabels[$i] ?? ('มื้อที่ ' . ($i + 1)),
                'grams' => round($portionPerMeal, 1),
            ];
        }

        return $slots;
    }
}
