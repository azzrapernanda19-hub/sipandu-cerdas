<?php
use App\Core\Auth;

$role = Auth::role();
$current = $_SERVER['REQUEST_URI'] ?? '';

$is = function (string $needle) use ($current): string {
    return str_contains($current, $needle) ? 'active' : '';
};

// Daftar menu per role
$menus = [];

// Dashboard - semua role
$menus[] = ['label' => 'Dashboard', 'icon' => 'bi-speedometer2', 'url' => 'dashboard/index.php', 'match' => 'dashboard/'];

// Master data
if (in_array($role, ['admin_utama', 'admin_paud', 'admin_sd', 'admin_smp', 'kepala_dinas'], true)) {
    $menus[] = ['label' => 'Data Sekolah', 'icon' => 'bi-buildings', 'url' => 'modules/sekolah/index.php', 'match' => 'modules/sekolah'];
}
if ($role === 'admin_utama') {
    $menus[] = ['label' => 'User Management', 'icon' => 'bi-people', 'url' => 'modules/user/index.php', 'match' => 'modules/user'];
    $menus[] = ['label' => 'Jenis Sarana', 'icon' => 'bi-box', 'url' => 'modules/jenis_sarana/index.php', 'match' => 'modules/jenis_sarana'];
    $menus[] = ['label' => 'Jenis Prasarana', 'icon' => 'bi-house-gear', 'url' => 'modules/jenis_prasarana/index.php', 'match' => 'modules/jenis_prasarana'];
}

// Operasional
$menus[] = ['label' => 'Sarana', 'icon' => 'bi-pc-display', 'url' => 'modules/sarana/index.php', 'match' => 'modules/sarana'];
$menus[] = ['label' => 'Prasarana', 'icon' => 'bi-house', 'url' => 'modules/prasarana/index.php', 'match' => 'modules/prasarana'];
$menus[] = ['label' => 'Pengajuan', 'icon' => 'bi-file-earmark-text', 'url' => 'modules/pengajuan/index.php', 'match' => 'modules/pengajuan'];

// Laporan & Log
if (in_array($role, ['admin_utama', 'admin_paud', 'admin_sd', 'admin_smp', 'kepala_dinas'], true)) {
    $menus[] = ['label' => 'Laporan', 'icon' => 'bi-bar-chart', 'url' => 'modules/laporan/index.php', 'match' => 'modules/laporan'];
}
if ($role === 'admin_utama') {
    $menus[] = ['label' => 'Log Aktivitas', 'icon' => 'bi-journal-text', 'url' => 'modules/log_aktivitas/index.php', 'match' => 'modules/log_aktivitas'];
}
?>
<aside class="app-sidebar" id="appSidebar">
    <div class="app-sidebar-brand">
        <span class="brand-logo"><i class="bi bi-buildings-fill"></i></span>
        <div class="brand-text">
            <span class="brand-title">SIPANDU CERDAS</span>
            <span class="brand-subtitle">Diknas Langkat</span>
        </div>
    </div>

    <nav class="app-sidebar-nav">
        <ul class="nav flex-column">
            <?php foreach ($menus as $m): ?>
                <li class="nav-item">
                    <a class="nav-link <?= str_contains($current, $m['match']) ? 'active' : '' ?>" href="<?= e(url($m['url'])) ?>">
                        <i class="bi <?= e($m['icon']) ?>"></i>
                        <span><?= e($m['label']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <div class="app-sidebar-footer">
        <small class="text-white-50 d-block px-3 pb-2">v1.0 &middot; <?= e(role_label($role)) ?></small>
    </div>
</aside>
