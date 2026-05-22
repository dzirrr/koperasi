<?php

declare(strict_types=1);

$financeFlash = get_flash('finance');
$errors = finance_errors();
$stats = $financeData['stats'] ?? [];
$members = $financeData['members'] ?? [];
$savings = $financeData['savings'] ?? [];
$loans = $financeData['loans'] ?? [];
$isStaff = in_array(user_role(), ['admin', 'petugas'], true);
?>
<div class="dashboard-header">
    <div>
        <h2>Simpan Pinjam</h2>
        <p>Kelola simpanan, pengajuan pinjaman, persetujuan, dan cicilan anggota.</p>
    </div>
</div>

<?php if ($financeFlash): ?>
    <div class="alert alert-<?= e($financeFlash['type']); ?> alert-dismissible fade show" role="alert">
        <?= e($financeFlash['message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif; ?>

<?php if (!empty($financeData['database_error'])): ?>
    <div class="alert alert-warning" role="alert">
        <i class="bi bi-database-exclamation"></i>
        <?= e($financeData['database_error']); ?>
    </div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-12 col-md-6 col-xl-3">
        <div class="stat-card">
            <span class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-bank"></i></span>
            <p>Simpanan Pokok</p>
            <h3><?= short_number($stats['pokok'] ?? 0); ?></h3>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-3">
        <div class="stat-card">
            <span class="stat-icon bg-success-subtle text-success"><i class="bi bi-calendar2-check"></i></span>
            <p>Simpanan Wajib</p>
            <h3><?= short_number($stats['wajib'] ?? 0); ?></h3>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-3">
        <div class="stat-card">
            <span class="stat-icon bg-info-subtle text-info"><i class="bi bi-wallet2"></i></span>
            <p>Simpanan Sukarela</p>
            <h3><?= short_number($stats['sukarela'] ?? 0); ?></h3>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-3">
        <div class="stat-card">
            <span class="stat-icon bg-warning-subtle text-warning"><i class="bi bi-cash-stack"></i></span>
            <p>Sisa Pinjaman</p>
            <h3><?= short_number($stats['loans'] ?? 0); ?></h3>
        </div>
    </div>
</div>

<div class="row g-3 mt-1">
    <?php if ($isStaff): ?>
        <div class="col-12 col-xl-5">
            <div class="panel">
                <div class="panel-header">
                    <h3>Input Simpanan</h3>
                </div>
                <form method="post" action="<?= base_url('index.php?action=simpanan-store'); ?>" class="stack-form" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()); ?>">
                    <label class="form-label" for="saving_member_id">Anggota</label>
                    <select class="form-select mb-3 <?= isset($errors['member_id']) ? 'is-invalid' : ''; ?>" id="saving_member_id" name="member_id" required>
                        <option value="">Pilih anggota</option>
                        <?php foreach ($members as $member): ?>
                            <option value="<?= e((string) $member['id']); ?>"><?= e($member['member_number'] . ' - ' . $member['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="saving_type">Jenis Simpanan</label>
                            <select class="form-select" id="saving_type" name="saving_type">
                                <option value="pokok">Pokok</option>
                                <option value="wajib">Wajib</option>
                                <option value="sukarela">Sukarela</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="transaction_type">Transaksi</label>
                            <select class="form-select" id="transaction_type" name="transaction_type">
                                <option value="deposit">Setor</option>
                                <option value="withdrawal">Tarik</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="amount">Nominal</label>
                            <input type="number" min="0" step="1000" class="form-control" id="amount" name="amount" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="transaction_date">Tanggal</label>
                            <input type="date" class="form-control" id="transaction_date" name="transaction_date" value="<?= e(date('Y-m-d')); ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="saving_notes">Catatan</label>
                            <textarea class="form-control" id="saving_notes" name="notes" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-save"></i> Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <div class="col-12 <?= $isStaff ? 'col-xl-7' : 'col-xl-8'; ?>">
        <div class="panel">
            <div class="panel-header">
                <h3>Pengajuan Pinjaman</h3>
            </div>
            <form method="post" action="<?= base_url('index.php?action=pinjaman-store'); ?>" class="stack-form" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()); ?>">
                <?php if ($isStaff): ?>
                    <label class="form-label" for="loan_member_id">Anggota</label>
                    <select class="form-select mb-3" id="loan_member_id" name="member_id" required>
                        <option value="">Pilih anggota</option>
                        <?php foreach ($members as $member): ?>
                            <option value="<?= e((string) $member['id']); ?>"><?= e($member['member_number'] . ' - ' . $member['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label class="form-label" for="principal_amount">Nominal</label>
                        <input type="number" min="0" step="10000" class="form-control" id="principal_amount" name="principal_amount" required>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label" for="interest_rate">Bunga (%)</label>
                        <input type="number" min="0" step="0.1" class="form-control" id="interest_rate" name="interest_rate" value="1">
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label" for="tenor_months">Tenor Bulan</label>
                        <input type="number" min="1" class="form-control" id="tenor_months" name="tenor_months" value="12" required>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label" for="application_date">Tanggal</label>
                        <input type="date" class="form-control" id="application_date" name="application_date" value="<?= e(date('Y-m-d')); ?>" required>
                    </div>
                    <div class="col-12 col-md-8">
                        <label class="form-label" for="loan_notes">Keperluan/Catatan</label>
                        <input type="text" class="form-control" id="loan_notes" name="notes">
                    </div>
                </div>
                <div class="form-actions">
                    <button class="btn btn-primary" type="submit"><i class="bi bi-send"></i> Ajukan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="row g-3 mt-1">
    <div class="col-12 col-xl-7">
        <div class="panel">
            <div class="panel-header">
                <h3>Riwayat Simpanan</h3>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Anggota</th>
                        <th>Jenis</th>
                        <th>Transaksi</th>
                        <th class="text-end">Nominal</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($savings as $saving): ?>
                        <tr>
                            <td><?= e(date('d M Y', strtotime($saving['transaction_date']))); ?></td>
                            <td><?= e($saving['member_name']); ?></td>
                            <td><?= e(ucfirst($saving['saving_type'])); ?></td>
                            <td><?= e($saving['transaction_type'] === 'deposit' ? 'Setor' : 'Tarik'); ?></td>
                            <td class="text-end"><?= rupiah($saving['amount']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$savings): ?>
                        <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada transaksi simpanan.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-12 col-xl-5">
        <div class="panel">
            <div class="panel-header">
                <h3>Daftar Pinjaman</h3>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Anggota</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($loans as $loan): ?>
                        <tr>
                            <td>
                                <strong><?= e($loan['loan_code']); ?></strong>
                                <small class="d-block text-secondary"><?= rupiah($loan['remaining_amount']); ?></small>
                            </td>
                            <td><?= e($loan['member_name']); ?></td>
                            <td><?= loan_status_badge($loan['status']); ?></td>
                            <td>
                                <div class="table-actions">
                                    <a class="btn btn-sm btn-light" href="<?= route_url('simpanan', ['action' => 'pinjaman-show', 'id' => $loan['id']]); ?>"><i class="bi bi-eye"></i></a>
                                    <?php if ($isStaff && $loan['status'] === 'pending'): ?>
                                        <form method="post" action="<?= base_url('index.php?action=pinjaman-approve&id=' . $loan['id']); ?>">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()); ?>">
                                            <button class="btn btn-sm btn-light text-success" type="submit"><i class="bi bi-check2"></i></button>
                                        </form>
                                        <form method="post" action="<?= base_url('index.php?action=pinjaman-reject&id=' . $loan['id']); ?>">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()); ?>">
                                            <button class="btn btn-sm btn-light text-danger" type="submit"><i class="bi bi-x-lg"></i></button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$loans): ?>
                        <tr><td colspan="4" class="text-center text-secondary py-4">Belum ada data pinjaman.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
