<?php
require __DIR__ . '/../../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;

Auth::requireRole('admin_utama');

$qSearch = trim((string) ($_GET['q'] ?? ''));
$qAksi   = trim((string) ($_GET['aksi'] ?? ''));

$where = '1=1';
$params = [];
if ($qSearch !== '') {
    $where .= ' AND (l.deskripsi LIKE ? OR u.username LIKE ? OR u.nama LIKE ?)';
    $params[] = '%' . $qSearch . '%';
    $params[] = '%' . $qSearch . '%';
    $params[] = '%' . $qSearch . '%';
}
if ($qAksi !== '') {
    $where .= ' AND l.aksi = ?';
    $params[] = $qAksi;
}

$rows = Database::select(
    "SELECT l.*, u.nama AS nama_user, u.username
       FROM log_aktivitas l
       LEFT JOIN users u ON u.id_user = l.id_user
      WHERE {$where}
      ORDER BY l.created_at DESC
      LIMIT 500",
    $params
);

$aksiList = Database::select('SELECT DISTINCT aksi FROM log_aktivitas ORDER BY aksi');

ob_start();
?>
<div class="d-flex align-items-center justify-content-between mb-3">
    <h2 class="h5 mb-0">Log Aktivitas Sistem</h2>
    <small class="text-muted">Menampilkan 500 log terakhir</small>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="get" class="row g-2">
            <div class="col-md-6">
                <input type="text" name="q" class="form-control" value="<?= e($qSearch) ?>" placeholder="Cari user / deskripsi...">
            </div>
            <div class="col-md-4">
                <select name="aksi" class="form-select">
                    <option value="">Semua Aksi</option>
                    <?php foreach ($aksiList as $a): ?>
                        <option value="<?= e($a['aksi']) ?>" <?= $qAksi === $a['aksi'] ? 'selected' : '' ?>><?= e($a['aksi']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-grid">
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
                        <th>Waktu</th>
                        <th>User</th>
                        <th>Aksi</th>
                        <th>Deskripsi</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $i => $r): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= e(format_tanggal($r['created_at'])) ?></td>
                        <td><?= e($r['nama_user'] ?? '(deleted)') ?> <small class="text-muted">@<?= e($r['username'] ?? '-') ?></small></td>
                        <td><span class="badge bg-secondary"><?= e($r['aksi']) ?></span></td>
                        <td><?= e($r['deskripsi']) ?></td>
                        <td><code><?= e($r['ip_address']) ?></code></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada aktivitas tercatat.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php
$content = ob_get_clean();
layout('Log Aktivitas', $content);
