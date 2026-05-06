<?php
require __DIR__ . '/../../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;

Auth::requireLogin();

$id = (int) ($_GET['id'] ?? 0);
$row = Database::selectOne('SELECT * FROM sekolah WHERE id_sekolah = ?', [$id]);
if (! $row) {
    \App\Core\Flash::error('Sekolah tidak ditemukan.');
    redirect('modules/sekolah/index.php');
}

// Operator hanya boleh lihat sekolahnya sendiri
if (Auth::isOperator() && (int) $row['id_sekolah'] !== Auth::sekolahId()) {
    http_response_code(403);
    echo view('errors.403', [], 'layouts.app');
    exit;
}
$jenjangPim = Auth::pimpinanJenjang();
if ($jenjangPim && $row['jenjang'] !== $jenjangPim) {
    http_response_code(403);
    echo view('errors.403', [], 'layouts.app');
    exit;
}

$avgSarana    = (float) Database::scalar('SELECT AVG(persentase) FROM sarana    WHERE id_sekolah = ?', [$id]);
$avgPrasarana = (float) Database::scalar('SELECT AVG(persentase) FROM prasarana WHERE id_sekolah = ?', [$id]);
$jmlSarana    = (int)   Database::scalar('SELECT COUNT(*)        FROM sarana    WHERE id_sekolah = ?', [$id]);
$jmlPrasarana = (int)   Database::scalar('SELECT COUNT(*)        FROM prasarana WHERE id_sekolah = ?', [$id]);
$jmlPengajuan = (int)   Database::scalar('SELECT COUNT(*)        FROM pengajuan WHERE id_sekolah = ?', [$id]);

ob_start();
?>
<div class="d-flex align-items-center justify-content-between mb-3">
    <h2 class="h5 mb-0">Profil Sekolah</h2>
    <a href="<?= e(url('modules/sekolah/index.php')) ?>" class="btn btn-link"><i class="bi bi-arrow-left"></i> Kembali</a>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <h3 class="h4 mb-1"><?= e($row['nama_sekolah']) ?></h3>
                <p class="text-muted mb-3">
                    NPSN <code><?= e($row['npsn']) ?></code>
                    &middot; <span class="badge bg-primary-soft text-primary-soft"><?= e($row['jenjang']) ?></span>
                    &middot; <?= e($row['status']) ?>
                </p>

                <dl class="row mb-0">
                    <dt class="col-sm-3">Alamat</dt>
                    <dd class="col-sm-9"><?= e($row['alamat'] ?: '-') ?></dd>

                    <dt class="col-sm-3">Kecamatan</dt>
                    <dd class="col-sm-9"><?= e($row['kecamatan'] ?: '-') ?></dd>

                    <dt class="col-sm-3">Kabupaten / Provinsi</dt>
                    <dd class="col-sm-9"><?= e($row['kabupaten']) ?> &mdash; <?= e($row['provinsi']) ?></dd>

                    <dt class="col-sm-3">Koordinat</dt>
                    <dd class="col-sm-9">
                        <?php if ($row['latitude'] && $row['longitude']): ?>
                            <?= e($row['latitude']) ?>, <?= e($row['longitude']) ?>
                            &middot; <a href="https://www.google.com/maps?q=<?= e($row['latitude']) ?>,<?= e($row['longitude']) ?>" target="_blank" rel="noopener">Buka di Maps</a>
                        <?php else: ?>-<?php endif; ?>
                    </dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-body">
                <div class="text-muted small">Rata-rata Kerusakan Sarana</div>
                <div class="display-6 fw-bold text-primary-soft"><?= format_persen($avgSarana) ?></div>
                <div class="small text-muted"><?= $jmlSarana ?> item sarana</div>
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-body">
                <div class="text-muted small">Rata-rata Kerusakan Prasarana</div>
                <div class="display-6 fw-bold text-primary-soft"><?= format_persen($avgPrasarana) ?></div>
                <div class="small text-muted"><?= $jmlPrasarana ?> item prasarana</div>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <div class="text-muted small">Total Pengajuan</div>
                <div class="display-6 fw-bold text-primary-soft"><?= $jmlPengajuan ?></div>
            </div>
        </div>
    </div>
</div>
<?php
$content = ob_get_clean();
layout('Profil ' . $row['nama_sekolah'], $content);
