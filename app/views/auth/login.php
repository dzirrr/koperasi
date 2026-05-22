<div class="auth-page">
    <div class="auth-card">
        <div class="auth-brand">
            <span class="brand-mark">K</span>
            <div>
                <h2><?= e(APP_NAME); ?></h2>
                <p><?= e(APP_FULL_NAME); ?></p>
            </div>
        </div>

        <?php $authFlash = get_flash('auth'); ?>
        <?php if ($authFlash): ?>
            <div class="alert alert-<?= e($authFlash['type']); ?> alert-dismissible fade show" role="alert">
                <?= e($authFlash['message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= base_url('index.php?action=login'); ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()); ?>">
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control" id="email" name="email" placeholder="admin@kopdoskar.local" required>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan password" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">
                <i class="bi bi-box-arrow-in-right"></i>
                Masuk
            </button>
        </form>

        <div class="demo-accounts">
            <p>Akun demo</p>
            <span>Admin: admin@kopdoskar.local / admin123</span>
            <span>Petugas: petugas@kopdoskar.local / petugas123</span>
            <span>Anggota: anggota@kopdoskar.local / anggota123</span>
        </div>
    </div>
</div>
