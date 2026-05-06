<?php

namespace App\Core;

/**
 * Flash messages: pesan sekali tampil, otomatis terhapus setelah dibaca.
 */
class Flash
{
    public static function set(string $type, string $message): void
    {
        $_SESSION['_flash'][$type] = $message;
    }

    public static function success(string $message): void
    {
        self::set('success', $message);
    }

    public static function error(string $message): void
    {
        self::set('danger', $message);
    }

    public static function info(string $message): void
    {
        self::set('info', $message);
    }

    public static function warning(string $message): void
    {
        self::set('warning', $message);
    }

    public static function pull(): array
    {
        $messages = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $messages;
    }

    public static function withInput(array $input): void
    {
        $_SESSION['_old'] = $input;
    }

    public static function withErrors(array $errors): void
    {
        $_SESSION['_errors'] = $errors;
    }

    public static function clearOld(): void
    {
        unset($_SESSION['_old'], $_SESSION['_errors']);
    }
}
