<?php
require __DIR__ . '/../../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;

Auth::requireLogin();

$role       = Auth::role();
$sekolahId  = Auth::sekolahId();
$jenjangPim = Auth::pimpinanJenjang();

$where = '1=1';
$params = [];

if ($role === 'operator' && $sekolahId) {
    $where .= ' AND p.id_sekolah = ?';
    $params[] = $sekolahId;
} elseif ($jenjangPim) {
    $where .= ' AND s.jenjang = ?';
    $params[] = $jenjangPim;
}

$qStatus = $_GET['status'] ?? '';
if ($qStatus !== '' && in_array((int) $qStatus, [0, 1, 2, 3, 4], true)) {
    $where .= ' AND p.status = ?';
    $params[] = (int) $qStatus;
}

$rows = Database::select(
    "SELECT p.*, s.nama_sekolah, s.jenjang, u.nama AS nama_pengaju
       FROM pengajuan p
       JOIN sekolah s ON s.id_sekolah = p.id_sekolah
       JOIN users u   ON u.id_user    = p.id_user
      WHERE {$where}
      ORDER BY p.created_at DESC",
    $params
);

$statusList = config('app.status_pengajuan');

ob_start();
?>
<div class="d-flex flex-wrap align-items-center justify-content-between mb-3 gap-2">
    <h2 class="h5 mb-0">Pengajuan Perbaikan</h2>
    <?php if (Auth::isOperator()): ?>
        <a href="<?= e(url('modules/pengajuan/form.php')) ?>" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Buat Pengajuan
        </a>
    <?php endif; ?>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="get" class="row g-2">
            <div class="col-md-4">
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <?php foreach ($statusList as $key => $info): ?>
                        <option value="<?= $key ?>" <?= (string) $qStatus === (string) $key ? 'selected' : '' ?>>
                            <?= e($info['label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-grid">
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
                        <th>Tanggal</th>
                        <th>Sekolah</th>
                        <th>Judul</th>
                        <th>Target</th>
                        <th>Pengaju</th>
                        <th>Status</th>
                        <th class="text-end" style="width:120px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada pengajuan.</td></tr>
                <?php else: foreach ($rows as $i => $row): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= e(format_tanggal($row['created_at'])) ?></td>
                        <td>
                            <span class="badge bg-secondary me-1"><?= e($row['jenjang']) ?></span>
                            <?= e($row['nama_sekolah']) ?>
                        </td>
                        <td class="fw-semibold"><?= e($row['judul']) ?></td>
                        <td><span class="badge bg-primary-soft text-primary-soft text-uppercase"><?= e($row['target_type']) ?></span></td>
                        <td><?= e($row['nama_pengaju']) ?></td>
                        <td><span class="badge bg-<?= e(status_pengajuan_badge((int) $row['status'])) ?>"><?= e(status_pengajuan_label((int) $row['status'])) ?></span></td>
                        <td class="text-end">
                            <a href="<?= e(url('modules/pengajuan/show.php?id=' . $row['id_pengajuan'])) ?>" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-eye me-1"></i> Detail
                            </a>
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
layout('Pengajuan Perbaikan', $content);
