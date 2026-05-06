<?php /** @var string $content */ ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?= e($title ?? 'Login') ?> &middot; SIPANDU CERDAS</title>
    <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="auth-body">
    <div class="auth-wrapper">
        <div class="auth-card shadow-lg">
            <div class="auth-brand">
                <div class="auth-logo">
                    <i class="bi bi-buildings-fill"></i>
                </div>
                <h1 class="h4 mb-1">SIPANDU CERDAS</h1>
                <p class="text-muted mb-0 small">Sistem Pembangunan Terpadu &amp; Digital<br>Sarana Pendidikan &mdash; Diknas Langkat</p>
            </div>
            <?= $content ?>
        </div>
        <p class="text-center text-muted small mt-3 mb-0">&copy; <?= date('Y') ?> Dinas Pendidikan Kabupaten Langkat</p>
    </div>
</body>
</html>
