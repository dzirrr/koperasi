<?php

declare(strict_types=1);

$menus = [
    ['page' => 'dashboard', 'icon' => 'bi-grid-1x2-fill', 'label' => 'Dashboard', 'roles' => ['admin', 'petugas', 'anggota']],
    ['page' => 'anggota', 'icon' => 'bi-people-fill', 'label' => 'Anggota', 'roles' => ['admin', 'petugas']],
    ['page' => 'simpanan', 'icon' => 'bi-wallet2', 'label' => 'Simpan Pinjam', 'roles' => ['admin', 'petugas', 'anggota']],
    ['page' => 'inventaris', 'icon' => 'bi-box-seam', 'label' => 'Inventaris', 'roles' => ['admin', 'petugas']],
    ['page' => 'toko', 'icon' => 'bi-shop', 'label' => 'Toko Online', 'roles' => ['admin', 'petugas', 'anggota']],
    ['page' => 'kasir', 'icon' => 'bi-receipt', 'label' => 'Kasir', 'roles' => ['admin', 'petugas']],
    ['page' => 'laporan', 'icon' => 'bi-bar-chart-fill', 'label' => 'Laporan', 'roles' => ['admin']],
];

$role = user_role();
?>
<aside class="app-sidebar">
    <a class="brand" href="<?= route_url('dashboard'); ?>">
        <span class="brand-mark">K</span>
        <span>
            <strong><?= e(APP_NAME); ?></strong>
            <small>UNISBA</small>
        </span>
    </a>

    <nav class="sidebar-nav">
        <?php foreach ($menus as $menu): ?>
            <?php if (!in_array($role, $menu['roles'], true)) {
                continue;
            } ?>
            <a class="sidebar-link <?= $page === $menu['page'] ? 'active' : ''; ?>" href="<?= route_url($menu['page']); ?>">
                <i class="bi <?= e($menu['icon']); ?>"></i>
                <span><?= e($menu['label']); ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
</aside>
