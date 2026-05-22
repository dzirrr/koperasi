<?php

declare(strict_types=1);

$formState = pull_member_form_state();
$member = $memberData['member'] ?? [];
$errors = $formState['errors'];
$old = $formState['old'];
$isEdit = !empty($member['id']);

function member_field(array $member, array $old, string $key): string
{
    return (string) ($old[$key] ?? $member[$key] ?? '');
}
?>
<div class="dashboard-header">
    <div>
        <h2><?= $isEdit ? 'Edit Anggota' : 'Tambah Anggota'; ?></h2>
        <p><?= $isEdit ? 'Perbarui data profil anggota.' : 'Tambahkan anggota baru dengan nomor otomatis.'; ?></p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= route_url('anggota'); ?>">
        <i class="bi bi-arrow-left"></i>
        Kembali
    </a>
</div>

<div class="panel">
    <?php if (!empty($errors['general'])): ?>
        <div class="alert alert-danger"><?= e($errors['general']); ?></div>
    <?php endif; ?>

    <form method="post" action="<?= route_url('anggota', ['action' => $isEdit ? 'anggota-update' : 'anggota-store', 'id' => $member['id'] ?? null]); ?>" class="member-form" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()); ?>">

        <div class="row g-3">
            <div class="col-12">
                <div class="photo-upload">
                    <?php if (!empty($member['photo'])): ?>
                        <img src="<?= e(member_photo_url($member['photo'])); ?>" alt="Foto <?= e($member['name']); ?>">
                    <?php else: ?>
                        <span><?= e(strtoupper(substr(member_field($member, $old, 'name') ?: 'A', 0, 1))); ?></span>
                    <?php endif; ?>
                    <div class="flex-grow-1">
                        <label class="form-label" for="photo">Foto Anggota</label>
                        <input type="file" class="form-control <?= isset($errors['photo']) ? 'is-invalid' : ''; ?>" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
                        <div class="form-text">Format JPG, PNG, atau WEBP. Maksimal 2 MB.</div>
                        <?php if (isset($errors['photo'])): ?>
                            <div class="invalid-feedback d-block"><?= e($errors['photo']); ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label" for="member_number">Nomor Anggota</label>
                <input type="text" class="form-control" id="member_number" value="<?= e($member['member_number'] ?? generate_member_number()); ?>" disabled>
                <div class="form-text">Nomor dibuat otomatis oleh sistem.</div>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label" for="joined_date">Tanggal Bergabung</label>
                <input type="date" class="form-control <?= isset($errors['joined_date']) ? 'is-invalid' : ''; ?>" id="joined_date" name="joined_date" value="<?= e(member_field($member, $old, 'joined_date')); ?>" required>
                <?php if (isset($errors['joined_date'])): ?>
                    <div class="invalid-feedback"><?= e($errors['joined_date']); ?></div>
                <?php endif; ?>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label" for="name">Nama</label>
                <input type="text" class="form-control <?= isset($errors['name']) ? 'is-invalid' : ''; ?>" id="name" name="name" value="<?= e(member_field($member, $old, 'name')); ?>" required>
                <?php if (isset($errors['name'])): ?>
                    <div class="invalid-feedback"><?= e($errors['name']); ?></div>
                <?php endif; ?>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label" for="identity_number">NIP/NIK</label>
                <input type="text" class="form-control <?= isset($errors['identity_number']) ? 'is-invalid' : ''; ?>" id="identity_number" name="identity_number" value="<?= e(member_field($member, $old, 'identity_number')); ?>" required>
                <?php if (isset($errors['identity_number'])): ?>
                    <div class="invalid-feedback"><?= e($errors['identity_number']); ?></div>
                <?php endif; ?>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label" for="position">Jabatan</label>
                <input type="text" class="form-control" id="position" name="position" value="<?= e(member_field($member, $old, 'position')); ?>">
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label" for="phone">Nomor HP</label>
                <input type="text" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : ''; ?>" id="phone" name="phone" value="<?= e(member_field($member, $old, 'phone')); ?>">
                <?php if (isset($errors['phone'])): ?>
                    <div class="invalid-feedback"><?= e($errors['phone']); ?></div>
                <?php endif; ?>
            </div>
            <div class="col-12">
                <div class="form-section-title">Akun Login Anggota</div>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label" for="email">Email Login</label>
                <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : ''; ?>" id="email" name="email" value="<?= e(member_field($member, $old, 'email')); ?>" required>
                <?php if (isset($errors['email'])): ?>
                    <div class="invalid-feedback"><?= e($errors['email']); ?></div>
                <?php endif; ?>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label" for="password"><?= $isEdit ? 'Reset Password' : 'Password Awal'; ?></label>
                <input type="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : ''; ?>" id="password" name="password" autocomplete="new-password" <?= $isEdit ? '' : 'required'; ?>>
                <div class="form-text"><?= $isEdit ? 'Kosongkan jika password tidak diubah.' : 'Minimal 8 karakter. Anggota bisa mengganti setelah login.'; ?></div>
                <?php if (isset($errors['password'])): ?>
                    <div class="invalid-feedback"><?= e($errors['password']); ?></div>
                <?php endif; ?>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label" for="password_confirmation">Konfirmasi Password</label>
                <input type="password" class="form-control <?= isset($errors['password_confirmation']) ? 'is-invalid' : ''; ?>" id="password_confirmation" name="password_confirmation" autocomplete="new-password" <?= $isEdit ? '' : 'required'; ?>>
                <?php if (isset($errors['password_confirmation'])): ?>
                    <div class="invalid-feedback"><?= e($errors['password_confirmation']); ?></div>
                <?php endif; ?>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label" for="status">Status</label>
                <?php $selectedStatus = member_field($member, $old, 'status'); ?>
                <select class="form-select <?= isset($errors['status']) ? 'is-invalid' : ''; ?>" id="status" name="status">
                    <option value="active" <?= $selectedStatus === 'active' ? 'selected' : ''; ?>>Aktif</option>
                    <option value="inactive" <?= $selectedStatus === 'inactive' ? 'selected' : ''; ?>>Tidak Aktif</option>
                    <option value="suspended" <?= $selectedStatus === 'suspended' ? 'selected' : ''; ?>>Ditangguhkan</option>
                </select>
                <?php if (isset($errors['status'])): ?>
                    <div class="invalid-feedback"><?= e($errors['status']); ?></div>
                <?php endif; ?>
            </div>
            <div class="col-12">
                <label class="form-label" for="address">Alamat</label>
                <textarea class="form-control" id="address" name="address" rows="4"><?= e(member_field($member, $old, 'address')); ?></textarea>
            </div>
        </div>

        <div class="form-actions">
            <a class="btn btn-light" href="<?= route_url('anggota'); ?>">Batal</a>
            <button class="btn btn-primary" type="submit">
                <i class="bi bi-save"></i>
                Simpan
            </button>
        </div>
    </form>
</div>
