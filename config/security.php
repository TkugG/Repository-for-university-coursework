<?php
declare(strict_types=1);

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}

function sendSecurityHeaders(bool $isJson = false): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

    if ($isJson) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
    } else {
        header('Content-Type: text/html; charset=utf-8');
        header(
            "Content-Security-Policy: default-src 'self'; " .
            "script-src 'self'; " .
            "style-src 'self' https://fonts.googleapis.com; " .
            "font-src 'self' https://fonts.gstatic.com; " .
            "img-src 'self' data:; " .
            "connect-src 'self'; " .
            "form-action 'self'; " .
            "base-uri 'self'; " .
            "frame-ancestors 'none'"
        );
    }
}

function isHttpsRequest(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    return isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443;
}

function initSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => isHttpsRequest(),
    ]);

    session_start();

    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

function getCsrfToken(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        initSecureSession();
    }
    return (string)($_SESSION['csrf_token'] ?? '');
}

function regenerateCsrfToken(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        initSecureSession();
    }
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool
{
    if ($token === null || $token === '') {
        return false;
    }
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($sessionToken) || $sessionToken === '') {
        return false;
    }
    return hash_equals($sessionToken, $token);
}

function destroySessionCompletely(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires'  => time() - 42000,
                'path'     => $params['path'],
                'domain'   => $params['domain'],
                'secure'   => (bool)$params['secure'],
                'httponly' => (bool)$params['httponly'],
                'samesite' => $params['samesite'] ?: 'Lax',
            ]
        );
    }

    session_destroy();
}

function getRateLimitFilePath(): string
{
    $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage';
    if (!is_dir($dir)) {
        mkdir($dir, 0700, true);
    }
    return $dir . DIRECTORY_SEPARATOR . 'rate_limits.json';
}

function withRateLimitStore(callable $callback): mixed
{
    $path = getRateLimitFilePath();
    $fp = fopen($path, 'c+');
    if ($fp === false) {
        return $callback([]);
    }

    flock($fp, LOCK_EX);
    $raw = stream_get_contents($fp);
    $data = [];
    if (is_string($raw) && $raw !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $data = $decoded;
        }
    }

    $result = $callback($data);
    if (is_array($result) && array_key_exists('__store', $result)) {
        $store = $result['__store'];
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, (string)json_encode($store));
        fflush($fp);
        $returnValue = $result['__value'] ?? null;
    } else {
        $returnValue = $result;
    }

    flock($fp, LOCK_UN);
    fclose($fp);

    return $returnValue;
}

function checkLoginRateLimit(string $identifier, int $maxAttempts = 5, int $windowSeconds = 300): ?int
{
    $key = hash('sha256', $identifier);
    $now = time();

    $retryAfter = withRateLimitStore(function (array $store) use ($key, $maxAttempts, $windowSeconds, $now) {
        $attempts = array_values(array_filter(
            $store[$key] ?? [],
            static fn($ts): bool => is_int($ts) && ($now - $ts) < $windowSeconds
        ));

        $store[$key] = $attempts;
        if (count($attempts) >= $maxAttempts) {
            $oldest = min($attempts);
            $wait = max(1, $windowSeconds - ($now - $oldest));
            return ['__store' => $store, '__value' => $wait];
        }

        return ['__store' => $store, '__value' => null];
    });

    return is_int($retryAfter) ? $retryAfter : null;
}

function recordLoginFailure(string $identifier, int $windowSeconds = 300): void
{
    $key = hash('sha256', $identifier);
    $now = time();

    withRateLimitStore(function (array $store) use ($key, $windowSeconds, $now) {
        $attempts = array_values(array_filter(
            $store[$key] ?? [],
            static fn($ts): bool => is_int($ts) && ($now - $ts) < $windowSeconds
        ));
        $attempts[] = $now;
        $store[$key] = $attempts;
        return ['__store' => $store, '__value' => null];
    });
}

function clearLoginFailures(string $identifier): void
{
    $key = hash('sha256', $identifier);

    withRateLimitStore(function (array $store) use ($key) {
        unset($store[$key]);
        return ['__store' => $store, '__value' => null];
    });
}
