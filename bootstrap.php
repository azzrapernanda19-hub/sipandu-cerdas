<?php
/**
 * Bootstrap aplikasi.
 *
 * File ini dipanggil di awal setiap entry point (index.php, modules/.../*.php).
 * Tugasnya:
 *   1. Memuat composer autoload
 *   2. Memuat .env (jika ada)
 *   3. Mengatur timezone, error reporting, session
 *   4. Mengaktifkan CSRF check untuk request non-GET
 */

declare(strict_types=1);

// 1. Composer autoload
$autoload = __DIR__ . '/vendor/autoload.php';
if (! is_file($autoload)) {
    // Fallback: load file helpers + classes manual sehingga aplikasi tetap bisa
    // tampil pesan yang bermanfaat saat composer belum dijalankan.
    require_once __DIR__ . '/core/helpers.php';
    spl_autoload_register(function ($class) {
        $prefix = 'App\\Core\\';
        if (strncmp($class, $prefix, strlen($prefix)) !== 0) return;
        $file = __DIR__ . '/core/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) require $file;
    });
    if (PHP_SAPI !== 'cli' && ! defined('SIPANDU_SKIP_VENDOR_CHECK')) {
        $msg = "<!doctype html><meta charset=utf-8><title>SIPANDU CERDAS — Setup belum selesai</title>"
             . "<div style='font-family:system-ui;padding:32px;max-width:760px;margin:auto'>"
             . "<h1 style='color:#2563eb'>SIPANDU CERDAS</h1>"
             . "<h2>Setup belum selesai</h2>"
             . "<p>Folder <code>vendor/</code> belum tersedia. Jalankan:</p>"
             . "<pre style='background:#0f172a;color:#fff;padding:16px;border-radius:8px'>composer install</pre>"
             . "<p>Setelah itu salin <code>.env.example</code> menjadi <code>.env</code>, sesuaikan kredensial database, "
             . "lalu import <code>database/schema.sql</code> dan <code>database/seed.sql</code> ke MySQL Anda.</p>"
             . "</div>";
        echo $msg;
        exit;
    }
} else {
    require_once $autoload;
}

// 2. Muat .env jika file ada (dan jika library tersedia)
$envFile = __DIR__ . '/.env';
if (is_file($envFile) && class_exists(\Dotenv\Dotenv::class)) {
    \Dotenv\Dotenv::createImmutable(__DIR__)->safeLoad();
}

// 3. Konfigurasi runtime
date_default_timezone_set((string) (config('app.timezone') ?: 'Asia/Jakarta'));

if (config('app.debug')) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
    ini_set('display_errors', '0');
}

// 4. Session
if (session_status() === PHP_SESSION_NONE) {
    $cookieParams = [
        'lifetime' => (int) (config('app.session_lifetime') * 60),
        'path'     => '/',
        'domain'   => '',
        'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ];
    session_set_cookie_params($cookieParams);
    session_name('SIPANDU_SID');
    session_start();
}

// 5. CSRF check otomatis untuk non-GET request
\App\Core\Csrf::check();
