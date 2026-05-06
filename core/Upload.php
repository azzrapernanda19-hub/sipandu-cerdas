<?php

namespace App\Core;

use RuntimeException;

/**
 * Helper upload foto kondisi sarpras.
 */
class Upload
{
    /**
     * Simpan file dari $_FILES[$key]; mengembalikan nama file (basename) yang disimpan.
     * Throws RuntimeException jika gagal validasi.
     */
    public static function photo(string $key, ?string $oldFilename = null): ?string
    {
        if (! isset($_FILES[$key]) || ($_FILES[$key]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return $oldFilename; // tidak ada file baru, kembalikan yang lama
        }

        $file = $_FILES[$key];
        $cfg  = config('app.upload');

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Upload gagal: error code ' . $file['error']);
        }

        if ($file['size'] > $cfg['max_size']) {
            throw new RuntimeException('Ukuran file melebihi batas (' . round($cfg['max_size'] / 1024) . ' KB).');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = $finfo ? finfo_file($finfo, $file['tmp_name']) : null;
        if ($finfo) finfo_close($finfo);

        if (! in_array($mime, $cfg['mimes'], true)) {
            throw new RuntimeException('Tipe file tidak diizinkan. Hanya JPG/PNG/WEBP.');
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (! in_array($ext, $cfg['extensions'], true)) {
            throw new RuntimeException('Ekstensi file tidak diizinkan.');
        }

        // Pastikan direktori upload ada
        $uploadDir = $cfg['path'];
        if (! is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $filename = uniqid('img_', true) . '.' . $ext;
        $target   = rtrim($uploadDir, '/') . '/' . $filename;

        if (! move_uploaded_file($file['tmp_name'], $target)) {
            throw new RuntimeException('Gagal memindahkan file upload.');
        }

        // Hapus foto lama jika ada
        if ($oldFilename) {
            $oldPath = rtrim($uploadDir, '/') . '/' . $oldFilename;
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        return $filename;
    }

    public static function delete(?string $filename): void
    {
        if (! $filename) return;
        $path = rtrim(config('app.upload.path'), '/') . '/' . $filename;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
