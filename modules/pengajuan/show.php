<?php
require __DIR__ . '/../../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;
use App\Core\Flash;

Auth::requireLogin();

$id = (int) ($_GET['id'] ?? 0);
$row = Database::selectOne(
    'SELECT p.*, s.nama_sekolah, s.jenjang, u.nama AS nama_pengaju, u.username AS username_pengaju,
            uv.nama AS verified_by_nama, ua.nama AS approved_by_nama, ur.nama AS rejected_by_nama
       FROM pengajuan p
       JOIN sekolah s ON s.id_sekolah = p.id_sekolah
       JOIN users u   ON u.id_user    = p.id_user
       LEFT JOIN users uv ON uv.id_user = p.verified_by
       LEFT JOIN users ua ON ua.id_user = p.approved_by
       LEFT JOIN users ur ON ur.id_user = p.rejected_by
      WHERE p.id_pengajuan = ?',
    [$id]
);

if (! $row) {
    Flash::error('Pengajuan tidak ditemukan.');
    redirect('modules/pengajuan/index.php');
}

// Cek akses berdasarkan role
$role       = Auth::role();
$jenjangPim = Auth::pimpinanJenjang();

if ($role === 'operator' && (int) $row['id_sekolah'] !== Auth::sekolahId()) {
    http_response_code(403); echo view('errors.403', [], 'layouts.app'); exit;
}
if ($jenjangPim && $row['jenjang'] !== $jenjangPim) {
    http_response_code(403); echo view('errors.403', [], 'layouts.app'); exit;
}

// Detail target
$target = null;
if ($row['target_type'] === 'sarana') {
    $target = Database::selectOne(
        'SELECT sa.*, jx.nama_jenis FROM sarana sa JOIN jenis_sarana jx ON jx.id_jenis_sarana = sa.id_jenis_sarana WHERE sa.id_sarana = ?',
        [(int) $row['target_id']]
    );
} else {
    $target = Database::selectOne(
        'SELECT p.*, jx.nama_jenis FROM prasarana p JOIN jenis_prasarana jx ON jx.id_jenis_prasarana = p.id_jenis_prasarana WHERE p.id_prasarana = ?',
        [(int) $row['target_id']]
    );
}

$status = (int) $row['status'];

// Aksi yang tersedia
$canSubmit  = Auth::isOperator() && (int) $row['id_user'] === Auth::id() && $status === 0;
$canVerify  = Auth::isAdminUtama() && $status === 1;
$canApprove = $jenjangPim && $row['jenjang'] === $jenjangPim && $status === 2;
$canReject  = (Auth::isAdminUtama() && in_array($status, [1], true))
           || ($jenjangPim && $row['jenjang'] === $jenjangPim && $status === 2);

ob_start();
?>
<div class="d-flex align-items-center justify-content-between mb-3">
    <h2 class="h5 mb-0">Detail Pengajuan #<?= (int) $row['id_pengajuan'] ?></h2>
    <a href="<?= e(url('modules/pengajuan/index.php')) ?>" class="btn btn-link"><i class="bi bi-arrow-left"></i> Kembali</a>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><?= e($row['judul']) ?></span>
                <span class="badge bg-<?= e(status_pengajuan_badge($status)) ?>"><?= e(status_pengajuan_label($status)) ?></span>
            </div>
            <div class="card-body">
                <p class="text-muted small mb-2">
                    <i class="bi bi-buildings me-1"></i> <?= e($row['nama_sekolah']) ?> (<?= e($row['jenjang']) ?>)
                    &middot; <i class="bi bi-person me-1"></i> <?= e($row['nama_pengaju']) ?>
                    &middot; <?= e(format_tanggal($row['created_at'])) ?>
                </p>
                <h6>Deskripsi</h6>
                <p><?= nl2br(e($row['deskripsi'] ?: '-')) ?></p>

                <?php if ($row['catatan']): ?>
                    <h6 class="mt-4">Catatan Verifikasi/Persetujuan</h6>
                    <div class="alert alert-light border"><?= nl2br(e($row['catatan'])) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($target): ?>
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-link-45deg me-1"></i> Target: <?= e(strtoupper($row['target_type'])) ?></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <img src="<?= e(upload_url($target['foto'] ?? null)) ?>" class="photo-preview" alt="">
                    </div>
                    <div class="col-md-8">
                        <h5 class="mb-1"><?= e($target['nama_barang'] ?? $target['nama_prasarana'] ?? '-') ?></h5>
                        <p class="text-muted small mb-2">
                            Jenis: <?= e($target['nama_jenis']) ?>
                            <?php if (! empty($target['jumlah'])): ?>&middot; Jumlah: <?= (int) $target['jumlah'] ?><?php endif; ?>
                            <?php if (! empty($target['luas'])): ?>&middot; Luas: <?= number_format((float) $target['luas'], 2, ',', '.') ?> m²<?php endif; ?>
                        </p>
                        <span class="badge bg-<?= e(kondisi_badge($target['kondisi'])) ?>"><?= e(kondisi_label($target['kondisi'])) ?></span>
                        <span class="badge bg-secondary">Persentase: <?= (int) $target['persentase'] ?>%</span>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header">Riwayat Status</div>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item">
                    <i class="bi bi-circle-fill text-info me-1"></i> <strong>Diajukan:</strong>
                    <?= e(format_tanggal($row['created_at'])) ?>
                </li>
                <?php if ($row['verified_at']): ?>
                <li class="list-group-item">
                    <i class="bi bi-check-circle-fill text-primary me-1"></i> <strong>Diverifikasi:</strong>
                    <?= e(format_tanggal($row['verified_at'])) ?>
                    <?php if ($row['verified_by_nama']): ?> oleh <?= e($row['verified_by_nama']) ?><?php endif; ?>
                </li>
                <?php endif; ?>
                <?php if ($row['approved_at']): ?>
                <li class="list-group-item">
                    <i class="bi bi-check-circle-fill text-success me-1"></i> <strong>Disetujui:</strong>
                    <?= e(format_tanggal($row['approved_at'])) ?>
                    <?php if ($row['approved_by_nama']): ?> oleh <?= e($row['approved_by_nama']) ?><?php endif; ?>
                </li>
                <?php endif; ?>
                <?php if ($row['rejected_at']): ?>
                <li class="list-group-item">
                    <i class="bi bi-x-circle-fill text-danger me-1"></i> <strong>Ditolak:</strong>
                    <?= e(format_tanggal($row['rejected_at'])) ?>
                    <?php if ($row['rejected_by_nama']): ?> oleh <?= e($row['rejected_by_nama']) ?><?php endif; ?>
                </li>
                <?php endif; ?>
            </ul>
        </div>

        <?php if ($canSubmit || $canVerify || $canApprove || $canReject): ?>
        <div class="card">
            <div class="card-header">Aksi</div>
            <div class="card-body">
                <?php if ($canSubmit): ?>
                    <form action="<?= e(url('modules/pengajuan/action.php')) ?>" method="post" data-confirm="Kirim pengajuan ini?" class="mb-2">
                        <?= \App\Core\Csrf::field() ?>
                        <input type="hidden" name="id" value="<?= (int) $row['id_pengajuan'] ?>">
                        <input type="hidden" name="action" value="submit">
                        <button class="btn btn-info w-100"><i class="bi bi-send me-1"></i> Kirim ke Admin Utama</button>
                    </form>
                <?php endif; ?>

                <?php if ($canVerify): ?>
                    <form action="<?= e(url('modules/pengajuan/action.php')) ?>" method="post" data-confirm="Verifikasi pengajuan ini?" class="mb-2">
                        <?= \App\Core\Csrf::field() ?>
                        <input type="hidden" name="id" value="<?= (int) $row['id_pengajuan'] ?>">
                        <input type="hidden" name="action" value="verify">
                        <textarea name="catatan" class="form-control mb-2" rows="2" placeholder="Catatan verifikasi (opsional)"></textarea>
                        <button class="btn btn-primary w-100"><i class="bi bi-check2 me-1"></i> Verifikasi → Pimpinan</button>
                    </form>
                <?php endif; ?>

                <?php if ($canApprove): ?>
                    <form action="<?= e(url('modules/pengajuan/action.php')) ?>" method="post" data-confirm="Setujui pengajuan ini?" class="mb-2">
                        <?= \App\Core\Csrf::field() ?>
                        <input type="hidden" name="id" value="<?= (int) $row['id_pengajuan'] ?>">
                        <input type="hidden" name="action" value="approve">
                        <textarea name="catatan" class="form-control mb-2" rows="2" placeholder="Catatan persetujuan (opsional)"></textarea>
                        <button class="btn btn-success w-100"><i class="bi bi-check2-circle me-1"></i> Setujui</button>
                    </form>
                <?php endif; ?>

                <?php if ($canReject): ?>
                    <form action="<?= e(url('modules/pengajuan/action.php')) ?>" method="post" data-confirm="Tolak pengajuan ini?">
                        <?= \App\Core\Csrf::field() ?>
                        <input type="hidden" name="id" value="<?= (int) $row['id_pengajuan'] ?>">
                        <input type="hidden" name="action" value="reject">
                        <textarea name="catatan" class="form-control mb-2" rows="2" placeholder="Alasan penolakan" required></textarea>
                        <button class="btn btn-outline-danger w-100"><i class="bi bi-x-circle me-1"></i> Tolak</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php
$content = ob_get_clean();
layout('Detail Pengajuan', $content);
