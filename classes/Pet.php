<?php
declare(strict_types=1);

abstract class Pet
{
    public const VALID_AGE_STAGES = ['pup', 'adult', 'senior'];
    public const VALID_ACTIVITY_LEVELS = ['low', 'normal', 'high'];

    protected string $name;
    protected float $weight;
    protected string $ageStage;
    protected string $activityLevel;
    protected bool $isNeutered;

    public function __construct(
        string $name,
        float $weight,
        string $ageStage,
        string $activityLevel,
        bool $isNeutered
    ) {
        $trimmedName = trim($name);
        if ($trimmedName === '' || mb_strlen($trimmedName) > 100) {
            throw new InvalidArgumentException('ชื่อสัตว์เลี้ยงต้องมีความยาว 1-100 ตัวอักษร');
        }
        if (!is_finite($weight) || $weight < 0.1 || $weight > 200.0) {
            throw new InvalidArgumentException('น้ำหนักต้องอยู่ระหว่าง 0.1 ถึง 200.0 กก.');
        }
        if (!in_array($ageStage, self::VALID_AGE_STAGES, true)) {
            throw new InvalidArgumentException('ช่วงวัยไม่ถูกต้อง');
        }
        if (!in_array($activityLevel, self::VALID_ACTIVITY_LEVELS, true)) {
            throw new InvalidArgumentException('ระดับกิจกรรมไม่ถูกต้อง');
        }

        $this->name = $trimmedName;
        $this->weight = $weight;
        $this->ageStage = $ageStage;
        $this->activityLevel = $activityLevel;
        $this->isNeutered = $isNeutered;
    }

    public static function createFromArray(array $data): self
    {
        $species = $data['species'] ?? '';
        if ($species === 'dog') {
            return new Dog(
                (string)($data['name'] ?? 'น้อง'),
                (float)($data['weight'] ?? 0),
                (string)($data['age_stage'] ?? ''),
                (string)($data['activity_level'] ?? ''),
                (bool)($data['is_neutered'] ?? false),
                (string)($data['breed_size'] ?? 'medium')
            );
        }
        if ($species === 'cat') {
            return new Cat(
                (string)($data['name'] ?? 'น้อง'),
                (float)($data['weight'] ?? 0),
                (string)($data['age_stage'] ?? ''),
                (string)($data['activity_level'] ?? ''),
                (bool)($data['is_neutered'] ?? false)
            );
        }

        throw new InvalidArgumentException('ชนิดสัตว์เลี้ยงต้องเป็น dog หรือ cat เท่านั้น');
    }

    public function getName(): string { return $this->name; }
    public function getWeight(): float { return $this->weight; }
    public function getAgeStage(): string { return $this->ageStage; }
    public function getActivityLevel(): string { return $this->activityLevel; }
    public function isNeutered(): bool { return $this->isNeutered; }

    abstract public function getSpecies(): string;
    abstract public function getDERMultiplier(): float;
}

class Dog extends Pet
{
    public const VALID_BREED_SIZES = ['small', 'medium', 'large'];

    private string $breedSize;

    public function __construct(
        string $name,
        float $weight,
        string $ageStage,
        string $activityLevel,
        bool $isNeutered,
        string $breedSize = 'medium'
    ) {
        parent::__construct($name, $weight, $ageStage, $activityLevel, $isNeutered);
        if (!in_array($breedSize, self::VALID_BREED_SIZES, true)) {
            throw new InvalidArgumentException('ขนาดสายพันธุ์ไม่ถูกต้อง');
        }
        $this->breedSize = $breedSize;
    }

    public function getSpecies(): string { return 'dog'; }
    public function getBreedSize(): string { return $this->breedSize; }

    public function getDERMultiplier(): float
    {
        $baseFactor = match ($this->ageStage) {
            'pup'    => 2.0,
            'senior' => 1.1,
            default  => 1.6,
        };

        $actMod = match ($this->activityLevel) {
            'low'   => 0.85,
            'high'  => 1.25,
            default => 1.0,
        };

        $neutMod = $this->isNeutered ? 0.85 : 1.0;

        $sizeMod = match ($this->breedSize) {
            'small' => 1.1,
            'large' => 0.9,
            default => 1.0,
        };

        return round($baseFactor * $actMod * $neutMod * $sizeMod, 2);
    }
}

class Cat extends Pet
{
    public function getSpecies(): string { return 'cat'; }

    public function getDERMultiplier(): float
    {
        $baseFactor = match ($this->ageStage) {
            'pup'    => 2.5,
            'senior' => 1.0,
            default  => 1.2,
        };

        $actMod = match ($this->activityLevel) {
            'low'   => 0.85,
            'high'  => 1.20,
            default => 1.0,
        };

        $neutMod = $this->isNeutered ? 0.85 : 1.0;

        return round($baseFactor * $actMod * $neutMod, 2);
    }
}
