<?php
require __DIR__ . '/../../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;
use App\Core\Flash;
use App\Core\Logger;

Auth::requireRole('admin_utama');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('modules/jenis_sarana/index.php');
}

$id = (int) ($_POST['id'] ?? 0);
if (! $id) {
    Flash::error('Data tidak ditemukan.');
    redirect('modules/jenis_sarana/index.php');
}

$used = (int) Database::scalar('SELECT COUNT(*) FROM sarana WHERE id_jenis_sarana = ?', [$id]);
if ($used > 0) {
    Flash::error("Tidak dapat menghapus: jenis sarana ini sedang dipakai pada {$used} data sarana.");
    redirect('modules/jenis_sarana/index.php');
}

$row = Database::selectOne('SELECT nama_jenis FROM jenis_sarana WHERE id_jenis_sarana = ?', [$id]);
Database::execute('DELETE FROM jenis_sarana WHERE id_jenis_sarana = ?', [$id]);
Logger::log('jenis_sarana.delete', 'Hapus jenis sarana: ' . ($row['nama_jenis'] ?? "#{$id}"));
Flash::success('Jenis sarana berhasil dihapus.');
redirect('modules/jenis_sarana/index.php');
