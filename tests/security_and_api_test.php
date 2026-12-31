<?php

declare(strict_types=1);

/**
 * Localhost-Only Security & API Regression Verification Suite
 * Target: http://127.0.0.1:8088 (NEVER run against external hosts)
 */

$baseUrl = 'http://127.0.0.1:8088';
$passed = 0;
$failed = 0;
$results = [];

function check(string $name, bool $ok, string $detail = ''): void
{
    global $passed, $failed, $results;
    if ($ok) {
        $passed++;
        $status = 'PASS';
    } else {
        $failed++;
        $status = 'FAIL';
    }
    $results[] = ['name' => $name, 'status' => $status, 'detail' => $detail];
    echo "[{$status}] {$name}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
}

function httpReq(string $method, string $url, array $opts = []): array
{
    $ch = curl_init($url);
    $headers = $opts['headers'] ?? [];
    $rawHeaders = [];

    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => $opts['follow'] ?? false,
        CURLOPT_HEADERFUNCTION => function ($ch, $header) use (&$rawHeaders) {
            $len = strlen($header);
            $parts = explode(':', $header, 2);
            if (count($parts) === 2) {
                $rawHeaders[strtolower(trim($parts[0]))][] = trim($parts[1]);
            }
            return $len;
        },
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 10,
    ]);

    if (!empty($opts['cookie_jar'])) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $opts['cookie_jar']);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $opts['cookie_jar']);
    }

    if (isset($opts['body'])) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $opts['body']);
    }

    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    return [
        'code' => $code,
        'headers' => $rawHeaders,
        'body' => is_string($body) ? $body : '',
        'error' => $err,
    ];
}

function getHeader(array $res, string $name): string
{
    $vals = $res['headers'][strtolower($name)] ?? [];
    return $vals[0] ?? '';
}

function extractCsrf(string $html): ?string
{
    if (preg_match('/name="_csrf"\s+value="([^"]+)"/', $html, $m)) {
        return $m[1];
    }
    if (preg_match('/meta name="csrf-token" content="([^"]+)"/', $html, $m)) {
        return $m[1];
    }
    return null;
}

function extractSessionId(array $res): ?string
{
    foreach ($res['headers']['set-cookie'] ?? [] as $cookie) {
        if (preg_match('/PHPSESSID=([^;]+)/', $cookie, $m)) {
            return $m[1];
        }
    }
    return null;
}

function loginAs(string $baseUrl, string $jar, string $email, string $password): array
{
    $loginPage = httpReq('GET', $baseUrl . '/login', ['cookie_jar' => $jar]);
    $preSid = extractSessionId($loginPage);
    $csrf = extractCsrf($loginPage['body']) ?? '';
    $res = httpReq('POST', $baseUrl . '/login', [
        'cookie_jar' => $jar,
        'body' => http_build_query([
            '_csrf' => $csrf,
            'email' => $email,
            'password' => $password,
        ]),
    ]);
    $postSid = extractSessionId($res);
    return [
        'res' => $res,
        'pre_sid' => $preSid,
        'post_sid' => $postSid,
        'set_cookies' => $res['headers']['set-cookie'] ?? [],
        'login_cookies' => $loginPage['headers']['set-cookie'] ?? [],
    ];
}

function dbQueryValue(string $sql, array $params = []): mixed
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=helpdesk_sandbox;charset=utf8mb4', 'root', '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}

$tmpDir = sys_get_temp_dir() . '/helpdesk_sec_' . uniqid();
mkdir($tmpDir, 0700, true);
$jars = [
    'guest' => $tmpDir . '/guest.cookie',
    'user4' => $tmpDir . '/user4.cookie',
    'tech3' => $tmpDir . '/tech3.cookie',
    'admin' => $tmpDir . '/admin.cookie',
    'rl' => $tmpDir . '/rl.cookie',
];

echo "=== HELPDESK LOCALHOST SECURITY & API REGRESSION SUITE ===\n";
echo "Target: {$baseUrl}\n\n";

// 1. Security Headers
$r = httpReq('GET', $baseUrl . '/login', ['cookie_jar' => $jars['guest']]);
check('1a. Security Header X-Frame-Options: DENY', strtoupper(getHeader($r, 'x-frame-options')) === 'DENY', getHeader($r, 'x-frame-options'));
check('1b. Security Header X-Content-Type-Options: nosniff', strtolower(getHeader($r, 'x-content-type-options')) === 'nosniff', getHeader($r, 'x-content-type-options'));
check('1c. Security Header Referrer-Policy present', getHeader($r, 'referrer-policy') !== '', getHeader($r, 'referrer-policy'));

// 2. Session Cookie Flags & Session Fixation Rotation
$setCookieLine = implode(' | ', $r['headers']['set-cookie'] ?? []);
check('2a. Session cookie has HttpOnly', stripos($setCookieLine, 'HttpOnly') !== false, $setCookieLine);
check('2b. Session cookie has SameSite=Lax', stripos($setCookieLine, 'SameSite=Lax') !== false, $setCookieLine);

$u4Login = loginAs($baseUrl, $jars['user4'], 'user@helpdesk.local', 'password');
check('2c. User4 login redirects to /dashboard', $u4Login['res']['code'] === 302 && str_contains(getHeader($u4Login['res'], 'location'), '/dashboard'), 'HTTP ' . $u4Login['res']['code'] . ' -> ' . getHeader($u4Login['res'], 'location'));
check('2d. Session ID rotates on login (anti-fixation)', !empty($u4Login['pre_sid']) && !empty($u4Login['post_sid']) && $u4Login['pre_sid'] !== $u4Login['post_sid'], "pre={$u4Login['pre_sid']} post={$u4Login['post_sid']}");

// 3. Unauthenticated API & Uploads Blocked
$r = httpReq('GET', $baseUrl . '/api/tickets', ['headers' => ['Accept: application/json']]);
check('3a. Unauth GET /api/tickets -> 401', $r['code'] === 401, 'HTTP ' . $r['code']);
$r = httpReq('GET', $baseUrl . '/api/tickets/1', ['headers' => ['Accept: application/json']]);
check('3b. Unauth GET /api/tickets/1 -> 401', $r['code'] === 401, 'HTTP ' . $r['code']);
$r = httpReq('GET', $baseUrl . '/api/stats', ['headers' => ['Accept: application/json']]);
check('3c. Unauth GET /api/stats -> 401', $r['code'] === 401, 'HTTP ' . $r['code']);
$r = httpReq('GET', $baseUrl . '/uploads/proof_sample_pc.jpg');
check('3d. Unauth GET /uploads/* blocked (302/401)', in_array($r['code'], [302, 401], true), 'HTTP ' . $r['code']);

// 4. Reflected XSS on 404
$r = httpReq('GET', $baseUrl . '/%3Cscript%3Ealert(1)%3C/script%3E');
check('4a. Reflected XSS 404 returns HTTP 404', $r['code'] === 404, 'HTTP ' . $r['code']);
$reflectedSafe = !str_contains($r['body'], '<script>alert(1)</script>')
    && (str_contains($r['body'], '&lt;script&gt;') || str_contains($r['body'], '%3Cscript%3E'));
check('4b. Reflected XSS 404 escapes/encodes script tag', $reflectedSafe, 'no raw <script> tag in body');

// 5. Invalid Login + Rate Limiting (using disposable email)
$rlEmail = 'ratelimit@helpdesk.local';
$blockedOn6th = false;
for ($i = 1; $i <= 6; $i++) {
    $attempt = loginAs($baseUrl, $jars['rl'], $rlEmail, 'wrongpass');
    $loginView = httpReq('GET', $baseUrl . '/login', ['cookie_jar' => $jars['rl']]);
    if ($i === 1) {
        check('5a. Invalid login rejected with error message', $attempt['res']['code'] === 302 && str_contains($loginView['body'], 'ไม่ถูกต้อง'), 'HTTP ' . $attempt['res']['code']);
    }
    if ($i === 6 && str_contains($loginView['body'], 'เกินกำหนด')) {
        $blockedOn6th = true;
    }
}
check('5b. Login rate limit locks after 5 failures', $blockedOn6th, $blockedOn6th ? 'locked on 6th attempt' : 'not locked');

// 6. Cross-User IDOR Blocked (User 4 vs Ticket #2 owned by User 5)
$r = httpReq('GET', $baseUrl . '/api/tickets/2', ['cookie_jar' => $jars['user4'], 'headers' => ['Accept: application/json']]);
check('6a. IDOR User4 GET /api/tickets/2 -> 403', $r['code'] === 403, 'HTTP ' . $r['code']);

$r = httpReq('GET', $baseUrl . '/tickets/2', ['cookie_jar' => $jars['user4']]);
check('6b. IDOR User4 GET /tickets/2 redirected away', $r['code'] === 302 && str_contains(getHeader($r, 'location'), '/dashboard'), 'HTTP ' . $r['code'] . ' -> ' . getHeader($r, 'location'));

$u4Dash = httpReq('GET', $baseUrl . '/dashboard', ['cookie_jar' => $jars['user4']]);
$u4Csrf = extractCsrf($u4Dash['body']) ?? '';
$commentsBefore = (int) dbQueryValue('SELECT COUNT(*) FROM comments WHERE ticket_id = 2');
$r = httpReq('POST', $baseUrl . '/tickets/2/comments', [
    'cookie_jar' => $jars['user4'],
    'body' => http_build_query(['_csrf' => $u4Csrf, 'body' => 'IDOR attack comment']),
]);
$commentsAfter = (int) dbQueryValue('SELECT COUNT(*) FROM comments WHERE ticket_id = 2');
check('6c. IDOR User4 POST /tickets/2/comments blocked', $commentsBefore === $commentsAfter, "comments before={$commentsBefore} after={$commentsAfter}");

// 7. Cross-Tech IDOR & Unassigned Ticket Takeover Blocked (Tech 3 vs Tech 2's Ticket #2 & Unassigned Ticket #1)
loginAs($baseUrl, $jars['tech3'], 'tech2@helpdesk.local', 'password');
$t3Dash = httpReq('GET', $baseUrl . '/technician/dashboard', ['cookie_jar' => $jars['tech3']]);
$t3Csrf = extractCsrf($t3Dash['body']) ?? '';

$r = httpReq('GET', $baseUrl . '/technician/jobs/2', ['cookie_jar' => $jars['tech3']]);
check('7a. IDOR Tech3 GET /technician/jobs/2 redirected', $r['code'] === 302 && str_contains(getHeader($r, 'location'), '/technician/dashboard'), 'HTTP ' . $r['code']);

httpReq('POST', $baseUrl . '/technician/jobs/2/close', [
    'cookie_jar' => $jars['tech3'],
    'body' => http_build_query(['_csrf' => $t3Csrf, 'root_cause' => 'hack', 'solution_note' => 'hack', 'actual_hours' => '1']),
]);
$t2Status = (string) dbQueryValue('SELECT status FROM tickets WHERE id = 2');
check('7b. IDOR Tech3 POST /technician/jobs/2/close blocked', $t2Status === 'assigned', "ticket #2 status={$t2Status}");

httpReq('POST', $baseUrl . '/technician/jobs/1/start', [
    'cookie_jar' => $jars['tech3'],
    'body' => http_build_query(['_csrf' => $t3Csrf]),
]);
$t1Status = (string) dbQueryValue('SELECT status FROM tickets WHERE id = 1');
check('7c. Unassigned takeover Tech3 POST /technician/jobs/1/start blocked', $t1Status === 'pending_approval', "ticket #1 status={$t1Status}");

// 8. CSRF Protection & GET /logout removed
$r = httpReq('PATCH', $baseUrl . '/api/tickets/1/status', [
    'cookie_jar' => $jars['user4'],
    'headers' => ['Content-Type: application/json', 'Accept: application/json'],
    'body' => json_encode(['status' => 'cancelled']),
]);
check('8a. Missing CSRF PATCH /api/tickets/1/status -> 419', $r['code'] === 419, 'HTTP ' . $r['code']);

$r = httpReq('POST', $baseUrl . '/tickets', [
    'cookie_jar' => $jars['user4'],
    'body' => http_build_query(['title' => 'NoCSRF', 'category_id' => 1, 'location' => 'A1', 'description' => 'Testing missing CSRF']),
]);
check('8b. Missing CSRF POST /tickets redirected', $r['code'] === 302, 'HTTP ' . $r['code']);

$r = httpReq('GET', $baseUrl . '/logout', ['cookie_jar' => $jars['user4']]);
check('8c. GET /logout disabled (404)', $r['code'] === 404, 'HTTP ' . $r['code']);

// 9. Open Redirect Blocked
$r = httpReq('POST', $baseUrl . '/tickets', [
    'cookie_jar' => $jars['user4'],
    'headers' => ['Referer: https://evil.example/phish'],
    'body' => http_build_query(['_csrf' => 'invalid_token', 'title' => 'test']),
]);
$loc = getHeader($r, 'location');
check('9. Open redirect via Referer blocked', !str_contains($loc, 'evil.example') && str_starts_with($loc, '/'), "Location={$loc}");

// 10. Input Validation
loginAs($baseUrl, $jars['admin'], 'admin@helpdesk.local', 'password');
$adminDash = httpReq('GET', $baseUrl . '/admin/inventory', ['cookie_jar' => $jars['admin']]);
$adminCsrf = extractCsrf($adminDash['body']) ?? '';

$partsBefore = (int) dbQueryValue('SELECT COUNT(*) FROM spare_parts');
httpReq('POST', $baseUrl . '/admin/inventory', [
    'cookie_jar' => $jars['admin'],
    'body' => http_build_query(['_csrf' => $adminCsrf, 'part_code' => 'NEG-TEST', 'name' => 'Bad Part', 'stock_quantity' => -5, 'unit_price' => -99]),
]);
$partsAfter = (int) dbQueryValue('SELECT COUNT(*) FROM spare_parts');
check('10a. Negative stock/price rejected', $partsBefore === $partsAfter, "parts before={$partsBefore} after={$partsAfter}");

$r = httpReq('GET', $baseUrl . '/api/tickets/-1', ['cookie_jar' => $jars['admin'], 'headers' => ['Accept: application/json']]);
check('10b. Invalid ticket ID /api/tickets/-1 -> 400', $r['code'] === 400, 'HTTP ' . $r['code']);

$regPage = httpReq('GET', $baseUrl . '/register', ['cookie_jar' => $jars['guest']]);
$regCsrf = extractCsrf($regPage['body']) ?? '';
$usersBefore = (int) dbQueryValue('SELECT COUNT(*) FROM users');
httpReq('POST', $baseUrl . '/register', [
    'cookie_jar' => $jars['guest'],
    'body' => http_build_query(['_csrf' => $regCsrf, 'name' => 'Bad', 'email' => 'not-an-email', 'password' => '123', 'password_confirmation' => '123']),
]);
$usersAfter = (int) dbQueryValue('SELECT COUNT(*) FROM users');
check('10c. Weak register input rejected (invalid email/short password)', $usersBefore === $usersAfter, "users before={$usersBefore} after={$usersAfter}");

// 11. Stored XSS Escaped Across User & Admin Views
$xssPayload = '<script>alert("xss")</script>\'");';
$r = httpReq('POST', $baseUrl . '/tickets', [
    'cookie_jar' => $jars['user4'],
    'body' => http_build_query([
        '_csrf' => $u4Csrf,
        'category_id' => 1,
        'priority' => 'normal',
        'location' => 'Lab 101',
        'title' => $xssPayload,
        'description' => 'XSS probe ticket body <img src=x onerror=alert(1)>',
    ]),
]);
$xssLoc = getHeader($r, 'location');
preg_match('/\/tickets\/(\d+)/', $xssLoc, $mId);
$xssTicketId = isset($mId[1]) ? (int) $mId[1] : 0;

$u4DashAfter = httpReq('GET', $baseUrl . '/dashboard', ['cookie_jar' => $jars['user4']]);
$adminTickets = httpReq('GET', $baseUrl . '/admin/tickets', ['cookie_jar' => $jars['admin']]);
$xssEscapedUser = !str_contains($u4DashAfter['body'], '<script>alert("xss")</script>') && str_contains($u4DashAfter['body'], '&lt;script&gt;');
$xssEscapedAdmin = !str_contains($adminTickets['body'], '<script>alert("xss")</script>') && !preg_match('/onclick="/i', $adminTickets['body']);
check('11a. Stored XSS escaped on User Dashboard', $xssTicketId > 0 && $xssEscapedUser, "ticket #{$xssTicketId}");
check('11b. Stored XSS escaped & zero inline onclick on Admin Tickets', $xssEscapedAdmin, 'checked HTML body');

// 12. Role Escalation Blocked
$r = httpReq('GET', $baseUrl . '/admin/dashboard', ['cookie_jar' => $jars['user4']]);
check('12a. User4 blocked from /admin/dashboard', $r['code'] === 302 && str_contains(getHeader($r, 'location'), '/dashboard'), 'HTTP ' . $r['code'] . ' -> ' . getHeader($r, 'location'));
$r = httpReq('GET', $baseUrl . '/admin/users', ['cookie_jar' => $jars['user4']]);
check('12b. User4 blocked from /admin/users', $r['code'] === 302 && str_contains(getHeader($r, 'location'), '/dashboard'), 'HTTP ' . $r['code']);
$r = httpReq('GET', $baseUrl . '/technician/dashboard', ['cookie_jar' => $jars['user4']]);
check('12c. User4 blocked from /technician/dashboard', $r['code'] === 302 && str_contains(getHeader($r, 'location'), '/dashboard'), 'HTTP ' . $r['code']);

// Cleanup temp cookie jars
array_map('unlink', glob($tmpDir . '/*') ?: []);
rmdir($tmpDir);

echo "\n=== SUMMARY: {$passed} PASSED / {$failed} FAILED ===\n";
exit($failed > 0 ? 1 : 0);
