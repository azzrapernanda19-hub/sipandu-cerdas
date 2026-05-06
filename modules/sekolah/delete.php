<?php
require __DIR__ . '/../../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;
use App\Core\Flash;
use App\Core\Logger;

Auth::requireRole('admin_utama');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('modules/sekolah/index.php');
}

$id = (int) ($_POST['id'] ?? 0);
if (! $id) {
    Flash::error('Data tidak ditemukan.');
    redirect('modules/sekolah/index.php');
}

$row = Database::selectOne('SELECT nama_sekolah FROM sekolah WHERE id_sekolah = ?', [$id]);
Database::execute('DELETE FROM sekolah WHERE id_sekolah = ?', [$id]);
Logger::log('sekolah.delete', 'Hapus sekolah: ' . ($row['nama_sekolah'] ?? "#{$id}"));
Flash::success('Sekolah berhasil dihapus beserta semua data terkait.');
redirect('modules/sekolah/index.php');
