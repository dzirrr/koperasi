<?php

declare(strict_types=1);

$financeFlash = get_flash('finance');
$loan = $financeData['loan'] ?? [];
$installments = $financeData['installments'] ?? [];
$isStaff = in_array(user_role(), ['admin', 'petugas'], true);
?>
<div class="dashboard-header">
    <div>
        <h2>Detail Pinjaman</h2>
        <p><?= e($loan['loan_code'] ?? '-'); ?> - <?= e($loan['member_name'] ?? '-'); ?></p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= route_url('simpanan'); ?>">
        <i class="bi bi-arrow-left"></i>
        Kembali
    </a>
</div>

<?php if ($financeFlash): ?>
    <div class="alert alert-<?= e($financeFlash['type']); ?> alert-dismissible fade show" role="alert">
        <?= e($financeFlash['message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-12 col-xl-4">
        <div class="panel">
            <div class="panel-header"><h3>Ringkasan Pinjaman</h3></div>
            <div class="status-list">
                <div><span>Pokok</span><strong><?= rupiah($loan['principal_amount'] ?? 0); ?></strong></div>
                <div><span>Bunga</span><strong><?= e((string) ($loan['interest_rate'] ?? 0)); ?>%</strong></div>
                <div><span>Tenor</span><strong><?= e((string) ($loan['tenor_months'] ?? 0)); ?> bulan</strong></div>
                <div><span>Cicilan/Bulan</span><strong><?= rupiah($loan['monthly_installment'] ?? 0); ?></strong></div>
                <div><span>Sisa</span><strong><?= rupiah($loan['remaining_amount'] ?? 0); ?></strong></div>
                <div><span>Status</span><strong><?= loan_status_badge($loan['status'] ?? 'pending'); ?></strong></div>
            </div>
        </div>
    </div>
    <div class="col-12 col-xl-8">
        <?php if ($isStaff && in_array($loan['status'], ['approved', 'ongoing'], true)): ?>
            <div class="panel mb-3">
                <div class="panel-header"><h3>Catat Cicilan</h3></div>
                <form method="post" action="<?= base_url('index.php?action=cicilan-store&id=' . $loan['id']); ?>" class="row g-3" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()); ?>">
                    <div class="col-12 col-md-4">
                        <label class="form-label" for="amount">Nominal</label>
                        <input type="number" min="0" step="1000" class="form-control" id="amount" name="amount" value="<?= e((string) round((float) $loan['monthly_installment'])); ?>" required>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label" for="paid_date">Tanggal Bayar</label>
                        <input type="date" class="form-control" id="paid_date" name="paid_date" value="<?= e(date('Y-m-d')); ?>" required>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label" for="payment_method">Metode</label>
                        <select class="form-select" id="payment_method" name="payment_method">
                            <option value="cash">Cash</option>
                            <option value="transfer">Transfer</option>
                            <option value="salary_deduction">Potong Gaji</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="notes">Catatan</label>
                        <input type="text" class="form-control" id="notes" name="notes">
                    </div>
                    <div class="col-12 form-actions">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-save"></i> Simpan Cicilan</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <div class="panel">
            <div class="panel-header"><h3>Riwayat Cicilan</h3></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                    <tr>
                        <th>Ke</th>
                        <th>Tanggal</th>
                        <th>Metode</th>
                        <th>Petugas</th>
                        <th class="text-end">Nominal</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($installments as $installment): ?>
                        <tr>
                            <td><?= e((string) $installment['installment_number']); ?></td>
                            <td><?= e(date('d M Y', strtotime($installment['paid_date']))); ?></td>
                            <td><?= e($installment['payment_method']); ?></td>
                            <td><?= e($installment['officer_name'] ?? '-'); ?></td>
                            <td class="text-end"><?= rupiah($installment['amount']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$installments): ?>
                        <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada cicilan.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
