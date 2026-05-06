<?php
require __DIR__ . '/../../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Validator;

Auth::requireRole('operator');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('modules/pengajuan/index.php');
}

$rules = [
    'target_type' => 'required|in:sarana,prasarana',
    'target_id'   => 'required|integer',
    'judul'       => 'required|min:5|max:150',
    'deskripsi'   => 'max:2000',
];
$errors = Validator::make($_POST, $rules);

if ($errors) {
    Flash::withErrors($errors);
    Flash::withInput($_POST);
    Flash::error('Periksa kembali isian Anda.');
    redirect('modules/pengajuan/form.php');
}

$sekolahId   = Auth::sekolahId();
$ambang      = (int) config('app.ambang_pengajuan');
$targetType  = (string) $_POST['target_type'];
$targetId    = (int) $_POST['target_id'];

// Verifikasi target memang milik sekolah operator dan kerusakannya >= ambang
if ($targetType === 'sarana') {
    $target = Database::selectOne(
        'SELECT id_sekolah, persentase FROM sarana WHERE id_sarana = ?',
        [$targetId]
    );
} else {
    $target = Database::selectOne(
        'SELECT id_sekolah, persentase FROM prasarana WHERE id_prasarana = ?',
        [$targetId]
    );
}

if (! $target || (int) $target['id_sekolah'] !== $sekolahId) {
    Flash::error('Target sarpras tidak valid.');
    redirect('modules/pengajuan/form.php');
}

if ((int) $target['persentase'] < $ambang) {
    Flash::error("Persentase kerusakan kurang dari {$ambang}%, pengajuan tidak dapat dibuat.");
    redirect('modules/pengajuan/form.php');
}

$status = ! empty($_POST['kirim']) ? 1 : 0;

Database::insert(
    'INSERT INTO pengajuan (id_sekolah, id_user, target_type, target_id, judul, deskripsi, status)
     VALUES (?, ?, ?, ?, ?, ?, ?)',
    [
        $sekolahId, Auth::id(), $targetType, $targetId,
        trim((string) $_POST['judul']),
        trim((string) ($_POST['deskripsi'] ?? '')),
        $status,
    ]
);

Logger::log('pengajuan.create', 'Buat pengajuan: ' . $_POST['judul']);
Flash::success($status === 1
    ? 'Pengajuan berhasil dikirim, menunggu verifikasi Admin Dinas Utama.'
    : 'Pengajuan disimpan sebagai draft.');
redirect('modules/pengajuan/index.php');
