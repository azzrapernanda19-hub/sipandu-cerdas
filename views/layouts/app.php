<?php
/** @var string $content */
use App\Core\Auth;
$user = Auth::user();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="<?= e(\App\Core\Csrf::token()) ?>">
    <title><?= e($title ?? 'Dashboard') ?> &middot; SIPANDU CERDAS</title>
    <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>
<div class="app-shell">
    <?php require base_path('views/partials/sidebar.php'); ?>

    <div class="app-main">
        <?php require base_path('views/partials/navbar.php'); ?>

        <main class="container-fluid py-4">
            <?php require base_path('views/partials/flash.php'); ?>
            <?= $content ?>
        </main>

        <footer class="app-footer text-center text-muted small py-3">
            &copy; <?= date('Y') ?> Dinas Pendidikan Kabupaten Langkat &mdash; SIPANDU CERDAS
        </footer>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php if (! empty($scripts)) echo $scripts; ?>
</body>
</html>
