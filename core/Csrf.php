<?php

namespace App\Core;

class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf_token" value="' . e(self::token()) . '">';
    }

    public static function check(): void
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if (! in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return;
        }

        $sent = $_POST['_csrf_token']
            ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

        if (empty($_SESSION['_csrf_token']) || ! hash_equals($_SESSION['_csrf_token'], (string) $sent)) {
            http_response_code(419);
            $message = 'CSRF token tidak valid. Halaman mungkin sudah kadaluwarsa, silakan coba lagi.';
            echo $message;
            exit;
        }
    }
}
