<nav class="topbar">
    <button class="btn btn-light d-lg-none" type="button" data-sidebar-toggle aria-label="Buka menu">
        <i class="bi bi-list"></i>
    </button>

    <div>
        <p class="topbar-label mb-0">Sistem Informasi Koperasi</p>
        <h1 class="topbar-title mb-0"><?= e($title ?? APP_NAME); ?></h1>
    </div>

    <?php $user = current_user(); ?>
    <div class="topbar-actions">
        <?php if ($user): ?>
            <div class="user-chip">
                <span class="user-avatar"><?= e(strtoupper(substr($user['name'], 0, 1))); ?></span>
                <span>
                    <strong><?= e($user['name']); ?></strong>
                    <small><?= e(ucfirst($user['role_name'])); ?></small>
                </span>
            </div>
            <a class="btn btn-outline-primary btn-sm" href="<?= route_url('password'); ?>">
                <i class="bi bi-shield-lock"></i>
                <span>Password</span>
            </a>
            <a class="btn btn-outline-danger btn-sm" href="<?= base_url('index.php?action=logout'); ?>">
                <i class="bi bi-box-arrow-right"></i>
                <span>Logout</span>
            </a>
        <?php else: ?>
            <a class="btn btn-outline-primary btn-sm" href="<?= route_url('login'); ?>">
                <i class="bi bi-box-arrow-in-right"></i>
                <span>Login</span>
            </a>
        <?php endif; ?>
    </div>
</nav>
