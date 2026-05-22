<?php

declare(strict_types=1);

$member = $memberData['member'] ?? [];
$account = $memberData['account'] ?? null;
$summary = $memberData['summary'] ?? [];
?>
<div class="dashboard-header">
    <div>
        <h2>Profil Anggota</h2>
        <p>Detail identitas dan ringkasan transaksi anggota.</p>
    </div>
    <div class="header-actions">
        <a class="btn btn-outline-secondary" href="<?= route_url('anggota'); ?>">
            <i class="bi bi-arrow-left"></i>
            Kembali
        </a>
        <a class="btn btn-primary" href="<?= route_url('anggota', ['action' => 'anggota-edit', 'id' => $member['id']]); ?>">
            <i class="bi bi-pencil"></i>
            Edit
        </a>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-xl-4">
        <div class="panel profile-panel">
            <?php if (!empty($member['photo'])): ?>
                <img class="profile-photo" src="<?= e(member_photo_url($member['photo'])); ?>" alt="Foto <?= e($member['name']); ?>">
            <?php else: ?>
                <span class="profile-avatar"><?= e(strtoupper(substr($member['name'], 0, 1))); ?></span>
            <?php endif; ?>
            <h3><?= e($member['name']); ?></h3>
            <p><?= e($member['member_number']); ?></p>
            <?= member_status_badge($member['status']); ?>
        </div>
    </div>
    <div class="col-12 col-xl-8">
        <div class="panel">
            <div class="panel-header">
                <h3>Informasi Anggota</h3>
            </div>
            <div class="detail-grid">
                <div>
                    <span>NIP/NIK</span>
                    <strong><?= e($member['identity_number']); ?></strong>
                </div>
                <div>
                    <span>Jabatan</span>
                    <strong><?= e($member['position'] ?: '-'); ?></strong>
                </div>
                <div>
                    <span>Nomor HP</span>
                    <strong><?= e($member['phone'] ?: '-'); ?></strong>
                </div>
                <div>
                    <span>Email Login</span>
                    <strong><?= e($account['email'] ?? '-'); ?></strong>
                </div>
                <div>
                    <span>Tanggal Bergabung</span>
                    <strong><?= e(date('d M Y', strtotime($member['joined_date']))); ?></strong>
                </div>
                <div class="detail-wide">
                    <span>Alamat</span>
                    <strong><?= e($member['address'] ?: '-'); ?></strong>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mt-1">
    <div class="col-12 col-md-4">
        <div class="stat-card">
            <span class="stat-icon bg-success-subtle text-success"><i class="bi bi-wallet2"></i></span>
            <p>Total Simpanan</p>
            <h3><?= short_number($summary['total_savings'] ?? 0); ?></h3>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="stat-card">
            <span class="stat-icon bg-warning-subtle text-warning"><i class="bi bi-cash-stack"></i></span>
            <p>Pinjaman Aktif</p>
            <h3><?= number_format((int) ($summary['active_loans'] ?? 0), 0, ',', '.'); ?></h3>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="stat-card">
            <span class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-graph-down-arrow"></i></span>
            <p>Sisa Pinjaman</p>
            <h3><?= short_number($summary['remaining_loans'] ?? 0); ?></h3>
        </div>
    </div>
</div>
