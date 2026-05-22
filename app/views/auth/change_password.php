<?php

declare(strict_types=1);

$passwordFlash = get_flash('password');
$errors = password_form_errors();
?>
<div class="dashboard-header">
    <div>
        <h2>Ubah Password</h2>
        <p>Perbarui password akun login Anda secara berkala.</p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= route_url('dashboard'); ?>">
        <i class="bi bi-arrow-left"></i>
        Kembali
    </a>
</div>

<?php if ($passwordFlash): ?>
    <div class="alert alert-<?= e($passwordFlash['type']); ?> alert-dismissible fade show" role="alert">
        <?= e($passwordFlash['message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-12 col-xl-6">
        <div class="panel">
            <form method="post" action="<?= base_url('index.php?action=password-update'); ?>" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()); ?>">

                <div class="mb-3">
                    <label class="form-label" for="current_password">Password Lama</label>
                    <input type="password" class="form-control <?= isset($errors['current_password']) ? 'is-invalid' : ''; ?>" id="current_password" name="current_password" required>
                    <?php if (isset($errors['current_password'])): ?>
                        <div class="invalid-feedback"><?= e($errors['current_password']); ?></div>
                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="new_password">Password Baru</label>
                    <input type="password" class="form-control <?= isset($errors['new_password']) ? 'is-invalid' : ''; ?>" id="new_password" name="new_password" required>
                    <div class="form-text">Gunakan minimal 8 karakter.</div>
                    <?php if (isset($errors['new_password'])): ?>
                        <div class="invalid-feedback"><?= e($errors['new_password']); ?></div>
                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="new_password_confirmation">Konfirmasi Password Baru</label>
                    <input type="password" class="form-control <?= isset($errors['new_password_confirmation']) ? 'is-invalid' : ''; ?>" id="new_password_confirmation" name="new_password_confirmation" required>
                    <?php if (isset($errors['new_password_confirmation'])): ?>
                        <div class="invalid-feedback"><?= e($errors['new_password_confirmation']); ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-actions">
                    <button class="btn btn-primary" type="submit">
                        <i class="bi bi-shield-lock"></i>
                        Simpan Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
