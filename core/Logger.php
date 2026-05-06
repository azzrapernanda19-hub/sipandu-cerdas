<?php

namespace App\Core;

/**
 * Helper untuk mencatat aktivitas user ke tabel log_aktivitas.
 */
class Logger
{
    public static function log(string $aksi, string $deskripsi = ''): void
    {
        try {
            Database::insert(
                'INSERT INTO log_aktivitas (id_user, aksi, deskripsi, ip_address, user_agent, created_at)
                 VALUES (?, ?, ?, ?, ?, NOW())',
                [
                    Auth::id(),
                    $aksi,
                    $deskripsi,
                    $_SERVER['REMOTE_ADDR']     ?? null,
                    $_SERVER['HTTP_USER_AGENT'] ?? null,
                ]
            );
        } catch (\Throwable $e) {
            // diam saja jika tabel belum siap; jangan ganggu request user
        }
    }
}
