<?php
require __DIR__ . '/../../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;

Auth::requireRole('admin_utama', 'admin_paud', 'admin_sd', 'admin_smp', 'kepala_dinas');

$jenjangPim = Auth::pimpinanJenjang();

$schoolFilter = '';
$schoolParams = [];
if ($jenjangPim) {
    $schoolFilter = ' AND s.jenjang = ?';
    $schoolParams[] = $jenjangPim;
}

$prioritasSarana = Database::select(
    "SELECT s.nama_sekolah, s.jenjang, COUNT(*) AS total_item, ROUND(AVG(sa.persentase),0) AS persentase
       FROM sarana sa
       JOIN sekolah s ON s.id_sekolah = sa.id_sekolah
      WHERE 1=1{$schoolFilter}
      GROUP BY s.id_sekolah, s.nama_sekolah, s.jenjang
      ORDER BY persentase DESC, total_item DESC
      LIMIT 50",
    $schoolParams
);

$prioritasPrasarana = Database::select(
    "SELECT s.nama_sekolah, s.jenjang, COUNT(*) AS total_item, ROUND(AVG(p.persentase),0) AS persentase
       FROM prasarana p
       JOIN sekolah s ON s.id_sekolah = p.id_sekolah
      WHERE 1=1{$schoolFilter}
      GROUP BY s.id_sekolah, s.nama_sekolah, s.jenjang
      ORDER BY persentase DESC, total_item DESC
      LIMIT 50",
    $schoolParams
);

ob_start();
?>
<div class="d-flex align-items-center justify-content-between mb-3">
    <h2 class="h5 mb-0">Laporan</h2>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <a href="<?= e(url('modules/laporan/export.php?type=sarana')) ?>" class="card text-decoration-none h-100">
            <div class="card-body">
                <i class="bi bi-pc-display display-6 text-primary-soft"></i>
                <h6 class="mt-3 mb-1">Laporan Sarana</h6>
                <small class="text-muted">Excel (.xlsx)</small>
            </div>
        </a>
    </div>
    <div class="col-md-3">
        <a href="<?= e(url('modules/laporan/export.php?type=prasarana')) ?>" class="card text-decoration-none h-100">
            <div class="card-body">
                <i class="bi bi-house-gear display-6 text-primary-soft"></i>
                <h6 class="mt-3 mb-1">Laporan Prasarana</h6>
                <small class="text-muted">Excel (.xlsx)</small>
            </div>
        </a>
    </div>
    <div class="col-md-3">
        <a href="<?= e(url('modules/laporan/export.php?type=pengajuan')) ?>" class="card text-decoration-none h-100">
            <div class="card-body">
                <i class="bi bi-file-earmark-text display-6 text-primary-soft"></i>
                <h6 class="mt-3 mb-1">Laporan Pengajuan</h6>
                <small class="text-muted">Excel (.xlsx)</small>
            </div>
        </a>
    </div>
    <div class="col-md-3">
        <a href="<?= e(url('modules/laporan/export.php?type=prioritas')) ?>" class="card text-decoration-none h-100">
            <div class="card-body">
                <i class="bi bi-bar-chart-line display-6 text-primary-soft"></i>
                <h6 class="mt-3 mb-1">Laporan Prioritas</h6>
                <small class="text-muted">Excel (.xlsx)</small>
            </div>
        </a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">Prioritas Sarana</div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr><th>#</th><th>Sekolah</th><th>Jenjang</th><th class="text-end">%</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($prioritasSarana as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($r['nama_sekolah']) ?></td>
                            <td><span class="badge bg-secondary"><?= e($r['jenjang']) ?></span></td>
                            <td class="text-end"><?= format_persen($r['persentase']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($prioritasSarana)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">Belum ada data.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">Prioritas Prasarana</div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr><th>#</th><th>Sekolah</th><th>Jenjang</th><th class="text-end">%</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($prioritasPrasarana as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($r['nama_sekolah']) ?></td>
                            <td><span class="badge bg-secondary"><?= e($r['jenjang']) ?></span></td>
                            <td class="text-end"><?= format_persen($r['persentase']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($prioritasPrasarana)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">Belum ada data.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php
$content = ob_get_clean();
layout('Laporan', $content);
