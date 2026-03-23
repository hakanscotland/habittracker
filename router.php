<?php
/**
 * PHP Built-in Server Router
 * Usage: php -S localhost:8080 router.php
 */

$uri  = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$file = __DIR__ . $uri;

// ── Serve real static files with correct MIME type ─────────────────────
if ($uri !== '/' && file_exists($file) && is_file($file)) {
    $ext   = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $mimes = [
        'css'  => 'text/css',
        'js'   => 'application/javascript',
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif'  => 'image/gif',
        'svg'  => 'image/svg+xml',
        'ico'  => 'image/x-icon',
        'woff' => 'font/woff',
        'woff2'=> 'font/woff2',
        'json' => 'application/json',
    ];
    if (isset($mimes[$ext])) {
        header('Content-Type: ' . $mimes[$ext]);
        readfile($file);
        return true;
    }
    return false; // let PHP serve .php files natively
}

// ── Route / to index.php ────────────────────────────────────────────────
if ($uri === '/' || $uri === '') {
    require __DIR__ . '/index.php';
    return true;
}

// ── Strip .php if not present and try ──────────────────────────────────
if (file_exists($file)) {
    require $file;
    return true;
}

$phpFile = rtrim($file, '/') . '.php';
if (file_exists($phpFile)) {
    require $phpFile;
    return true;
}

// 404
http_response_code(404);
echo '<h1>404</h1>';

