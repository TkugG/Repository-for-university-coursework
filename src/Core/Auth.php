<?php

declare(strict_types=1);

namespace App\Core;

use App\Repositories\UserRepository;

class Auth
{
    private const RATE_LIMIT_MAX_ATTEMPTS = 5;
    private const RATE_LIMIT_WINDOW_SECONDS = 300;

    public static function init(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                'secure' => $isHttps,
            ]);
            session_start();
        }
    }

    public static function attempt(string $email, string $password): bool
    {
        self::init();
        $userRepo = new UserRepository();
        $user = $userRepo->findByEmail(strtolower(trim($email)));

        if ($user && password_verify($password, $user['password_hash'])) {
            self::loginAs($user);
            return true;
        }

        return false;
    }

    public static function loginAs(array $user): void
    {
        self::init();
        // Prevent session fixation and rotate CSRF token on privilege change
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    public static function logout(): void
    {
        self::init();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'] ?? '/',
                $params['domain'] ?? '',
                (bool) ($params['secure'] ?? false),
                (bool) ($params['httponly'] ?? true)
            );
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        session_start();
        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    public static function check(): bool
    {
        self::init();
        return isset($_SESSION['user_id']);
    }

    public static function user(): ?array
    {
        self::init();
        if (!self::check()) {
            return null;
        }

        return [
            'id' => (int) $_SESSION['user_id'],
            'name' => $_SESSION['user_name'] ?? '',
            'email' => $_SESSION['user_email'] ?? '',
            'role' => $_SESSION['user_role'] ?? 'user',
        ];
    }

    public static function id(): ?int
    {
        self::init();
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }

    public static function role(): ?string
    {
        self::init();
        return $_SESSION['user_role'] ?? null;
    }

    public static function hasRole(string|array $roles): bool
    {
        self::init();
        $currentRole = self::role();
        if (!$currentRole) {
            return false;
        }

        if (is_array($roles)) {
            return in_array($currentRole, $roles, true);
        }

        return $currentRole === $roles;
    }

    public static function csrfToken(): string
    {
        self::init();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function validateCsrf(?string $token): bool
    {
        self::init();
        if (!$token || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    private static function rateLimitKey(string $email): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'cli';
        return hash('sha256', $ip . '|' . strtolower(trim($email)));
    }

    private static function rateLimitFile(): string
    {
        $dir = dirname(__DIR__, 2) . '/storage/logs';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        return $dir . '/rate_limit.json';
    }

    private static function loadRateLimits(): array
    {
        $file = self::rateLimitFile();
        if (!file_exists($file)) {
            return [];
        }
        $raw = file_get_contents($file);
        $data = $raw ? json_decode($raw, true) : [];
        return is_array($data) ? $data : [];
    }

    private static function saveRateLimits(array $data): void
    {
        $file = self::rateLimitFile();
        file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
    }

    public static function isLoginRateLimited(string $email): bool
    {
        $key = self::rateLimitKey($email);
        $data = self::loadRateLimits();
        $now = time();
        $attempts = array_filter(
            $data[$key] ?? [],
            fn($ts) => is_int($ts) && ($now - $ts) < self::RATE_LIMIT_WINDOW_SECONDS
        );
        return count($attempts) >= self::RATE_LIMIT_MAX_ATTEMPTS;
    }

    public static function recordFailedLogin(string $email): void
    {
        $key = self::rateLimitKey($email);
        $data = self::loadRateLimits();
        $now = time();
        $attempts = array_values(array_filter(
            $data[$key] ?? [],
            fn($ts) => is_int($ts) && ($now - $ts) < self::RATE_LIMIT_WINDOW_SECONDS
        ));
        $attempts[] = $now;
        $data[$key] = $attempts;
        self::saveRateLimits($data);
    }

    public static function clearFailedLogins(string $email): void
    {
        $key = self::rateLimitKey($email);
        $data = self::loadRateLimits();
        if (isset($data[$key])) {
            unset($data[$key]);
            self::saveRateLimits($data);
        }
    }
}
