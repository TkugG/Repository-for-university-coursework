<?php
declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL);

require_once __DIR__ . '/config/security.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/classes/Pet.php';
require_once __DIR__ . '/classes/Food.php';
require_once __DIR__ . '/classes/FeedingCalculator.php';
require_once __DIR__ . '/classes/FeedingSchedule.php';
require_once __DIR__ . '/classes/NutritionValidator.php';

sendSecurityHeaders(true);
initSecureSession();

function jsonResponse(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function requireMethod(string $expected): void
{
    $actual = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if ($actual !== $expected) {
        header('Allow: ' . $expected);
        jsonResponse([
            'success' => false,
            'message' => 'HTTP Method ไม่ได้รับอนุญาตสำหรับ endpoint นี้',
        ], 405);
    }
}

function requireCsrf(): void
{
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['_csrf_token'] ?? null);
    if (!verifyCsrfToken(is_string($token) ? $token : null)) {
        jsonResponse([
            'success' => false,
            'message' => 'CSRF token ไม่ถูกต้องหรือหมดอายุ กรุณารีเฟรชหน้าเว็บ',
        ], 403);
    }
}

function requireAuth(): int
{
    if (!isset($_SESSION['user_id']) || !is_numeric($_SESSION['user_id'])) {
        jsonResponse([
            'success'   => false,
            'logged_in' => false,
            'message'   => 'กรุณาเข้าสู่ระบบก่อนดำเนินการ',
        ], 401);
    }
    return (int)$_SESSION['user_id'];
}

$action = (string)($_GET['action'] ?? '');

try {
    switch ($action) {
        case 'check_session':
            requireMethod('GET');
            if (isset($_SESSION['user_id']) && is_numeric($_SESSION['user_id'])) {
                jsonResponse([
                    'logged_in'  => true,
                    'user_id'    => (int)$_SESSION['user_id'],
                    'user_name'  => (string)($_SESSION['user_name'] ?? 'ผู้ใช้งาน'),
                    'csrf_token' => getCsrfToken(),
                ]);
            }
            jsonResponse([
                'logged_in'  => false,
                'csrf_token' => getCsrfToken(),
            ]);

        case 'register':
            requireMethod('POST');
            requireCsrf();

            $validated = NutritionValidator::validateRegisterPayload($_POST);
            if (!$validated['valid']) {
                jsonResponse([
                    'success' => false,
                    'message' => $validated['errors'][0],
                    'errors'  => $validated['errors'],
                ], 400);
            }

            $pdo = getDatabaseConnection();
            $email = $validated['data']['email'];
            $fullname = $validated['data']['fullname'];
            $password = $validated['data']['password'];

            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                jsonResponse([
                    'success' => false,
                    'message' => 'อีเมลนี้ถูกใช้งานแล้ว',
                ], 409);
            }

            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (fullname, email, password) VALUES (?, ?, ?)');
            $stmt->execute([$fullname, $email, $hashedPassword]);

            $newUserId = (int)$pdo->lastInsertId();
            session_regenerate_id(true);
            $newCsrf = regenerateCsrfToken();
            $_SESSION['user_id'] = $newUserId;
            $_SESSION['user_name'] = $fullname;

            jsonResponse([
                'success'    => true,
                'message'    => 'สมัครสมาชิกสำเร็จ',
                'user_id'    => $newUserId,
                'user_name'  => $fullname,
                'csrf_token' => $newCsrf,
            ], 201);

        case 'login':
            requireMethod('POST');
            requireCsrf();

            $validated = NutritionValidator::validateLoginPayload($_POST);
            if (!$validated['valid']) {
                jsonResponse([
                    'success' => false,
                    'message' => $validated['errors'][0],
                    'errors'  => $validated['errors'],
                ], 400);
            }

            $email = $validated['data']['email'];
            $password = $validated['data']['password'];
            $clientIp = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
            $rateKey = $clientIp . '|' . $email;

            $retryAfter = checkLoginRateLimit($rateKey);
            if ($retryAfter !== null) {
                header('Retry-After: ' . $retryAfter);
                jsonResponse([
                    'success' => false,
                    'message' => sprintf('พยายามเข้าสู่ระบบผิดหลายครั้ง กรุณารอ %d วินาที', $retryAfter),
                ], 429);
            }

            $pdo = getDatabaseConnection();
            $stmt = $pdo->prepare('SELECT id, fullname, password FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, (string)$user['password'])) {
                recordLoginFailure($rateKey);
                jsonResponse([
                    'success' => false,
                    'message' => 'อีเมลหรือรหัสผ่านไม่ถูกต้อง',
                ], 401);
            }

            clearLoginFailures($rateKey);
            session_regenerate_id(true);
            $newCsrf = regenerateCsrfToken();
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['user_name'] = (string)$user['fullname'];

            jsonResponse([
                'success'    => true,
                'message'    => 'เข้าสู่ระบบสำเร็จ',
                'user_id'    => (int)$user['id'],
                'user_name'  => (string)$user['fullname'],
                'csrf_token' => $newCsrf,
            ]);

        case 'logout':
            requireMethod('POST');
            requireCsrf();

            destroySessionCompletely();
            initSecureSession();
            $newCsrf = regenerateCsrfToken();

            jsonResponse([
                'success'    => true,
                'message'    => 'ออกจากระบบเรียบร้อยแล้ว',
                'csrf_token' => $newCsrf,
            ]);

        case 'calculate':
            requireMethod('POST');

            $validated = NutritionValidator::validatePetPayload($_POST, false);
            if (!$validated['valid']) {
                jsonResponse([
                    'success' => false,
                    'message' => $validated['errors'][0],
                    'errors'  => $validated['errors'],
                ], 400);
            }

            $d = $validated['data'];
            $pet = Pet::createFromArray($d);
            $food = new Food('อาหารสัตว์เลี้ยง', $d['food_type'], $d['calories_per_100g']);
            $schedule = new FeedingSchedule($d['meals_per_day'], $d['first_meal_time']);
            $calculator = new FeedingCalculator();

            jsonResponse([
                'success' => true,
                'data'    => $calculator->calculatePlan($pet, $food, $schedule),
            ]);

        case 'save_pet':
            requireMethod('POST');
            requireCsrf();
            $userId = requireAuth();

            $validated = NutritionValidator::validatePetPayload($_POST, true);
            if (!$validated['valid']) {
                jsonResponse([
                    'success' => false,
                    'message' => $validated['errors'][0],
                    'errors'  => $validated['errors'],
                ], 400);
            }

            $d = $validated['data'];
            $rawPetId = $_POST['pet_id'] ?? null;
            $hasPetId = $rawPetId !== null && $rawPetId !== '';
            $pdo = getDatabaseConnection();

            if ($hasPetId) {
                $petId = NutritionValidator::validatePositiveId($rawPetId);
                if ($petId === null) {
                    jsonResponse([
                        'success' => false,
                        'message' => 'รหัสสัตว์เลี้ยงไม่ถูกต้อง',
                    ], 400);
                }

                $checkStmt = $pdo->prepare('SELECT id, user_id FROM pets WHERE id = ?');
                $checkStmt->execute([$petId]);
                $existing = $checkStmt->fetch();

                if (!$existing) {
                    jsonResponse([
                        'success' => false,
                        'message' => 'ไม่พบข้อมูลสัตว์เลี้ยงที่ต้องการแก้ไข',
                    ], 404);
                }

                if ((int)$existing['user_id'] !== $userId) {
                    jsonResponse([
                        'success' => false,
                        'message' => 'คุณไม่มีสิทธิ์แก้ไขข้อมูลสัตว์เลี้ยงนี้',
                    ], 403);
                }

                $stmt = $pdo->prepare(
                    'UPDATE pets
                     SET name = ?, species = ?, weight = ?, age_stage = ?, activity_level = ?,
                         is_neutered = ?, breed_size = ?, food_type = ?, calories_per_100g = ?,
                         meals_per_day = ?, first_meal_time = ?
                     WHERE id = ? AND user_id = ?'
                );
                $stmt->execute([
                    $d['name'],
                    $d['species'],
                    $d['weight'],
                    $d['age_stage'],
                    $d['activity_level'],
                    $d['is_neutered'] ? 1 : 0,
                    $d['breed_size'],
                    $d['food_type'],
                    $d['calories_per_100g'],
                    $d['meals_per_day'],
                    $d['first_meal_time'],
                    $petId,
                    $userId,
                ]);

                jsonResponse([
                    'success' => true,
                    'message' => 'อัปเดตข้อมูลสัตว์เลี้ยงเรียบร้อย!',
                    'pet_id'  => $petId,
                ]);
            }

            $stmt = $pdo->prepare(
                'INSERT INTO pets
                    (user_id, name, species, weight, age_stage, activity_level, is_neutered,
                     breed_size, food_type, calories_per_100g, meals_per_day, first_meal_time)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $userId,
                $d['name'],
                $d['species'],
                $d['weight'],
                $d['age_stage'],
                $d['activity_level'],
                $d['is_neutered'] ? 1 : 0,
                $d['breed_size'],
                $d['food_type'],
                $d['calories_per_100g'],
                $d['meals_per_day'],
                $d['first_meal_time'],
            ]);

            jsonResponse([
                'success' => true,
                'message' => 'บันทึกสัตว์เลี้ยงใหม่เรียบร้อย!',
                'pet_id'  => (int)$pdo->lastInsertId(),
            ], 201);

        case 'get_pets':
            requireMethod('GET');
            $userId = requireAuth();

            $pdo = getDatabaseConnection();
            $stmt = $pdo->prepare(
                'SELECT id, name, species, weight, age_stage, activity_level, is_neutered,
                        breed_size, food_type, calories_per_100g, meals_per_day,
                        first_meal_time, created_at
                 FROM pets
                 WHERE user_id = ?
                 ORDER BY id DESC'
            );
            $stmt->execute([$userId]);
            $pets = $stmt->fetchAll();

            jsonResponse([
                'success' => true,
                'pets'    => $pets,
            ]);

        case 'delete_pet':
            requireMethod('POST');
            requireCsrf();
            $userId = requireAuth();

            $petId = NutritionValidator::validatePositiveId($_POST['pet_id'] ?? null);
            if ($petId === null) {
                jsonResponse([
                    'success' => false,
                    'message' => 'รหัสสัตว์เลี้ยงไม่ถูกต้อง',
                ], 400);
            }

            $pdo = getDatabaseConnection();
            $checkStmt = $pdo->prepare('SELECT id, user_id FROM pets WHERE id = ?');
            $checkStmt->execute([$petId]);
            $existing = $checkStmt->fetch();

            if (!$existing) {
                jsonResponse([
                    'success' => false,
                    'message' => 'ไม่พบข้อมูลสัตว์เลี้ยงที่ต้องการลบ',
                ], 404);
            }

            if ((int)$existing['user_id'] !== $userId) {
                jsonResponse([
                    'success' => false,
                    'message' => 'คุณไม่มีสิทธิ์ลบข้อมูลสัตว์เลี้ยงนี้',
                ], 403);
            }

            $stmt = $pdo->prepare('DELETE FROM pets WHERE id = ? AND user_id = ?');
            $stmt->execute([$petId, $userId]);

            jsonResponse([
                'success' => true,
                'message' => 'ลบข้อมูลสัตว์เลี้ยงเรียบร้อย',
            ]);

        default:
            jsonResponse([
                'success' => false,
                'message' => 'Invalid Action',
            ], 404);
    }
} catch (InvalidArgumentException $e) {
    jsonResponse([
        'success' => false,
        'message' => $e->getMessage(),
    ], 400);
} catch (Throwable $e) {
    error_log('[pet-nutrition api error] ' . $e->getMessage());
    jsonResponse([
        'success' => false,
        'message' => 'เกิดข้อผิดพลาดภายในระบบ กรุณาลองใหม่อีกครั้ง',
    ], 500);
}
