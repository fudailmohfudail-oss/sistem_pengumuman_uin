<?php

/**
 * Custom router untuk `php artisan serve` (otomatis digunakan oleh ServeCommand Laravel).
 * Memastikan file statis di public/ (CSS, JS, WOFF2, robots.txt, dll.) juga mengirim
 * security headers (X-Content-Type-Options, HSTS, X-Frame-Options, dll.) tanpa bypass.
 */

$publicPath = getcwd();
$realPublic = $publicPath !== false ? realpath($publicPath) : false;

$uri = rawurldecode(
    (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/')
);

$isHttps = (! empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
    || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
    || str_contains(strtolower((string) ($_SERVER['HTTP_CF_VISITOR'] ?? '')), '"https"');

if ($realPublic !== false && $uri !== '/' && ! str_contains($uri, "\0")) {
    // Blokir akses langsung ke dotfile (/.htaccess, /.env, /.git) dan file sensitif pada built-in server
    if (preg_match('#/\.|\.(env|sql|sqlite|log|ini|bak|swp|md|lock)$#i', $uri)) {
        http_response_code(404);
        if (function_exists('header_remove')) {
            @header_remove('X-Powered-By');
        }
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Cross-Origin-Resource-Policy: same-origin');
        header("Content-Security-Policy: default-src 'none'; frame-ancestors 'self'");
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Content-Type: text/plain; charset=utf-8');
        if ($isHttps) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
        echo 'Not Found';
        return true;
    }

    $candidate = realpath($realPublic . $uri);
    $baseName  = $candidate !== false ? basename($candidate) : '';
    $ext       = strtolower(pathinfo($baseName, PATHINFO_EXTENSION));

    if (
        $candidate !== false
        && is_file($candidate)
        && str_starts_with($candidate, $realPublic . DIRECTORY_SEPARATOR)
        && $baseName !== ''
        && ! str_starts_with($baseName, '.')
        && $ext !== 'php'
    ) {
        $mimeMap = [
            'css'   => 'text/css; charset=utf-8',
            'js'    => 'application/javascript; charset=utf-8',
            'mjs'   => 'application/javascript; charset=utf-8',
            'json'  => 'application/json; charset=utf-8',
            'woff2' => 'font/woff2',
            'woff'  => 'font/woff',
            'ttf'   => 'font/ttf',
            'svg'   => 'image/svg+xml',
            'png'   => 'image/png',
            'jpg'   => 'image/jpeg',
            'jpeg'  => 'image/jpeg',
            'webp'  => 'image/webp',
            'ico'   => 'image/x-icon',
            'txt'   => 'text/plain; charset=utf-8',
            'xml'   => 'application/xml; charset=utf-8',
        ];

        $contentType = $mimeMap[$ext] ?? 'application/octet-stream';

        if (function_exists('header_remove')) {
            @header_remove('X-Powered-By');
        }

        header('Content-Type: ' . $contentType);
        header('Content-Length: ' . (string) filesize($candidate));
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Cross-Origin-Resource-Policy: same-origin');
        header('X-Permitted-Cross-Domain-Policies: none');
        header('Cache-Control: no-cache, must-revalidate');

        if ($isHttps) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }

        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'HEAD') {
            readfile($candidate);
        }

        return true;
    }
}

$formattedDateTime = date('D M j H:i:s Y');
$requestMethod     = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$remoteAddress     = ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0') . ':' . ($_SERVER['REMOTE_PORT'] ?? '0');

file_put_contents('php://stdout', "[$formattedDateTime] $remoteAddress [$requestMethod] URI: $uri\n");

require_once $publicPath . '/index.php';
