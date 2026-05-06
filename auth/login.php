<?php
require __DIR__ . '/../bootstrap.php';

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Validator;

if (Auth::check()) {
    redirect('dashboard/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = Validator::make($_POST, [
        'username' => 'required|min:3|max:50',
        'password' => 'required|min:6',
    ]);

    if (! $errors) {
        $user = Auth::attempt(trim((string) $_POST['username']), (string) $_POST['password']);
        if ($user) {
            Flash::clearOld();
            Flash::success('Selamat datang, ' . $user['nama'] . '!');
            $intended = $_SESSION['_intended'] ?? null;
            unset($_SESSION['_intended']);
            redirect($intended ?: 'dashboard/index.php');
        }
        $errors['username'] = 'Username atau password salah.';
    }

    Flash::withErrors($errors);
    Flash::withInput(['username' => $_POST['username'] ?? '']);
    Flash::error('Login gagal. Mohon periksa kembali kredensial Anda.');
    redirect('auth/login.php');
}

$flash = Flash::pull();
?>
<?php ob_start(); ?>

<?php if (! empty($flash['danger'])): ?>
    <div class="alert alert-danger small mb-3"><?= e($flash['danger']) ?></div>
<?php endif; ?>

<form action="<?= e(url('auth/login.php')) ?>" method="post" autocomplete="off" novalidate>
    <?= Csrf::field() ?>

    <div class="mb-3">
        <label for="username" class="form-label">Username</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-person"></i></span>
            <input type="text" class="form-control <?= errors('username') ? 'is-invalid' : '' ?>"
                   id="username" name="username" value="<?= e(old('username')) ?>"
                   placeholder="Masukkan username" required autofocus>
            <?php if ($e = errors('username')): ?>
                <div class="invalid-feedback"><?= e($e) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="mb-4">
        <label for="password" class="form-label">Password</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input type="password" class="form-control <?= errors('password') ? 'is-invalid' : '' ?>"
                   id="password" name="password" placeholder="Masukkan password" required>
            <?php if ($e = errors('password')): ?>
                <div class="invalid-feedback"><?= e($e) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
        <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
    </button>
</form>

<div class="text-center mt-4">
    <small class="text-muted">Demo akun tersedia di file <code>README.md</code></small>
</div>
<?php
Flash::clearOld();
$content = ob_get_clean();
echo view('layouts.auth', ['content' => $content, 'title' => 'Login'], '');
?>
