<?php

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Database singleton (PDO).
 *
 * Semua kueri SQL pada aplikasi ini WAJIB menggunakan prepared statement
 * untuk mencegah SQL Injection.
 */
class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $cfg = config('database') ?? [];
        $dsn = sprintf(
            '%s:host=%s;port=%s;dbname=%s;charset=%s',
            $cfg['driver']   ?? 'mysql',
            $cfg['host']     ?? '127.0.0.1',
            $cfg['port']     ?? '3306',
            $cfg['database'] ?? 'sipandu_cerdas',
            $cfg['charset']  ?? 'utf8mb4'
        );

        try {
            self::$pdo = new PDO(
                $dsn,
                $cfg['username'] ?? 'root',
                $cfg['password'] ?? '',
                $cfg['options']  ?? []
            );
        } catch (PDOException $e) {
            // Pesan error yang ramah user.
            $detail = config('app.debug') ? $e->getMessage() : 'Silakan hubungi administrator.';
            throw new RuntimeException('Database connection failed. ' . $detail);
        }

        return self::$pdo;
    }

    /**
     * Jalankan query SELECT, kembalikan semua baris.
     */
    public static function select(string $sql, array $params = []): array
    {
        $stmt = self::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Ambil satu baris.
     */
    public static function selectOne(string $sql, array $params = []): ?array
    {
        $stmt = self::connection()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Ambil satu kolom (scalar) dari satu baris.
     */
    public static function scalar(string $sql, array $params = [])
    {
        $stmt = self::connection()->prepare($sql);
        $stmt->execute($params);
        $value = $stmt->fetchColumn();
        return $value === false ? null : $value;
    }

    public static function insert(string $sql, array $params = []): string
    {
        $stmt = self::connection()->prepare($sql);
        $stmt->execute($params);
        return self::connection()->lastInsertId();
    }

    public static function execute(string $sql, array $params = []): int
    {
        $stmt = self::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    public static function transaction(callable $callback)
    {
        $pdo = self::connection();
        $pdo->beginTransaction();
        try {
            $result = $callback($pdo);
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
