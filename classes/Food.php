<?php
declare(strict_types=1);

class Food
{
    public const VALID_TYPES = ['dry', 'wet'];

    private string $name;
    private string $foodType;
    private float $caloriesPer100g;

    public function __construct(string $name, string $foodType, float $caloriesPer100g)
    {
        $trimmedName = trim($name);
        if ($trimmedName === '' || mb_strlen($trimmedName) > 100) {
            throw new InvalidArgumentException('ชื่ออาหารต้องมีความยาว 1-100 ตัวอักษร');
        }
        if (!in_array($foodType, self::VALID_TYPES, true)) {
            throw new InvalidArgumentException('ประเภทอาหารต้องเป็น dry หรือ wet เท่านั้น');
        }
        if (!is_finite($caloriesPer100g) || $caloriesPer100g < 10.0 || $caloriesPer100g > 1000.0) {
            throw new InvalidArgumentException('พลังงานอาหารต้องอยู่ระหว่าง 10 ถึง 1000 kcal/100g');
        }

        $this->name = $trimmedName;
        $this->foodType = $foodType;
        $this->caloriesPer100g = $caloriesPer100g;
    }

    public function getName(): string { return $this->name; }
    public function getFoodType(): string { return $this->foodType; }
    public function getCaloriesPer100g(): float { return $this->caloriesPer100g; }

    public function getCaloriesPerGram(): float
    {
        return $this->caloriesPer100g / 100.0;
    }
}
