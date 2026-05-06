<?php

namespace App\Core;

/**
 * Helper autentikasi & otorisasi berbasis session.
 */
class Auth
{
    /**
     * Coba login dengan username & password (plain).
     * Mengembalikan array user jika sukses, atau null jika gagal.
     */
    public static function attempt(string $username, string $password): ?array
    {
        $user = Database::selectOne(
            'SELECT u.*, s.npsn, s.nama_sekolah, s.jenjang AS sekolah_jenjang
             FROM users u
             LEFT JOIN sekolah s ON s.id_sekolah = u.id_sekolah
             WHERE u.username = ? AND u.is_active = 1
             LIMIT 1',
            [$username]
        );

        if (! $user) {
            return null;
        }

        if (! password_verify($password, (string) $user['password'])) {
            return null;
        }

        unset($user['password']);
        $_SESSION['user'] = $user;
        $_SESSION['_login_at'] = time();

        // Catat login ke log aktivitas.
        Database::insert(
            'INSERT INTO log_aktivitas (id_user, aksi, deskripsi, ip_address, user_agent, created_at)
             VALUES (?, ?, ?, ?, ?, NOW())',
            [
                $user['id_user'],
                'login',
                'User login ke sistem',
                $_SERVER['REMOTE_ADDR']     ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null,
            ]
        );

        return $user;
    }

    public static function logout(): void
    {
        if (self::check()) {
            $user = self::user();
            try {
                Database::insert(
                    'INSERT INTO log_aktivitas (id_user, aksi, deskripsi, ip_address, user_agent, created_at)
                     VALUES (?, ?, ?, ?, ?, NOW())',
                    [
                        $user['id_user'],
                        'logout',
                        'User logout dari sistem',
                        $_SERVER['REMOTE_ADDR']     ?? null,
                        $_SERVER['HTTP_USER_AGENT'] ?? null,
                    ]
                );
            } catch (\Throwable $e) {
                // Abaikan kalau gagal tulis log saat logout.
            }
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }

    public static function check(): bool
    {
        return isset($_SESSION['user']) && is_array($_SESSION['user']);
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function id(): ?int
    {
        $u = self::user();
        return $u ? (int) $u['id_user'] : null;
    }

    public static function role(): ?string
    {
        $u = self::user();
        return $u['role'] ?? null;
    }

    public static function sekolahId(): ?int
    {
        $u = self::user();
        return isset($u['id_sekolah']) && $u['id_sekolah'] !== null
            ? (int) $u['id_sekolah']
            : null;
    }

    public static function hasRole(string ...$roles): bool
    {
        return in_array(self::role(), $roles, true);
    }

    public static function isOperator(): bool
    {
        return self::hasRole('operator');
    }

    public static function isAdminUtama(): bool
    {
        return self::hasRole('admin_utama');
    }

    public static function isAdminPimpinan(): bool
    {
        return self::hasRole('admin_paud', 'admin_sd', 'admin_smp');
    }

    public static function isKepalaDinas(): bool
    {
        return self::hasRole('kepala_dinas');
    }

    public static function pimpinanJenjang(): ?string
    {
        return match (self::role()) {
            'admin_paud' => 'PAUD',
            'admin_sd'   => 'SD',
            'admin_smp'  => 'SMP',
            default      => null,
        };
    }

    /**
     * Wajibkan user sudah login. Redirect ke /auth/login.php jika belum.
     */
    public static function requireLogin(): void
    {
        if (! self::check()) {
            $_SESSION['_intended'] = $_SERVER['REQUEST_URI'] ?? '/';
            redirect('auth/login.php');
        }
    }

    /**
     * Wajibkan user memiliki role tertentu, jika tidak abort 403.
     */
    public static function requireRole(string ...$roles): void
    {
        self::requireLogin();
        if (! self::hasRole(...$roles)) {
            http_response_code(403);
            echo view('errors.403', [], 'layouts.app');
            exit;
        }
    }

    /**
     * Cek apakah user boleh menulis (CRUD). Kepala dinas read-only.
     */
    public static function canWrite(): bool
    {
        return ! self::isKepalaDinas();
    }
}
