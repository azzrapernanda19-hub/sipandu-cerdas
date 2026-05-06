<?php
require __DIR__ . '/../../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;

Auth::requireRole('admin_utama');

$rows = Database::select(
    'SELECT u.*, s.nama_sekolah
       FROM users u
       LEFT JOIN sekolah s ON s.id_sekolah = u.id_sekolah
       ORDER BY u.is_active DESC, u.role ASC, u.nama ASC'
);

$roles = config('app.roles');

ob_start();
?>
<div class="d-flex align-items-center justify-content-between mb-3">
    <h2 class="h5 mb-0">User Management</h2>
    <a href="<?= e(url('modules/user/form.php')) ?>" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Tambah User
    </a>
</div>

<div class="card">
    <div class="card-body">
        <table class="table table-hover datatable">
            <thead>
                <tr>
                    <th style="width:48px">#</th>
                    <th>Nama</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Sekolah</th>
                    <th class="text-center">Status</th>
                    <th class="text-end" style="width:160px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $i => $row): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td class="fw-semibold"><?= e($row['nama']) ?></td>
                    <td><code><?= e($row['username']) ?></code></td>
                    <td><?= e($row['email']) ?></td>
                    <td><span class="badge bg-secondary"><?= e($roles[$row['role']] ?? $row['role']) ?></span></td>
                    <td><?= e($row['nama_sekolah'] ?? '-') ?></td>
                    <td class="text-center">
                        <?php if ((int) $row['is_active']): ?>
                            <span class="badge bg-success">Aktif</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Nonaktif</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end">
                        <a href="<?= e(url('modules/user/form.php?id=' . $row['id_user'])) ?>" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <?php if ((int) $row['id_user'] !== Auth::id()): ?>
                            <form action="<?= e(url('modules/user/delete.php')) ?>" method="post" class="d-inline" data-confirm="Hapus user ini?">
                                <?= \App\Core\Csrf::field() ?>
                                <input type="hidden" name="id" value="<?= (int) $row['id_user'] ?>">
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
$content = ob_get_clean();
layout('User Management', $content);
