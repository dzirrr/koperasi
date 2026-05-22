<?php

declare(strict_types=1);

$memberFlash = get_flash('member');
$members = $memberData['members'] ?? [];
$search = $memberData['search'] ?? '';
$status = $memberData['status'] ?? '';
$currentPage = (int) ($memberData['current_page'] ?? 1);
$totalPages = (int) ($memberData['total_pages'] ?? 1);
$totalRows = (int) ($memberData['total_rows'] ?? 0);
?>
<div class="dashboard-header">
    <div>
        <h2>Data Anggota</h2>
        <p>Kelola data anggota KOPDOSKAR dengan pencarian, filter, dan detail profil.</p>
    </div>
    <a class="btn btn-primary" href="<?= route_url('anggota', ['action' => 'anggota-create']); ?>">
        <i class="bi bi-person-plus"></i>
        Tambah Anggota
    </a>
</div>

<?php if ($memberFlash): ?>
    <div class="alert alert-<?= e($memberFlash['type']); ?> alert-dismissible fade show" role="alert">
        <?= e($memberFlash['message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif; ?>

<?php if (!empty($memberData['database_error'])): ?>
    <div class="alert alert-warning" role="alert">
        <i class="bi bi-database-exclamation"></i>
        <?= e($memberData['database_error']); ?>
    </div>
<?php endif; ?>

<div class="panel mb-3">
    <form class="filter-form" method="get" action="<?= base_url('index.php'); ?>">
        <input type="hidden" name="page" value="anggota">
        <div class="search-field">
            <i class="bi bi-search"></i>
            <input
                type="search"
                class="form-control"
                name="search"
                value="<?= e($search); ?>"
                placeholder="Cari nama, nomor anggota, NIP/NIK, atau nomor HP"
                data-realtime-search
            >
        </div>
        <select class="form-select" name="status">
            <option value="">Semua status</option>
            <option value="active" <?= $status === 'active' ? 'selected' : ''; ?>>Aktif</option>
            <option value="inactive" <?= $status === 'inactive' ? 'selected' : ''; ?>>Tidak Aktif</option>
            <option value="suspended" <?= $status === 'suspended' ? 'selected' : ''; ?>>Ditangguhkan</option>
        </select>
        <button class="btn btn-outline-primary" type="submit">
            <i class="bi bi-funnel"></i>
            Filter
        </button>
    </form>
</div>

<div class="panel">
    <div class="panel-header">
        <div>
            <h3>Daftar Anggota</h3>
            <p><?= number_format($totalRows, 0, ',', '.'); ?> data ditemukan</p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
            <tr>
                <th>Nomor</th>
                <th>Nama</th>
                <th>NIP/NIK</th>
                <th>Jabatan</th>
                <th>HP</th>
                <th>Status</th>
                <th class="text-end">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($members): ?>
                <?php foreach ($members as $member): ?>
                    <tr>
                        <td><strong><?= e($member['member_number']); ?></strong></td>
                        <td>
                            <div class="member-cell">
                                <?php if (!empty($member['photo'])): ?>
                                    <img src="<?= e(member_photo_url($member['photo'])); ?>" alt="Foto <?= e($member['name']); ?>">
                                <?php else: ?>
                                    <span><?= e(strtoupper(substr($member['name'], 0, 1))); ?></span>
                                <?php endif; ?>
                                <strong><?= e($member['name']); ?></strong>
                            </div>
                        </td>
                        <td><?= e($member['identity_number']); ?></td>
                        <td><?= e($member['position'] ?: '-'); ?></td>
                        <td><?= e($member['phone'] ?: '-'); ?></td>
                        <td><?= member_status_badge($member['status']); ?></td>
                        <td>
                            <div class="table-actions">
                                <a class="btn btn-sm btn-light" href="<?= route_url('anggota', ['action' => 'anggota-show', 'id' => $member['id']]); ?>" title="Detail">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a class="btn btn-sm btn-light" href="<?= route_url('anggota', ['action' => 'anggota-edit', 'id' => $member['id']]); ?>" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form method="post" action="<?= route_url('anggota', ['action' => 'anggota-delete', 'id' => $member['id']]); ?>" onsubmit="return confirm('Hapus data anggota ini?');">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()); ?>">
                                    <button class="btn btn-sm btn-light text-danger" type="submit" title="Hapus">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" class="text-center text-secondary py-4">Data anggota belum tersedia.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav class="pagination-wrap" aria-label="Pagination anggota">
            <ul class="pagination mb-0">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?= $i === $currentPage ? 'active' : ''; ?>">
                        <a class="page-link" href="<?= route_url('anggota', ['search' => $search, 'status' => $status, 'p' => $i]); ?>">
                            <?= $i; ?>
                        </a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
</div>
