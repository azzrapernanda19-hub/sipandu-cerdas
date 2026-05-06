<?php
require __DIR__ . '/../bootstrap.php';

use App\Core\Auth;
use App\Core\Database;

Auth::requireLogin();

$user        = Auth::user();
$role        = Auth::role();
$sekolahId   = Auth::sekolahId();
$jenjangPim  = Auth::pimpinanJenjang(); // PAUD/SD/SMP atau null

// =====================================================================
// Bangun klausa filter berdasarkan role.
// =====================================================================
$schoolFilter = '';
$schoolParams = [];

if ($role === 'operator' && $sekolahId) {
    $schoolFilter = ' AND s.id_sekolah = ?';
    $schoolParams[] = $sekolahId;
} elseif ($jenjangPim) {
    $schoolFilter = ' AND s.jenjang = ?';
    $schoolParams[] = $jenjangPim;
}

// =====================================================================
// Statistik utama
// =====================================================================
$stat = [];

$stat['sekolah'] = (int) Database::scalar(
    'SELECT COUNT(*) FROM sekolah s WHERE 1=1' . $schoolFilter,
    $schoolParams
);

$stat['sarana'] = (int) Database::scalar(
    'SELECT COALESCE(SUM(sa.jumlah),0)
       FROM sarana sa
       JOIN sekolah s ON s.id_sekolah = sa.id_sekolah
      WHERE 1=1' . $schoolFilter,
    $schoolParams
);

$stat['prasarana'] = (int) Database::scalar(
    'SELECT COUNT(*)
       FROM prasarana p
       JOIN sekolah s ON s.id_sekolah = p.id_sekolah
      WHERE 1=1' . $schoolFilter,
    $schoolParams
);

$stat['pengajuan'] = (int) Database::scalar(
    'SELECT COUNT(*)
       FROM pengajuan pj
       JOIN sekolah s ON s.id_sekolah = pj.id_sekolah
      WHERE 1=1' . $schoolFilter,
    $schoolParams
);

// =====================================================================
// Grafik kondisi sarpras (sarana + prasarana digabung)
// =====================================================================
$kondisiSarana = Database::select(
    "SELECT sa.kondisi, COUNT(*) AS total
       FROM sarana sa
       JOIN sekolah s ON s.id_sekolah = sa.id_sekolah
      WHERE 1=1" . $schoolFilter . "
      GROUP BY sa.kondisi",
    $schoolParams
);

$kondisiPrasarana = Database::select(
    "SELECT p.kondisi, COUNT(*) AS total
       FROM prasarana p
       JOIN sekolah s ON s.id_sekolah = p.id_sekolah
      WHERE 1=1" . $schoolFilter . "
      GROUP BY p.kondisi",
    $schoolParams
);

$kondisiAgg = ['baik' => 0, 'rusak_ringan' => 0, 'rusak_sedang' => 0, 'rusak_berat' => 0];
foreach (array_merge($kondisiSarana, $kondisiPrasarana) as $row) {
    $kondisiAgg[$row['kondisi']] = ($kondisiAgg[$row['kondisi']] ?? 0) + (int) $row['total'];
}

// =====================================================================
// Top 10 Prioritas SARANA  (rata-rata persentase per sekolah)
// =====================================================================
$prioritasSarana = Database::select(
    "SELECT s.nama_sekolah, s.jenjang,
            COUNT(*) AS total_item,
            ROUND(AVG(sa.persentase), 0) AS persentase
       FROM sarana sa
       JOIN sekolah s ON s.id_sekolah = sa.id_sekolah
      WHERE 1=1" . $schoolFilter . "
      GROUP BY s.id_sekolah, s.nama_sekolah, s.jenjang
      ORDER BY persentase DESC, total_item DESC
      LIMIT 10",
    $schoolParams
);

// =====================================================================
// Top 10 Prioritas PRASARANA
// =====================================================================
$prioritasPrasarana = Database::select(
    "SELECT s.nama_sekolah, s.jenjang,
            COUNT(*) AS total_item,
            ROUND(AVG(p.persentase), 0) AS persentase
       FROM prasarana p
       JOIN sekolah s ON s.id_sekolah = p.id_sekolah
      WHERE 1=1" . $schoolFilter . "
      GROUP BY s.id_sekolah, s.nama_sekolah, s.jenjang
      ORDER BY persentase DESC, total_item DESC
      LIMIT 10",
    $schoolParams
);

// =====================================================================
// Status pengajuan (untuk admin & kepala)
// =====================================================================
$statusPengajuan = Database::select(
    "SELECT pj.status, COUNT(*) AS total
       FROM pengajuan pj
       JOIN sekolah s ON s.id_sekolah = pj.id_sekolah
      WHERE 1=1" . $schoolFilter . "
      GROUP BY pj.status",
    $schoolParams
);
$statusMap = [];
foreach ($statusPengajuan as $row) {
    $statusMap[(int) $row['status']] = (int) $row['total'];
}

ob_start();
?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon bg-primary-soft"><i class="bi bi-buildings"></i></div>
            <div>
                <div class="label">Jumlah Sekolah</div>
                <div class="value"><?= number_format($stat['sekolah'], 0, ',', '.') ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon bg-success-soft"><i class="bi bi-pc-display"></i></div>
            <div>
                <div class="label">Total Sarana</div>
                <div class="value"><?= number_format($stat['sarana'], 0, ',', '.') ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon bg-warning-soft"><i class="bi bi-house-gear"></i></div>
            <div>
                <div class="label">Total Prasarana</div>
                <div class="value"><?= number_format($stat['prasarana'], 0, ',', '.') ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon bg-danger-soft"><i class="bi bi-file-earmark-text"></i></div>
            <div>
                <div class="label">Total Pengajuan</div>
                <div class="value"><?= number_format($stat['pengajuan'], 0, ',', '.') ?></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header">Kondisi Sarpras</div>
            <div class="card-body">
                <canvas id="chartKondisi" height="240"></canvas>
                <div class="mt-3 small text-muted text-center">
                    Total item: <?= array_sum($kondisiAgg) ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header">Status Pengajuan</div>
            <div class="card-body">
                <canvas id="chartPengajuan" height="240"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-pc-display me-1"></i> Top 10 Prioritas Sarana</span>
                <span class="badge bg-primary-soft text-primary-soft">Persentase Kerusakan</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th style="width:48px">#</th>
                            <th>Sekolah</th>
                            <th>Jenjang</th>
                            <th class="text-end">Item</th>
                            <th class="text-end">Persentase</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($prioritasSarana)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data sarana.</td></tr>
                    <?php else: foreach ($prioritasSarana as $i => $row): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($row['nama_sekolah']) ?></td>
                            <td><span class="badge bg-secondary"><?= e($row['jenjang']) ?></span></td>
                            <td class="text-end"><?= (int) $row['total_item'] ?></td>
                            <td class="text-end fw-semibold"><?= format_persen($row['persentase']) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-house-gear me-1"></i> Top 10 Prioritas Prasarana</span>
                <span class="badge bg-primary-soft text-primary-soft">Persentase Kerusakan</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th style="width:48px">#</th>
                            <th>Sekolah</th>
                            <th>Jenjang</th>
                            <th class="text-end">Item</th>
                            <th class="text-end">Persentase</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($prioritasPrasarana)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data prasarana.</td></tr>
                    <?php else: foreach ($prioritasPrasarana as $i => $row): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($row['nama_sekolah']) ?></td>
                            <td><span class="badge bg-secondary"><?= e($row['jenjang']) ?></span></td>
                            <td class="text-end"><?= (int) $row['total_item'] ?></td>
                            <td class="text-end fw-semibold"><?= format_persen($row['persentase']) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();

$kondisiData = json_encode([
    'labels' => ['Baik', 'Rusak Ringan', 'Rusak Sedang', 'Rusak Berat'],
    'data'   => [
        $kondisiAgg['baik']         ?? 0,
        $kondisiAgg['rusak_ringan'] ?? 0,
        $kondisiAgg['rusak_sedang'] ?? 0,
        $kondisiAgg['rusak_berat']  ?? 0,
    ],
]);

$statusData = json_encode([
    'labels' => array_map(fn($s) => $s['label'], config('app.status_pengajuan')),
    'data'   => array_map(fn($k) => $statusMap[$k] ?? 0, array_keys(config('app.status_pengajuan'))),
]);

$scripts = "<script>
(function () {
    const kondisi = {$kondisiData};
    const status  = {$statusData};

    const elKondisi = document.getElementById('chartKondisi');
    if (elKondisi) {
        new Chart(elKondisi, {
            type: 'doughnut',
            data: {
                labels: kondisi.labels,
                datasets: [{
                    data: kondisi.data,
                    backgroundColor: ['#10b981', '#3b82f6', '#f59e0b', '#ef4444'],
                    borderWidth: 0,
                }]
            },
            options: { plugins: { legend: { position: 'bottom' } }, cutout: '62%' }
        });
    }

    const elPengajuan = document.getElementById('chartPengajuan');
    if (elPengajuan) {
        new Chart(elPengajuan, {
            type: 'bar',
            data: {
                labels: status.labels,
                datasets: [{
                    label: 'Jumlah Pengajuan',
                    data: status.data,
                    backgroundColor: '#2563eb',
                    borderRadius: 6,
                }]
            },
            options: {
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }
})();
</script>";

layout('Dashboard', $content, 'layouts.app', ['scripts' => $scripts]);

