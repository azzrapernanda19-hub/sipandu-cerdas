<?php
require __DIR__ . '/../../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;

Auth::requireRole('admin_utama');

$rows = Database::select(
    'SELECT jp.*, COUNT(p.id_prasarana) AS jumlah_pakai
       FROM jenis_prasarana jp
       LEFT JOIN prasarana p ON p.id_jenis_prasarana = jp.id_jenis_prasarana
       GROUP BY jp.id_jenis_prasarana
       ORDER BY jp.nama_jenis ASC'
);

ob_start();
?>
<div class="d-flex align-items-center justify-content-between mb-3">
    <h2 class="h5 mb-0">Master Jenis Prasarana</h2>
    <a href="<?= e(url('modules/jenis_prasarana/form.php')) ?>" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Tambah Jenis Prasarana
    </a>
</div>

<div class="card">
    <div class="card-body">
        <table class="table table-hover datatable">
            <thead>
                <tr>
                    <th style="width:48px">#</th>
                    <th>Nama Jenis</th>
                    <th>Keterangan</th>
                    <th class="text-end">Dipakai</th>
                    <th class="text-end" style="width:160px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $i => $row): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td class="fw-semibold"><?= e($row['nama_jenis']) ?></td>
                    <td><?= e($row['keterangan']) ?></td>
                    <td class="text-end"><?= (int) $row['jumlah_pakai'] ?></td>
                    <td class="text-end">
                        <a href="<?= e(url('modules/jenis_prasarana/form.php?id=' . $row['id_jenis_prasarana'])) ?>" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <form action="<?= e(url('modules/jenis_prasarana/delete.php')) ?>" method="post" class="d-inline" data-confirm="Hapus jenis prasarana ini?">
                            <?= \App\Core\Csrf::field() ?>
                            <input type="hidden" name="id" value="<?= (int) $row['id_jenis_prasarana'] ?>">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
$content = ob_get_clean();
layout('Jenis Prasarana', $content);
