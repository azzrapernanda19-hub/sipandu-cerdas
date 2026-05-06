<?php
require __DIR__ . '/../../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;
use App\Core\Flash;
use App\Core\Logger;

Auth::requireRole('admin_utama');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('modules/jenis_prasarana/index.php');
}

$id = (int) ($_POST['id'] ?? 0);
if (! $id) {
    Flash::error('Data tidak ditemukan.');
    redirect('modules/jenis_prasarana/index.php');
}

$used = (int) Database::scalar('SELECT COUNT(*) FROM prasarana WHERE id_jenis_prasarana = ?', [$id]);
if ($used > 0) {
    Flash::error("Tidak dapat menghapus: jenis prasarana ini sedang dipakai pada {$used} data prasarana.");
    redirect('modules/jenis_prasarana/index.php');
}

$row = Database::selectOne('SELECT nama_jenis FROM jenis_prasarana WHERE id_jenis_prasarana = ?', [$id]);
Database::execute('DELETE FROM jenis_prasarana WHERE id_jenis_prasarana = ?', [$id]);
Logger::log('jenis_prasarana.delete', 'Hapus jenis prasarana: ' . ($row['nama_jenis'] ?? "#{$id}"));
Flash::success('Jenis prasarana berhasil dihapus.');
redirect('modules/jenis_prasarana/index.php');
