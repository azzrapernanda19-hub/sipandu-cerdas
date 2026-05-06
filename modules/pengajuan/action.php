<?php
require __DIR__ . '/../../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;
use App\Core\Flash;
use App\Core\Logger;

Auth::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('modules/pengajuan/index.php');
}

$id      = (int) ($_POST['id'] ?? 0);
$action  = (string) ($_POST['action'] ?? '');
$catatan = trim((string) ($_POST['catatan'] ?? ''));

$row = Database::selectOne(
    'SELECT p.*, s.jenjang FROM pengajuan p JOIN sekolah s ON s.id_sekolah = p.id_sekolah WHERE p.id_pengajuan = ?',
    [$id]
);
if (! $row) {
    Flash::error('Pengajuan tidak ditemukan.');
    redirect('modules/pengajuan/index.php');
}

$status = (int) $row['status'];
$jenjangPim = Auth::pimpinanJenjang();
$now = date('Y-m-d H:i:s');

switch ($action) {
    case 'submit':
        // Operator pemilik draft → status 1
        if (! Auth::isOperator() || (int) $row['id_user'] !== Auth::id() || $status !== 0) {
            Flash::error('Tindakan tidak diizinkan.');
            break;
        }
        Database::execute('UPDATE pengajuan SET status = 1 WHERE id_pengajuan = ?', [$id]);
        Logger::log('pengajuan.submit', "Submit pengajuan #{$id}");
        Flash::success('Pengajuan berhasil dikirim ke Admin Dinas Utama.');
        break;

    case 'verify':
        // Admin Utama → status 2
        if (! Auth::isAdminUtama() || $status !== 1) {
            Flash::error('Tindakan tidak diizinkan.');
            break;
        }
        Database::execute(
            'UPDATE pengajuan SET status = 2, verified_by = ?, verified_at = ?, catatan = COALESCE(NULLIF(?, ""), catatan)
             WHERE id_pengajuan = ?',
            [Auth::id(), $now, $catatan, $id]
        );
        Logger::log('pengajuan.verify', "Verifikasi pengajuan #{$id}");
        Flash::success('Pengajuan diverifikasi dan diteruskan ke Admin Pimpinan.');
        break;

    case 'approve':
        // Admin Pimpinan jenjang sesuai → status 3
        if (! $jenjangPim || $row['jenjang'] !== $jenjangPim || $status !== 2) {
            Flash::error('Tindakan tidak diizinkan.');
            break;
        }
        Database::execute(
            'UPDATE pengajuan SET status = 3, approved_by = ?, approved_at = ?, catatan = COALESCE(NULLIF(?, ""), catatan)
             WHERE id_pengajuan = ?',
            [Auth::id(), $now, $catatan, $id]
        );
        Logger::log('pengajuan.approve', "Setujui pengajuan #{$id}");
        Flash::success('Pengajuan disetujui.');
        break;

    case 'reject':
        // Admin Utama (status=1) atau Admin Pimpinan jenjang (status=2) → status 4
        $allowed = (Auth::isAdminUtama() && $status === 1)
            || ($jenjangPim && $row['jenjang'] === $jenjangPim && $status === 2);
        if (! $allowed) {
            Flash::error('Tindakan tidak diizinkan.');
            break;
        }
        if ($catatan === '') {
            Flash::error('Alasan penolakan wajib diisi.');
            break;
        }
        Database::execute(
            'UPDATE pengajuan SET status = 4, rejected_by = ?, rejected_at = ?, catatan = ? WHERE id_pengajuan = ?',
            [Auth::id(), $now, $catatan, $id]
        );
        Logger::log('pengajuan.reject', "Tolak pengajuan #{$id}");
        Flash::success('Pengajuan ditolak.');
        break;

    default:
        Flash::error('Aksi tidak dikenali.');
}

redirect('modules/pengajuan/show.php?id=' . $id);
