<?php

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Auth;
use App\Core\Response;
use App\Core\Request;

class CsrfMiddleware
{
    public function handle(Request $request): void
    {
        if (in_array($request->getMethod(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $token = $request->input('_csrf')
                ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);

            if (!Auth::validateCsrf(is_string($token) ? $token : null)) {
                if ($request->isJson()) {
                    Response::json(['error' => 'Invalid CSRF token'], 419);
                }

                $safeBack = '/';
                $referer = $_SERVER['HTTP_REFERER'] ?? '';
                if ($referer !== '' && Response::isSafeRedirectPath($referer)) {
                    $parsed = parse_url($referer);
                    $path = $parsed['path'] ?? '/';
                    $query = isset($parsed['query']) ? '?' . $parsed['query'] : '';
                    $safeBack = str_starts_with($path, '/') ? $path . $query : '/';
                }

                Response::setFlash('error', 'เซสชันหมดอายุหรือ CSRF Token ไม่ถูกต้อง กรุณาลองใหม่อีกครั้ง');
                Response::redirect($safeBack);
            }
        }
    }
}
