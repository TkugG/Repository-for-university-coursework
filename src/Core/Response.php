<?php

declare(strict_types=1);

namespace App\Core;

class Response
{
    public static function sendSecurityHeaders(): void
    {
        if (headers_sent()) {
            return;
        }
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    }

    /**
     * Validate redirect target to prevent open redirect attacks.
     * Allows only safe local relative paths starting with single '/'.
     */
    public static function isSafeRedirectPath(string $url): bool
    {
        if ($url === '' || str_contains($url, "\r") || str_contains($url, "\n") || str_contains($url, '\\')) {
            return false;
        }
        if (str_starts_with($url, '//')) {
            return false;
        }
        if (str_starts_with($url, '/')) {
            return true;
        }

        $parsed = parse_url($url);
        if (!$parsed || empty($parsed['host']) || empty($parsed['scheme'])) {
            return false;
        }

        $appUrl = (string) Config::get('APP_URL', 'http://127.0.0.1:8088');
        $appParsed = parse_url($appUrl);
        $allowedHosts = array_filter([
            $appParsed['host'] ?? null,
            explode(':', $_SERVER['HTTP_HOST'] ?? '')[0] ?: null,
        ]);

        return in_array(strtolower($parsed['scheme']), ['http', 'https'], true)
            && in_array(strtolower($parsed['host']), array_map('strtolower', $allowedHosts), true);
    }

    public static function json(mixed $data, int $statusCode = 200): void
    {
        self::sendSecurityHeaders();
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    public static function redirect(string $url): void
    {
        self::sendSecurityHeaders();
        if (!self::isSafeRedirectPath($url)) {
            $url = url('/');
        } elseif (!str_starts_with($url, 'http://') && !str_starts_with($url, 'https://')) {
            $url = url($url);
        }
        header("Location: {$url}");
        exit;
    }

    public static function setFlash(string $type, string $message): void
    {
        Auth::init();
        $_SESSION['flash'] = [
            'type' => $type,
            'message' => $message,
        ];
    }

    public static function getFlash(): ?array
    {
        Auth::init();
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }

    public static function view(string $viewName, array $data = [], ?string $layout = 'layouts/main'): void
    {
        self::sendSecurityHeaders();
        extract($data, EXTR_SKIP);

        $viewFile = dirname(__DIR__, 2) . '/views/' . ltrim($viewName, '/') . '.php';

        if (!file_exists($viewFile)) {
            error_log("View file not found: {$viewName}");
            http_response_code(500);
            echo '<!DOCTYPE html><html lang="th"><head><meta charset="UTF-8"><title>Server Error</title></head><body><h1>เกิดข้อผิดพลาดภายในระบบ</h1></body></html>';
            exit;
        }

        if ($layout) {
            $layoutFile = dirname(__DIR__, 2) . '/views/' . ltrim($layout, '/') . '.php';
            if (file_exists($layoutFile)) {
                ob_start();
                require $viewFile;
                $content = ob_get_clean();

                require $layoutFile;
                exit;
            }
        }

        require $viewFile;
        exit;
    }
}
