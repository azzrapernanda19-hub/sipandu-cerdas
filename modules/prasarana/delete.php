<?php
require __DIR__ . '/../../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Upload;

Auth::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('modules/prasarana/index.php');
}

$id = (int) ($_POST['id'] ?? 0);
$row = $id ? Database::selectOne('SELECT * FROM prasarana WHERE id_prasarana = ?', [$id]) : null;

if (! $row) {
    Flash::error('Data tidak ditemukan.');
    redirect('modules/prasarana/index.php');
}

$canDelete = Auth::isAdminUtama()
    || (Auth::isOperator() && (int) $row['id_sekolah'] === Auth::sekolahId());
if (! $canDelete) {
    http_response_code(403); exit('Forbidden');
}

Upload::delete($row['foto'] ?? null);
Database::execute('DELETE FROM prasarana WHERE id_prasarana = ?', [$id]);
Logger::log('prasarana.delete', "Hapus prasarana #{$id}: " . ($row['nama_prasarana'] ?? ''));
Flash::success('Data prasarana berhasil dihapus.');
redirect('modules/prasarana/index.php');
