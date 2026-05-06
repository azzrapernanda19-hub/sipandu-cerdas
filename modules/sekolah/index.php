<?php
require __DIR__ . '/../../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;

Auth::requireLogin();

$role       = Auth::role();
$jenjangPim = Auth::pimpinanJenjang();
$canCreate  = Auth::isAdminUtama();

$where  = '1=1';
$params = [];

// Filter berdasarkan role
if ($role === 'operator') {
    $where .= ' AND s.id_sekolah = ?';
    $params[] = Auth::sekolahId();
} elseif ($jenjangPim) {
    $where .= ' AND s.jenjang = ?';
    $params[] = $jenjangPim;
}

// Filter dari query string
$qSearch    = trim((string) ($_GET['q'] ?? ''));
$qJenjang   = trim((string) ($_GET['jenjang'] ?? ''));
$qKecamatan = trim((string) ($_GET['kecamatan'] ?? ''));

if ($qSearch !== '') {
    $where .= ' AND (s.nama_sekolah LIKE ? OR s.npsn LIKE ?)';
    $params[] = '%' . $qSearch . '%';
    $params[] = '%' . $qSearch . '%';
}
if ($qJenjang !== '' && in_array($qJenjang, ['PAUD', 'SD', 'SMP'], true)) {
    $where .= ' AND s.jenjang = ?';
    $params[] = $qJenjang;
}
if ($qKecamatan !== '') {
    $where .= ' AND s.kecamatan = ?';
    $params[] = $qKecamatan;
}

$rows = Database::select(
    "SELECT s.*,
            (SELECT COUNT(*) FROM sarana    sa WHERE sa.id_sekolah = s.id_sekolah) AS jml_sarana,
            (SELECT COUNT(*) FROM prasarana pr WHERE pr.id_sekolah = s.id_sekolah) AS jml_prasarana
       FROM sekolah s
      WHERE {$where}
      ORDER BY s.nama_sekolah ASC",
    $params
);

$kecamatans = Database::select('SELECT DISTINCT kecamatan FROM sekolah WHERE kecamatan IS NOT NULL AND kecamatan <> "" ORDER BY kecamatan');

ob_start();
?>
<div class="d-flex flex-wrap align-items-center justify-content-between mb-3 gap-2">
    <h2 class="h5 mb-0">Data Sekolah</h2>
    <?php if ($canCreate): ?>
        <a href="<?= e(url('modules/sekolah/form.php')) ?>" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Tambah Sekolah
        </a>
    <?php endif; ?>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="get" class="row g-2">
            <div class="col-md-5">
                <input type="text" name="q" class="form-control" value="<?= e($qSearch) ?>" placeholder="Cari NPSN / nama sekolah...">
            </div>
            <div class="col-md-3">
                <select name="jenjang" class="form-select">
                    <option value="">Semua Jenjang</option>
                    <?php foreach (['PAUD', 'SD', 'SMP'] as $j): ?>
                        <?php if ($jenjangPim && $j !== $jenjangPim) continue; ?>
                        <option value="<?= $j ?>" <?= $qJenjang === $j ? 'selected' : '' ?>><?= $j ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select name="kecamatan" class="form-select">
                    <option value="">Semua Kecamatan</option>
                    <?php foreach ($kecamatans as $k): ?>
                        <option value="<?= e($k['kecamatan']) ?>" <?= $qKecamatan === $k['kecamatan'] ? 'selected' : '' ?>>
                            <?= e($k['kecamatan']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-1 d-grid">
                <button class="btn btn-primary"><i class="bi bi-funnel"></i></button>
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
                        <th>NPSN</th>
                        <th>Nama Sekolah</th>
                        <th>Jenjang</th>
                        <th>Status</th>
                        <th>Kecamatan</th>
                        <th class="text-end">Sarana</th>
                        <th class="text-end">Prasarana</th>
                        <th class="text-end" style="width:140px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="9" class="text-center text-muted py-4">Tidak ada data sekolah.</td></tr>
                <?php else: foreach ($rows as $i => $row): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><code><?= e($row['npsn']) ?></code></td>
                        <td class="fw-semibold"><?= e($row['nama_sekolah']) ?></td>
                        <td><span class="badge bg-primary-soft text-primary-soft"><?= e($row['jenjang']) ?></span></td>
                        <td><?= e($row['status']) ?></td>
                        <td><?= e($row['kecamatan']) ?></td>
                        <td class="text-end"><?= (int) $row['jml_sarana'] ?></td>
                        <td class="text-end"><?= (int) $row['jml_prasarana'] ?></td>
                        <td class="text-end">
                            <a href="<?= e(url('modules/sekolah/show.php?id=' . $row['id_sekolah'])) ?>" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-eye"></i>
                            </a>
                            <?php if ($canCreate): ?>
                                <a href="<?= e(url('modules/sekolah/form.php?id=' . $row['id_sekolah'])) ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="<?= e(url('modules/sekolah/delete.php')) ?>" method="post" class="d-inline" data-confirm="Hapus sekolah ini? Semua data sarpras &amp; pengajuan akan ikut terhapus.">
                                    <?= \App\Core\Csrf::field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $row['id_sekolah'] ?>">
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
layout('Data Sekolah', $content);
