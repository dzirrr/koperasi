<?php

declare(strict_types=1);

$dashboard = $dashboard ?? [];
$stats = $dashboard['stats'] ?? [];
$chart = $dashboard['chart'] ?? ['labels' => [], 'savings' => [], 'sales' => []];
$activities = $dashboard['activities'] ?? [];
$dashboardModules = [
    ['page' => 'anggota', 'icon' => 'bi-people-fill', 'label' => 'Data anggota', 'roles' => ['admin', 'petugas']],
    ['page' => 'simpanan', 'icon' => 'bi-wallet2', 'label' => 'Simpan pinjam', 'roles' => ['admin', 'petugas', 'anggota']],
    ['page' => 'inventaris', 'icon' => 'bi-box-seam', 'label' => 'Inventaris', 'roles' => ['admin', 'petugas']],
    ['page' => 'toko', 'icon' => 'bi-shop', 'label' => 'Toko online', 'roles' => ['admin', 'petugas', 'anggota']],
    ['page' => 'kasir', 'icon' => 'bi-receipt', 'label' => 'Kasir', 'roles' => ['admin', 'petugas']],
];
?>
<div class="dashboard-header">
    <div>
        <h2>Dashboard Koperasi</h2>
        <p>Ringkasan operasional <?= e(APP_FULL_NAME); ?>.</p>
    </div>
    <a class="btn btn-primary" href="<?= route_url('simpanan'); ?>">
        <i class="bi bi-plus-circle"></i>
        Transaksi Baru
    </a>
</div>

<?php $appFlash = get_flash('app'); ?>
<?php if ($appFlash): ?>
    <div class="alert alert-<?= e($appFlash['type']); ?> alert-dismissible fade show" role="alert">
        <?= e($appFlash['message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif; ?>

<?php if (!empty($dashboard['database_error'])): ?>
    <div class="alert alert-warning" role="alert">
        <i class="bi bi-database-exclamation"></i>
        <?= e($dashboard['database_error']); ?>
    </div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-12 col-md-6 col-xl-3">
        <div class="stat-card">
            <span class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-people-fill"></i></span>
            <p>Anggota Aktif</p>
            <h3><?= number_format((int) ($stats['active_members'] ?? 0), 0, ',', '.'); ?></h3>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-3">
        <div class="stat-card">
            <span class="stat-icon bg-success-subtle text-success"><i class="bi bi-wallet2"></i></span>
            <p>Total Simpanan</p>
            <h3><?= short_number($stats['total_savings'] ?? 0); ?></h3>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-3">
        <div class="stat-card">
            <span class="stat-icon bg-warning-subtle text-warning"><i class="bi bi-cash-stack"></i></span>
            <p>Sisa Pinjaman</p>
            <h3><?= short_number($stats['total_loans'] ?? 0); ?></h3>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-3">
        <div class="stat-card">
            <span class="stat-icon bg-info-subtle text-info"><i class="bi bi-shop"></i></span>
            <p>Penjualan Hari Ini</p>
            <h3><?= short_number($stats['today_sales'] ?? 0); ?></h3>
        </div>
    </div>
</div>

<div class="row g-3 mt-1">
    <div class="col-12 col-xl-8">
        <div class="panel chart-panel">
            <div class="panel-header">
                <div>
                    <h3>Grafik Transaksi 7 Hari</h3>
                    <p>Simpanan dan penjualan kasir</p>
                </div>
            </div>
            <canvas
                id="transactionChart"
                height="120"
                data-labels='<?= e(json_encode($chart['labels'] ?? [])); ?>'
                data-savings='<?= e(json_encode($chart['savings'] ?? [])); ?>'
                data-sales='<?= e(json_encode($chart['sales'] ?? [])); ?>'
            ></canvas>
        </div>
    </div>
    <div class="col-12 col-xl-4">
        <div class="panel">
            <div class="panel-header">
                <h3>Status Operasional</h3>
            </div>
            <div class="status-list">
                <div>
                    <span>Pengajuan pinjaman</span>
                    <strong><?= number_format((int) ($dashboard['pending_loans'] ?? 0), 0, ',', '.'); ?></strong>
                </div>
                <div>
                    <span>Stok produk menipis</span>
                    <strong><?= number_format((int) ($dashboard['low_stock_products'] ?? 0), 0, ',', '.'); ?></strong>
                </div>
                <div>
                    <span>Produk unggulan</span>
                    <strong><?= number_format((int) ($dashboard['featured_products'] ?? 0), 0, ',', '.'); ?></strong>
                </div>
                <div>
                    <span>Alert inventaris</span>
                    <strong><?= number_format((int) ($dashboard['inventory_alerts'] ?? 0), 0, ',', '.'); ?></strong>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mt-1">
    <div class="col-12 col-xl-8">
        <div class="panel">
            <div class="panel-header">
                <h3>Aktivitas Terbaru</h3>
                <span class="badge text-bg-light"><?= count($activities); ?> aktivitas</span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Modul</th>
                        <th>Aktivitas</th>
                        <th>Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($activities): ?>
                        <?php foreach ($activities as $activity): ?>
                            <tr>
                                <td><?= e(format_datetime($activity['time'])); ?></td>
                                <td><?= e($activity['module']); ?></td>
                                <td><?= e($activity['description']); ?></td>
                                <td><span class="badge text-bg-primary"><?= e($activity['status']); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center text-secondary py-4">Belum ada aktivitas.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-12 col-xl-4">
        <div class="panel">
            <div class="panel-header">
                <h3>Modul Sistem</h3>
            </div>
            <div class="module-list">
                <?php foreach ($dashboardModules as $module): ?>
                    <?php if (!in_array(user_role(), $module['roles'], true)) {
                        continue;
                    } ?>
                    <a href="<?= route_url($module['page']); ?>">
                        <i class="bi <?= e($module['icon']); ?> text-primary"></i>
                        <?= e($module['label']); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
