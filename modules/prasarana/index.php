<?php
require __DIR__ . '/../../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;

Auth::requireLogin();

$role       = Auth::role();
$sekolahId  = Auth::sekolahId();
$jenjangPim = Auth::pimpinanJenjang();

$where  = '1=1';
$params = [];

if ($role === 'operator' && $sekolahId) {
    $where .= ' AND p.id_sekolah = ?';
    $params[] = $sekolahId;
} elseif ($jenjangPim) {
    $where .= ' AND sk.jenjang = ?';
    $params[] = $jenjangPim;
}

$qSekolah = (int) ($_GET['id_sekolah'] ?? 0);
$qKondisi = (string) ($_GET['kondisi']    ?? '');
if ($qSekolah > 0) { $where .= ' AND p.id_sekolah = ?'; $params[] = $qSekolah; }
if ($qKondisi !== '') { $where .= ' AND p.kondisi = ?'; $params[] = $qKondisi; }

$rows = Database::select(
    "SELECT p.*, sk.nama_sekolah, sk.jenjang, jx.nama_jenis
       FROM prasarana p
       JOIN sekolah sk ON sk.id_sekolah = p.id_sekolah
       JOIN jenis_prasarana jx ON jx.id_jenis_prasarana = p.id_jenis_prasarana
      WHERE {$where}
      ORDER BY p.persentase DESC, p.created_at DESC",
    $params
);

$sekolahFilterSql    = 'SELECT id_sekolah, nama_sekolah, jenjang FROM sekolah';
$sekolahFilterParams = [];
if ($jenjangPim) { $sekolahFilterSql .= ' WHERE jenjang = ?'; $sekolahFilterParams[] = $jenjangPim; }
$sekolahFilterSql .= ' ORDER BY nama_sekolah';
$sekolahList = Database::select($sekolahFilterSql, $sekolahFilterParams);

ob_start();
?>
<div class="d-flex flex-wrap align-items-center justify-content-between mb-3 gap-2">
    <h2 class="h5 mb-0">Data Prasarana</h2>
    <?php if (Auth::canWrite() && ! Auth::isAdminPimpinan()): ?>
        <a href="<?= e(url('modules/prasarana/form.php')) ?>" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Tambah Prasarana
        </a>
    <?php endif; ?>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="get" class="row g-2">
            <div class="col-md-5">
                <select name="id_sekolah" class="form-select">
                    <option value="">Semua Sekolah</option>
                    <?php foreach ($sekolahList as $s): ?>
                        <option value="<?= (int) $s['id_sekolah'] ?>" <?= $qSekolah === (int) $s['id_sekolah'] ? 'selected' : '' ?>>
                            [<?= e($s['jenjang']) ?>] <?= e($s['nama_sekolah']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <select name="kondisi" class="form-select">
                    <option value="">Semua Kondisi</option>
                    <?php foreach (config('app.kondisi') as $key => $info): ?>
                        <option value="<?= $key ?>" <?= $qKondisi === $key ? 'selected' : '' ?>>
                            <?= e($info['label']) ?> (<?= $info['persentase'] ?>%)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-grid">
                <button class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th style="width:48px">#</th>
                        <th>Foto</th>
                        <th>Nama Prasarana</th>
                        <th>Jenis</th>
                        <th>Sekolah</th>
                        <th class="text-end">Luas (m²)</th>
                        <th>Kondisi</th>
                        <th class="text-end">%</th>
                        <th class="text-end" style="width:200px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="9" class="text-center text-muted py-4">Belum ada data prasarana.</td></tr>
                <?php else: foreach ($rows as $i => $row): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td>
                            <img src="<?= e(upload_url($row['foto'])) ?>" alt="" style="width:48px;height:48px;object-fit:cover;border-radius:8px">
                        </td>
                        <td class="fw-semibold"><?= e($row['nama_prasarana']) ?></td>
                        <td><?= e($row['nama_jenis']) ?></td>
                        <td>
                            <span class="badge bg-secondary me-1"><?= e($row['jenjang']) ?></span>
                            <?= e($row['nama_sekolah']) ?>
                        </td>
                        <td class="text-end"><?= $row['luas'] !== null ? number_format((float) $row['luas'], 2, ',', '.') : '-' ?></td>
                        <td>
                            <span class="badge bg-<?= e(kondisi_badge($row['kondisi'])) ?>"><?= e(kondisi_label($row['kondisi'])) ?></span>
                        </td>
                        <td class="text-end fw-semibold"><?= format_persen($row['persentase']) ?></td>
                        <td class="text-end">
                            <?php
                            $canEdit   = Auth::isAdminUtama()
                                       || (Auth::isOperator() && (int) $row['id_sekolah'] === $sekolahId);
                            $canPengajuan = Auth::isOperator()
                                            && (int) $row['id_sekolah'] === $sekolahId
                                            && (int) $row['persentase'] >= (int) config('app.ambang_pengajuan');
                            ?>
                            <?php if ($canPengajuan): ?>
                                <a href="<?= e(url('modules/pengajuan/form.php?target_type=prasarana&target_id=' . $row['id_prasarana'])) ?>"
                                   class="btn btn-sm btn-warning" title="Ajukan Perbaikan">
                                    <i class="bi bi-send"></i> Ajukan
                                </a>
                            <?php endif; ?>
                            <?php if ($canEdit): ?>
                                <a href="<?= e(url('modules/prasarana/form.php?id=' . $row['id_prasarana'])) ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="<?= e(url('modules/prasarana/delete.php')) ?>" method="post" class="d-inline" data-confirm="Hapus data prasarana ini?">
                                    <?= \App\Core\Csrf::field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $row['id_prasarana'] ?>">
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php
$content = ob_get_clean();
layout('Data Prasarana', $content);
