<?php
/**
 * Entry point publik.
 *
 * Untuk PHP built-in server (`php -S`), file ini juga berperan sebagai router
 * fallback. Pada hosting Apache/Nginx, request statis (assets/) langsung dihandle
 * oleh web server.
 */

require __DIR__ . '/bootstrap.php';

// Router fallback untuk PHP built-in server: serve file statis langsung.
if (PHP_SAPI === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
    $candidate = __DIR__ . $path;
    if ($path !== '/' && is_file($candidate)) {
        return false; // biarkan built-in server serve file ini
    }
    // Jika ada file index.php dalam folder yang diminta, panggil itu.
    if ($path !== '/' && is_dir($candidate)) {
        $idx = rtrim($candidate, '/') . '/index.php';
        if (is_file($idx)) {
            require $idx;
            return true;
        }
    }
}

if (\App\Core\Auth::check()) {
    redirect('dashboard/index.php');
}
redirect('auth/login.php');
