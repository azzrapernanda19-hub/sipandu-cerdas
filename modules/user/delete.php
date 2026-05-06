<?php
require __DIR__ . '/../../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;
use App\Core\Flash;
use App\Core\Logger;

Auth::requireRole('admin_utama');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('modules/user/index.php');
}

$id = (int) ($_POST['id'] ?? 0);
if (! $id) {
    Flash::error('Data tidak ditemukan.');
    redirect('modules/user/index.php');
}

if ($id === Auth::id()) {
    Flash::error('Tidak dapat menghapus akun yang sedang digunakan.');
    redirect('modules/user/index.php');
}

$row = Database::selectOne('SELECT username FROM users WHERE id_user = ?', [$id]);
Database::execute('DELETE FROM users WHERE id_user = ?', [$id]);
Logger::log('user.delete', 'Hapus user: ' . ($row['username'] ?? "#{$id}"));
Flash::success('User berhasil dihapus.');
redirect('modules/user/index.php');
