<?php
declare(strict_types=1);

class NutritionValidator
{
    public static function validatePetPayload(array $input, bool $requireName = false): array
    {
        $errors = [];

        $species = trim((string)($input['species'] ?? ''));
        if (!in_array($species, ['dog', 'cat'], true)) {
            $errors[] = 'ชนิดสัตว์เลี้ยงต้องเป็น dog หรือ cat เท่านั้น';
        }

        $rawName = trim((string)($input['name'] ?? ''));
        if ($requireName && $rawName === '') {
            $errors[] = 'กรุณาระบุชื่อสัตว์เลี้ยง';
            $name = '';
        } else {
            $name = $rawName !== '' ? $rawName : 'น้อง';
            if (mb_strlen($name) > 100) {
                $errors[] = 'ชื่อสัตว์เลี้ยงต้องไม่เกิน 100 ตัวอักษร';
            }
        }

        $rawWeight = $input['weight'] ?? null;
        $weight = is_scalar($rawWeight) && is_numeric($rawWeight) ? (float)$rawWeight : NAN;
        if (!is_finite($weight) || $weight < 0.1 || $weight > 200.0) {
            $errors[] = 'น้ำหนักต้องเป็นตัวเลขระหว่าง 0.1 ถึง 200.0 กก.';
        }

        $ageStage = trim((string)($input['age_stage'] ?? 'adult'));
        if (!in_array($ageStage, Pet::VALID_AGE_STAGES, true)) {
            $errors[] = 'ช่วงวัยต้องเป็น pup, adult หรือ senior เท่านั้น';
        }

        $activityLevel = trim((string)($input['activity_level'] ?? 'normal'));
        if (!in_array($activityLevel, Pet::VALID_ACTIVITY_LEVELS, true)) {
            $errors[] = 'ระดับกิจกรรมต้องเป็น low, normal หรือ high เท่านั้น';
        }

        $isNeutered = self::parseBoolean($input['is_neutered'] ?? false);
        if ($isNeutered === null) {
            $errors[] = 'สถานะการทำหมันไม่ถูกต้อง';
            $isNeutered = false;
        }

        $rawBreedSize = trim((string)($input['breed_size'] ?? 'medium'));
        if ($species === 'dog') {
            if (!in_array($rawBreedSize, Dog::VALID_BREED_SIZES, true)) {
                $errors[] = 'ขนาดสายพันธุ์ต้องเป็น small, medium หรือ large เท่านั้น';
            }
            $breedSize = $rawBreedSize;
        } else {
            $breedSize = 'medium';
        }

        $foodType = trim((string)($input['food_type'] ?? 'dry'));
        if (!in_array($foodType, Food::VALID_TYPES, true)) {
            $errors[] = 'ประเภทอาหารต้องเป็น dry หรือ wet เท่านั้น';
        }

        $rawCalories = $input['calories_per_100g'] ?? null;
        $calories = is_scalar($rawCalories) && is_numeric($rawCalories) ? (float)$rawCalories : NAN;
        if (!is_finite($calories) || $calories < 10.0 || $calories > 1000.0) {
            $errors[] = 'พลังงานอาหารต้องเป็นตัวเลขระหว่าง 10 ถึง 1000 kcal/100g';
        }

        $rawMeals = $input['meals_per_day'] ?? ($input['meals_count'] ?? null);
        $mealsPerDay = filter_var($rawMeals, FILTER_VALIDATE_INT);
        if ($mealsPerDay === false || $mealsPerDay < 1 || $mealsPerDay > 4) {
            $errors[] = 'จำนวนมื้อต่อวันต้องเป็นจำนวนเต็มระหว่าง 1 ถึง 4 มื้อ';
            $mealsPerDay = 2;
        }

        $firstMealTime = trim((string)($input['first_meal_time'] ?? '08:00'));
        if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $firstMealTime) !== 1) {
            $errors[] = 'เวลามื้อแรกต้องอยู่ในรูปแบบ HH:MM (00:00 - 23:59)';
        }

        return [
            'valid'  => $errors === [],
            'errors' => $errors,
            'data'   => [
                'name'              => $name,
                'species'           => $species,
                'weight'            => $weight,
                'age_stage'         => $ageStage,
                'activity_level'    => $activityLevel,
                'is_neutered'       => $isNeutered,
                'breed_size'        => $breedSize,
                'food_type'         => $foodType,
                'calories_per_100g' => $calories,
                'meals_per_day'     => (int)$mealsPerDay,
                'first_meal_time'   => $firstMealTime,
            ],
        ];
    }

    public static function validateRegisterPayload(array $input): array
    {
        $errors = [];

        $fullname = trim((string)($input['fullname'] ?? ''));
        if ($fullname === '' || mb_strlen($fullname) > 100) {
            $errors[] = 'ชื่อ-นามสกุลต้องมีความยาว 1-100 ตัวอักษร';
        }

        $email = strtolower(trim((string)($input['email'] ?? '')));
        if ($email === '' || mb_strlen($email) > 100 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'รูปแบบอีเมลไม่ถูกต้อง';
        }

        $password = (string)($input['password'] ?? '');
        $pwLen = strlen($password);
        if ($pwLen < 8 || $pwLen > 128) {
            $errors[] = 'รหัสผ่านต้องมีความยาว 8-128 ตัวอักษร';
        }

        return [
            'valid'  => $errors === [],
            'errors' => $errors,
            'data'   => [
                'fullname' => $fullname,
                'email'    => $email,
                'password' => $password,
            ],
        ];
    }

    public static function validateLoginPayload(array $input): array
    {
        $errors = [];

        $email = strtolower(trim((string)($input['email'] ?? '')));
        if ($email === '' || mb_strlen($email) > 100 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'กรุณากรอกอีเมลให้ถูกต้อง';
        }

        $password = (string)($input['password'] ?? '');
        if ($password === '' || strlen($password) > 128) {
            $errors[] = 'กรุณากรอกรหัสผ่านให้ถูกต้อง';
        }

        return [
            'valid'  => $errors === [],
            'errors' => $errors,
            'data'   => [
                'email'    => $email,
                'password' => $password,
            ],
        ];
    }

    public static function validatePositiveId(mixed $raw): ?int
    {
        if (!is_scalar($raw)) {
            return null;
        }
        $id = filter_var($raw, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            return null;
        }
        return (int)$id;
    }

    private static function parseBoolean(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if ($value === 1 || $value === '1' || $value === 'true') {
            return true;
        }
        if ($value === 0 || $value === '0' || $value === 'false' || $value === '' || $value === null) {
            return false;
        }
        return null;
    }
}
