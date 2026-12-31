<?php
declare(strict_types=1);

// Router for PHP built-in development server (php -S 127.0.0.1:8088 -t . router.php)
$rawPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = is_string($rawPath) ? urldecode($rawPath) : '/';
$normalized = str_replace('\\', '/', $path);

// Reject path traversal or blocked internal directories/files
if (
    str_contains($normalized, '..') ||
    preg_match('#(^|/)\.#', $normalized) === 1 ||
    preg_match('#^/(config|classes|database|storage|tests|includes)(/|$)#i', $normalized) === 1 ||
    preg_match('#\.(sql|md|env|example|log)$#i', $normalized) === 1 ||
    $normalized === '/router.php'
) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Forbidden';
    return true;
}

if ($normalized === '/' || $normalized === '') {
    require __DIR__ . '/index.php';
    return true;
}

$fullPath = __DIR__ . $normalized;
if (is_file($fullPath)) {
    return false; // Let PHP built-in server serve existing PHP/static files
}

http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo 'Not Found';
return true;
