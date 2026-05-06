<?php
use App\Core\Auth;
$user = Auth::user();
?>
<nav class="app-navbar">
    <button class="btn btn-link btn-sidebar-toggle d-lg-none" type="button" data-toggle-sidebar>
        <i class="bi bi-list"></i>
    </button>

    <div class="app-navbar-title">
        <h1 class="h6 mb-0 fw-semibold"><?= e($title ?? 'Dashboard') ?></h1>
        <?php if (! empty($breadcrumb)): ?>
            <small class="text-muted"><?= e($breadcrumb) ?></small>
        <?php endif; ?>
    </div>

    <div class="ms-auto d-flex align-items-center gap-3">
        <div class="dropdown">
            <button class="btn btn-link app-user-btn dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                <span class="user-avatar"><?= e(strtoupper(mb_substr($user['nama'] ?? 'U', 0, 1))) ?></span>
                <span class="d-none d-md-block text-start">
                    <span class="d-block small fw-semibold text-dark"><?= e($user['nama'] ?? '-') ?></span>
                    <span class="d-block small text-muted"><?= e(role_label($user['role'] ?? null)) ?></span>
                </span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow">
                <li><span class="dropdown-item-text small text-muted">Login sebagai</span></li>
                <li><span class="dropdown-item-text fw-semibold"><?= e($user['username'] ?? '-') ?></span></li>
                <?php if (! empty($user['nama_sekolah'])): ?>
                    <li><span class="dropdown-item-text small text-muted">Sekolah</span></li>
                    <li><span class="dropdown-item-text"><?= e($user['nama_sekolah']) ?></span></li>
                <?php endif; ?>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form action="<?= e(url('auth/logout.php')) ?>" method="post" class="m-0">
                        <?= \App\Core\Csrf::field() ?>
                        <button type="submit" class="dropdown-item text-danger">
                            <i class="bi bi-box-arrow-right me-2"></i>Logout
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</nav>
