<?php
/**
 * Konfigurasi aplikasi global.
 */

return [
    'name'        => env('APP_NAME', 'SIPANDU CERDAS'),
    'url'         => rtrim(env('APP_URL', 'http://localhost:8000'), '/'),
    'env'         => env('APP_ENV', 'production'),
    'debug'       => filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN),
    'timezone'    => env('APP_TIMEZONE', 'Asia/Jakarta'),
    'session_lifetime' => (int) env('SESSION_LIFETIME', 120),

    'upload' => [
        'max_size'  => (int) env('UPLOAD_MAX_SIZE', 2 * 1024 * 1024),
        'mimes'     => ['image/jpeg', 'image/png', 'image/webp'],
        'extensions' => ['jpg', 'jpeg', 'png', 'webp'],
        'path'      => __DIR__ . '/../assets/uploads',
        'url_path'  => '/assets/uploads',
    ],

    /*
    |--------------------------------------------------------------------------
    | Mapping Kondisi Sarpras
    |--------------------------------------------------------------------------
    |
    | Kondisi       => Persentase kerusakan
    | Baik          => 0%
    | Rusak Ringan  => 30%
    | Rusak Sedang  => 60%
    | Rusak Berat   => 90%
    |
    | Pengajuan perbaikan baru aktif jika persentase >= ambang_pengajuan.
    */
    'kondisi' => [
        'baik'         => ['label' => 'Baik',         'persentase' => 0,  'badge' => 'success'],
        'rusak_ringan' => ['label' => 'Rusak Ringan', 'persentase' => 30, 'badge' => 'info'],
        'rusak_sedang' => ['label' => 'Rusak Sedang', 'persentase' => 60, 'badge' => 'warning'],
        'rusak_berat'  => ['label' => 'Rusak Berat',  'persentase' => 90, 'badge' => 'danger'],
    ],

    'ambang_pengajuan' => 30, // persentase minimum supaya operator bisa mengajukan perbaikan

    'roles' => [
        'operator'        => 'Operator Sekolah',
        'admin_utama'     => 'Admin Dinas Utama',
        'admin_paud'      => 'Admin Pimpinan PAUD',
        'admin_sd'        => 'Admin Pimpinan SD',
        'admin_smp'       => 'Admin Pimpinan SMP',
        'kepala_dinas'    => 'Kepala Dinas',
    ],

    'status_pengajuan' => [
        0 => ['label' => 'Draft',                          'badge' => 'secondary'],
        1 => ['label' => 'Diajukan Sekolah',               'badge' => 'info'],
        2 => ['label' => 'Diverifikasi Admin Utama',       'badge' => 'primary'],
        3 => ['label' => 'Disetujui Pimpinan',             'badge' => 'success'],
        4 => ['label' => 'Ditolak',                        'badge' => 'danger'],
    ],
];
