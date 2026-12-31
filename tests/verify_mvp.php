<?php
declare(strict_types=1);

/**
 * Localhost-only automated MVP & defensive security verification suite.
 * Usage: C:\xampp\php\php.exe tests\verify_mvp.php
 */

$baseUrl = 'http://127.0.0.1:8088';

require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/classes/Pet.php';
require_once dirname(__DIR__) . '/classes/Food.php';
require_once dirname(__DIR__) . '/classes/FeedingCalculator.php';
require_once dirname(__DIR__) . '/classes/FeedingSchedule.php';

$passed = 0;
$failed = 0;

function report(bool $ok, string $label, string $detail = ''): void
{
    global $passed, $failed;
    if ($ok) {
        $passed++;
        echo "[PASS] {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

final class TestClient
{
    public array $cookies = [];
    public string $csrf = '';

    public function request(string $method, string $path, array $form = [], array $extraHeaders = []): array
    {
        $url = 'http://127.0.0.1:8088' . $path;
        $headers = $extraHeaders;

        if ($this->cookies !== []) {
            $pairs = [];
            foreach ($this->cookies as $k => $v) {
                $pairs[] = "{$k}={$v}";
            }
            $headers[] = 'Cookie: ' . implode('; ', $pairs);
        }

        $body = '';
        if (strtoupper($method) === 'POST') {
            $body = http_build_query($form);
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        }

        $context = stream_context_create([
            'http' => [
                'method'        => strtoupper($method),
                'header'        => implode("\r\n", $headers),
                'content'       => $body,
                'ignore_errors' => true,
                'timeout'       => 10,
            ],
        ]);

        $raw = @file_get_contents($url, false, $context);
        $respHeaders = function_exists('http_get_last_response_headers')
            ? (http_get_last_response_headers() ?? [])
            : ($http_response_header ?? []);

        $status = 0;
        if (isset($respHeaders[0]) && preg_match('/HTTP\/\S+\s+(\d{3})/', $respHeaders[0], $m)) {
            $status = (int)$m[1];
        }

        $setCookies = [];
        foreach ($respHeaders as $h) {
            if (stripos($h, 'Set-Cookie:') === 0) {
                $cookieLine = trim(substr($h, strlen('Set-Cookie:')));
                $setCookies[] = $cookieLine;
                $firstPart = explode(';', $cookieLine)[0];
                if (str_contains($firstPart, '=')) {
                    [$ck, $cv] = explode('=', $firstPart, 2);
                    $ck = trim($ck);
                    $cv = trim($cv);
                    if ($cv === '' || stripos($cookieLine, 'Max-Age=0') !== false) {
                        unset($this->cookies[$ck]);
                    } else {
                        $this->cookies[$ck] = $cv;
                    }
                }
            }
        }

        $json = is_string($raw) ? json_decode($raw, true) : null;
        if (is_array($json) && isset($json['csrf_token']) && is_string($json['csrf_token'])) {
            $this->csrf = $json['csrf_token'];
        }

        return [
            'status'     => $status,
            'headers'    => $respHeaders,
            'setCookies' => $setCookies,
            'body'       => is_string($raw) ? $raw : '',
            'json'       => is_array($json) ? $json : null,
        ];
    }

    public function headerMap(array $headers): array
    {
        $map = [];
        foreach ($headers as $h) {
            if (str_contains($h, ':')) {
                [$k, $v] = explode(':', $h, 2);
                $map[strtolower(trim($k))] = trim($v);
            }
        }
        return $map;
    }
}

echo "=== 1. OOP vs API Calculation Parity ===\n";
$calc = new FeedingCalculator();
$parityCases = [
    ['label' => 'Dog pup small high intact', 'species' => 'dog', 'name' => 'ลัคกี้', 'weight' => 3.5, 'age_stage' => 'pup', 'activity_level' => 'high', 'is_neutered' => '0', 'breed_size' => 'small', 'food_type' => 'dry', 'calories_per_100g' => 385, 'meals_count' => 3, 'first_meal_time' => '07:00'],
    ['label' => 'Dog adult medium normal intact', 'species' => 'dog', 'name' => 'บัดดี้', 'weight' => 10.0, 'age_stage' => 'adult', 'activity_level' => 'normal', 'is_neutered' => '0', 'breed_size' => 'medium', 'food_type' => 'dry', 'calories_per_100g' => 360, 'meals_count' => 2, 'first_meal_time' => '08:00'],
    ['label' => 'Dog adult large high neutered (E2E benchmark)', 'species' => 'dog', 'name' => 'โกลเด้น', 'weight' => 12.5, 'age_stage' => 'adult', 'activity_level' => 'high', 'is_neutered' => '1', 'breed_size' => 'large', 'food_type' => 'dry', 'calories_per_100g' => 360, 'meals_count' => 3, 'first_meal_time' => '07:30'],
    ['label' => 'Dog senior small low neutered', 'species' => 'dog', 'name' => 'ปู่', 'weight' => 6.0, 'age_stage' => 'senior', 'activity_level' => 'low', 'is_neutered' => '1', 'breed_size' => 'small', 'food_type' => 'wet', 'calories_per_100g' => 95, 'meals_count' => 4, 'first_meal_time' => '06:30'],
    ['label' => 'Cat pup normal intact', 'species' => 'cat', 'name' => 'เหมียว', 'weight' => 1.8, 'age_stage' => 'pup', 'activity_level' => 'normal', 'is_neutered' => '0', 'breed_size' => 'medium', 'food_type' => 'wet', 'calories_per_100g' => 85, 'meals_count' => 4, 'first_meal_time' => '08:00'],
    ['label' => 'Cat senior low neutered 1 meal', 'species' => 'cat', 'name' => 'คุณยาย', 'weight' => 4.2, 'age_stage' => 'senior', 'activity_level' => 'low', 'is_neutered' => '1', 'breed_size' => 'medium', 'food_type' => 'wet', 'calories_per_100g' => 85, 'meals_count' => 1, 'first_meal_time' => '10:15'],
];

$guest = new TestClient();
foreach ($parityCases as $c) {
    $expectedPet = Pet::createFromArray([
        'species'        => $c['species'],
        'name'           => $c['name'],
        'weight'         => $c['weight'],
        'age_stage'      => $c['age_stage'],
        'activity_level' => $c['activity_level'],
        'is_neutered'    => $c['is_neutered'] === '1',
        'breed_size'     => $c['breed_size'],
    ]);
    $expectedFood = new Food('อาหารสัตว์เลี้ยง', $c['food_type'], (float)$c['calories_per_100g']);
    $expectedSched = new FeedingSchedule((int)$c['meals_count'], $c['first_meal_time']);
    $expected = $calc->calculatePlan($expectedPet, $expectedFood, $expectedSched);

    $resp = $guest->request('POST', '/api.php?action=calculate', $c);
    $actual = $resp['json']['data'] ?? null;
    $expectedJson = json_decode((string)json_encode($expected), true);
    $same = $resp['status'] === 200 && $actual === $expectedJson;
    report($same, "Parity: {$c['label']}", "HTTP {$resp['status']} | factor={$expected['factor']} der={$expected['der']} daily={$expected['dailyGrams']} water={$expected['water']}");
}

echo "\n=== 2. Security Headers & Sensitive File Protection ===\n";
$idx = $guest->request('GET', '/index.php');
$idxHeaders = $guest->headerMap($idx['headers']);
report(
    $idx['status'] === 200
    && ($idxHeaders['x-content-type-options'] ?? '') === 'nosniff'
    && ($idxHeaders['x-frame-options'] ?? '') === 'DENY'
    && str_contains($idxHeaders['content-security-policy'] ?? '', "script-src 'self'"),
    'index.php security headers & strict CSP',
    "HTTP {$idx['status']} | CSP=" . ($idxHeaders['content-security-policy'] ?? 'missing')
);

foreach (['/.env', '/config/db.php', '/classes/Pet.php', '/database/schema.sql', '/STAGE1_AUDIT.md', '/router.php'] as $sensitivePath) {
    $r = $guest->request('GET', $sensitivePath);
    report($r['status'] === 403, "Blocked sensitive file {$sensitivePath}", "HTTP {$r['status']}");
}

echo "\n=== 3. HTTP Method Enforcement ===\n";
foreach (['/api.php?action=logout', '/api.php?action=save_pet', '/api.php?action=delete_pet', '/api.php?action=calculate'] as $postOnly) {
    $r = $guest->request('GET', $postOnly);
    report($r['status'] === 405, "Reject GET on POST-only {$postOnly}", "HTTP {$r['status']}");
}

echo "\n=== 4. CSRF Protection ===\n";
$noCsrf = new TestClient();
foreach (['login', 'register', 'logout', 'save_pet', 'delete_pet'] as $act) {
    $r = $noCsrf->request('POST', "/api.php?action={$act}", ['dummy' => '1']);
    report($r['status'] === 403, "Reject missing CSRF on {$act}", "HTTP {$r['status']}");
}

echo "\n=== 5. Unauthenticated Access Denial ===\n";
$unauth = new TestClient();
$unauth->request('GET', '/api.php?action=check_session');
$r1 = $unauth->request('GET', '/api.php?action=get_pets');
report($r1['status'] === 401, 'get_pets without login -> 401', "HTTP {$r1['status']}");
$r2 = $unauth->request('POST', '/api.php?action=save_pet', ['name' => 'A'], ["X-CSRF-Token: {$unauth->csrf}"]);
report($r2['status'] === 401, 'save_pet without login -> 401', "HTTP {$r2['status']}");
$r3 = $unauth->request('POST', '/api.php?action=delete_pet', ['pet_id' => '1'], ["X-CSRF-Token: {$unauth->csrf}"]);
report($r3['status'] === 401, 'delete_pet without login -> 401', "HTTP {$r3['status']}");

echo "\n=== 6. Input Validation & Edge-Case Protection ===\n";
$badCalcCases = [
    ['weight -5', ['species' => 'dog', 'weight' => -5, 'calories_per_100g' => 360, 'meals_count' => 2]],
    ['weight 0', ['species' => 'dog', 'weight' => 0, 'calories_per_100g' => 360, 'meals_count' => 2]],
    ['weight 500', ['species' => 'dog', 'weight' => 500, 'calories_per_100g' => 360, 'meals_count' => 2]],
    ['weight abc', ['species' => 'dog', 'weight' => 'abc', 'calories_per_100g' => 360, 'meals_count' => 2]],
    ['kcal 0', ['species' => 'dog', 'weight' => 5, 'calories_per_100g' => 0, 'meals_count' => 2]],
    ['kcal -85', ['species' => 'dog', 'weight' => 5, 'calories_per_100g' => -85, 'meals_count' => 2]],
    ['kcal 5000', ['species' => 'dog', 'weight' => 5, 'calories_per_100g' => 5000, 'meals_count' => 2]],
    ['meals 0', ['species' => 'dog', 'weight' => 5, 'calories_per_100g' => 360, 'meals_count' => 0]],
    ['meals 999999 (DoS)', ['species' => 'dog', 'weight' => 5, 'calories_per_100g' => 360, 'meals_count' => 999999]],
    ['time 99:99', ['species' => 'dog', 'weight' => 5, 'calories_per_100g' => 360, 'meals_count' => 2, 'first_meal_time' => '99:99']],
    ['species dragon', ['species' => 'dragon', 'weight' => 5, 'calories_per_100g' => 360, 'meals_count' => 2]],
    ['age_stage XSS', ['species' => 'dog', 'weight' => 5, 'age_stage' => '<script>', 'calories_per_100g' => 360, 'meals_count' => 2]],
];
foreach ($badCalcCases as [$name, $payload]) {
    $r = $guest->request('POST', '/api.php?action=calculate', $payload);
    report($r['status'] === 400, "Reject invalid calculate ({$name})", "HTTP {$r['status']}");
}

$badReg = $unauth->request('POST', '/api.php?action=register', [
    'fullname' => 'Tester',
    'email'    => 'not-an-email',
    'password' => '123',
], ["X-CSRF-Token: {$unauth->csrf}"]);
report($badReg['status'] === 400, 'Reject invalid register email/short password -> 400', "HTTP {$badReg['status']}");

echo "\n=== 7. Auth, Session Rotation, Rate Limit & Cookie Flags ===\n";
$emailA = 'probe_a_' . time() . '@example.com';
$emailB = 'probe_b_' . time() . '@example.com';
$emailRL = 'probe_rl_' . time() . '@example.com';

$clientA = new TestClient();
$clientA->request('GET', '/api.php?action=check_session');
$sidBeforeReg = $clientA->cookies['PHPSESSID'] ?? '';
$regA = $clientA->request('POST', '/api.php?action=register', [
    'fullname' => 'User A',
    'email'    => $emailA,
    'password' => 'StrongPass123!',
], ["X-CSRF-Token: {$clientA->csrf}"]);
$sidAfterReg = $clientA->cookies['PHPSESSID'] ?? '';
$cookieFlagsOk = false;
foreach ($regA['setCookies'] as $sc) {
    if (str_contains($sc, 'PHPSESSID=') && stripos($sc, 'HttpOnly') !== false && stripos($sc, 'SameSite=Lax') !== false) {
        $cookieFlagsOk = true;
    }
}
report($regA['status'] === 201 && $sidBeforeReg !== $sidAfterReg, 'Register User A -> 201 & session ID regenerated', "HTTP {$regA['status']}");
report($cookieFlagsOk, 'Session cookie includes HttpOnly & SameSite=Lax');

$dupA = $clientA->request('POST', '/api.php?action=register', [
    'fullname' => 'User A Dup',
    'email'    => $emailA,
    'password' => 'StrongPass123!',
], ["X-CSRF-Token: {$clientA->csrf}"]);
report($dupA['status'] === 409, 'Duplicate email register -> 409', "HTTP {$dupA['status']}");

$rlClient = new TestClient();
$rlClient->request('GET', '/api.php?action=check_session');
$sqliLogin = $rlClient->request('POST', '/api.php?action=login', [
    'email'    => "' OR '1'='1",
    'password' => 'anything',
], ["X-CSRF-Token: {$rlClient->csrf}"]);
report(in_array($sqliLogin['status'], [400, 401], true), "SQLi login payload rejected cleanly", "HTTP {$sqliLogin['status']}");

$wrongStatuses = [];
for ($i = 0; $i < 6; $i++) {
    $wr = $rlClient->request('POST', '/api.php?action=login', [
        'email'    => $emailRL,
        'password' => 'WrongPass999!',
    ], ["X-CSRF-Token: {$rlClient->csrf}"]);
    $wrongStatuses[] = $wr['status'];
}
report(
    $wrongStatuses[0] === 401 && $wrongStatuses[4] === 401 && $wrongStatuses[5] === 429,
    'Login rate limiting (5x 401 then 429)',
    'statuses=' . implode(',', $wrongStatuses)
);

echo "\n=== 8. CRUD, XSS/SQLi Storage & Cross-User IDOR Protection ===\n";
$saveA = $clientA->request('POST', '/api.php?action=save_pet', [
    'name'              => "<script>alert(1)</script>' OR 1=1 --",
    'species'           => 'dog',
    'weight'            => '12.5',
    'age_stage'         => 'adult',
    'activity_level'    => 'normal',
    'is_neutered'       => '1',
    'breed_size'        => 'medium',
    'food_type'         => 'dry',
    'calories_per_100g' => '360',
    'meals_per_day'     => '2',
    'first_meal_time'   => '08:00',
], ["X-CSRF-Token: {$clientA->csrf}"]);
$petIdA = (int)($saveA['json']['pet_id'] ?? 0);
report($saveA['status'] === 201 && $petIdA > 0, 'User A saves XSS+SQLi pet name safely -> 201', "HTTP {$saveA['status']} pet_id={$petIdA}");

$clientB = new TestClient();
$clientB->request('GET', '/api.php?action=check_session');
$regB = $clientB->request('POST', '/api.php?action=register', [
    'fullname' => 'User B',
    'email'    => $emailB,
    'password' => 'StrongPass123!',
], ["X-CSRF-Token: {$clientB->csrf}"]);
report($regB['status'] === 201, 'Register User B -> 201', "HTTP {$regB['status']}");

$idorUpdate = $clientB->request('POST', '/api.php?action=save_pet', [
    'pet_id'            => (string)$petIdA,
    'name'              => 'HACKED',
    'species'           => 'cat',
    'weight'            => '1.0',
    'age_stage'         => 'adult',
    'activity_level'    => 'normal',
    'is_neutered'       => '0',
    'breed_size'        => 'small',
    'food_type'         => 'wet',
    'calories_per_100g' => '85',
    'meals_per_day'     => '2',
    'first_meal_time'   => '08:00',
], ["X-CSRF-Token: {$clientB->csrf}"]);
report($idorUpdate['status'] === 403, 'IDOR: User B UPDATE User A pet -> 403', "HTTP {$idorUpdate['status']}");

$idorDelete = $clientB->request('POST', '/api.php?action=delete_pet', [
    'pet_id' => (string)$petIdA,
], ["X-CSRF-Token: {$clientB->csrf}"]);
report($idorDelete['status'] === 403, 'IDOR: User B DELETE User A pet -> 403', "HTTP {$idorDelete['status']}");

$petsB = $clientB->request('GET', '/api.php?action=get_pets');
report($petsB['status'] === 200 && ($petsB['json']['pets'] ?? []) === [], 'IDOR: User B get_pets does not leak User A pet', 'count=' . count($petsB['json']['pets'] ?? []));

$petsA = $clientA->request('GET', '/api.php?action=get_pets');
$petARow = $petsA['json']['pets'][0] ?? [];
report(
    $petsA['status'] === 200 && ($petARow['name'] ?? '') === "<script>alert(1)</script>' OR 1=1 --",
    'User A pet remains intact after IDOR attempts',
    'name=' . ($petARow['name'] ?? 'missing')
);

$logoutA = $clientA->request('POST', '/api.php?action=logout', [], ["X-CSRF-Token: {$clientA->csrf}"]);
$afterLogout = $clientA->request('GET', '/api.php?action=check_session');
report($logoutA['status'] === 200 && ($afterLogout['json']['logged_in'] ?? true) === false, 'POST logout clears session cleanly', "HTTP {$logoutA['status']}");

// Clean up probe test users
$pdo = getDatabaseConnection();
$cleanup = $pdo->prepare('DELETE FROM users WHERE email IN (?, ?)');
$cleanup->execute([$emailA, $emailB]);
$rlPath = dirname(__DIR__) . '/storage/rate_limits.json';
if (is_file($rlPath)) {
    @unlink($rlPath);
}

echo "\n=== SUMMARY ===\n";
echo "Passed: {$passed}, Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
