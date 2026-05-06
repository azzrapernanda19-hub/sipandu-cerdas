<?php
require __DIR__ . '/../../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Upload;

Auth::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('modules/sarana/index.php');
}

$id = (int) ($_POST['id'] ?? 0);
if (! $id) {
    Flash::error('Data tidak ditemukan.');
    redirect('modules/sarana/index.php');
}

$row = Database::selectOne('SELECT * FROM sarana WHERE id_sarana = ?', [$id]);
if (! $row) {
    Flash::error('Data tidak ditemukan.');
    redirect('modules/sarana/index.php');
}

$canDelete = Auth::isAdminUtama()
    || (Auth::isOperator() && (int) $row['id_sekolah'] === Auth::sekolahId());
if (! $canDelete) {
    http_response_code(403); exit('Forbidden');
}

Upload::delete($row['foto'] ?? null);
Database::execute('DELETE FROM sarana WHERE id_sarana = ?', [$id]);
Logger::log('sarana.delete', "Hapus sarana #{$id}: " . ($row['nama_barang'] ?? ''));
Flash::success('Data sarana berhasil dihapus.');
redirect('modules/sarana/index.php');
