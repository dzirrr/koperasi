<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

function finance_index_data(): array
{
    $memberId = finance_member_scope();

    try {
        return [
            'members' => finance_members(),
            'stats' => finance_stats($memberId),
            'savings' => finance_savings($memberId),
            'loans' => finance_loans($memberId),
            'database_error' => null,
        ];
    } catch (Throwable $exception) {
        return [
            'members' => [],
            'stats' => ['pokok' => 0, 'wajib' => 0, 'sukarela' => 0, 'loans' => 0],
            'savings' => [],
            'loans' => [],
            'database_error' => 'Data simpan pinjam belum bisa dibaca. Pastikan database sudah siap.',
        ];
    }
}

function finance_loan_detail_data(int $id): array
{
    $loan = finance_find_loan($id);

    if (!$loan || !finance_can_access_member((int) $loan['member_id'])) {
        flash('finance', 'Data pinjaman tidak ditemukan atau tidak dapat diakses.', 'danger');
        redirect(route_url('simpanan'));
    }

    $statement = db()->prepare(
        'SELECT loan_installments.*, users.name AS officer_name
         FROM loan_installments
         LEFT JOIN users ON users.id = loan_installments.created_by
         WHERE loan_installments.loan_id = :loan_id
         ORDER BY loan_installments.installment_number ASC'
    );
    $statement->execute(['loan_id' => $id]);

    return [
        'loan' => $loan,
        'installments' => $statement->fetchAll(),
    ];
}

function handle_saving_store(): void
{
    require_role(['admin', 'petugas']);
    verify_finance_request();

    $input = [
        'member_id' => (int) ($_POST['member_id'] ?? 0),
        'saving_type' => trim($_POST['saving_type'] ?? ''),
        'transaction_type' => trim($_POST['transaction_type'] ?? 'deposit'),
        'amount' => (float) ($_POST['amount'] ?? 0),
        'transaction_date' => trim($_POST['transaction_date'] ?? date('Y-m-d')),
        'notes' => trim($_POST['notes'] ?? ''),
    ];
    $errors = finance_validate_saving($input);

    if ($errors) {
        $_SESSION['finance_errors'] = $errors;
        flash('finance', 'Periksa kembali form simpanan.', 'danger');
        redirect(route_url('simpanan'));
    }

    try {
        $statement = db()->prepare(
            'INSERT INTO savings
                (member_id, transaction_code, saving_type, transaction_type, amount, transaction_date, notes, created_by)
             VALUES
                (:member_id, :transaction_code, :saving_type, :transaction_type, :amount, :transaction_date, :notes, :created_by)'
        );
        $statement->execute([
            'member_id' => $input['member_id'],
            'transaction_code' => finance_code('SMP'),
            'saving_type' => $input['saving_type'],
            'transaction_type' => $input['transaction_type'],
            'amount' => $input['amount'],
            'transaction_date' => $input['transaction_date'],
            'notes' => $input['notes'],
            'created_by' => current_user()['id'],
        ]);

        flash('finance', 'Transaksi simpanan berhasil disimpan.', 'success');
    } catch (Throwable $exception) {
        flash('finance', 'Transaksi simpanan gagal disimpan.', 'danger');
    }

    redirect(route_url('simpanan'));
}

function handle_loan_store(): void
{
    require_role(['admin', 'petugas', 'anggota']);
    verify_finance_request();

    $input = [
        'member_id' => user_role() === 'anggota' ? (int) current_user()['member_id'] : (int) ($_POST['member_id'] ?? 0),
        'principal_amount' => (float) ($_POST['principal_amount'] ?? 0),
        'interest_rate' => (float) ($_POST['interest_rate'] ?? 0),
        'tenor_months' => (int) ($_POST['tenor_months'] ?? 0),
        'application_date' => trim($_POST['application_date'] ?? date('Y-m-d')),
        'notes' => trim($_POST['notes'] ?? ''),
    ];
    $errors = finance_validate_loan($input);

    if ($errors) {
        $_SESSION['finance_errors'] = $errors;
        flash('finance', 'Periksa kembali form pinjaman.', 'danger');
        redirect(route_url('simpanan'));
    }

    try {
        $total = $input['principal_amount'] + ($input['principal_amount'] * $input['interest_rate'] / 100);
        $monthly = $total / max(1, $input['tenor_months']);
        $status = user_role() === 'anggota' ? 'pending' : 'approved';
        $approvedDate = $status === 'approved' ? date('Y-m-d') : null;
        $approvedBy = $status === 'approved' ? current_user()['id'] : null;

        $statement = db()->prepare(
            'INSERT INTO loans
                (member_id, loan_code, principal_amount, interest_rate, tenor_months, monthly_installment,
                 remaining_amount, application_date, approved_date, status, notes, approved_by)
             VALUES
                (:member_id, :loan_code, :principal_amount, :interest_rate, :tenor_months, :monthly_installment,
                 :remaining_amount, :application_date, :approved_date, :status, :notes, :approved_by)'
        );
        $statement->execute([
            'member_id' => $input['member_id'],
            'loan_code' => finance_code('PJM'),
            'principal_amount' => $input['principal_amount'],
            'interest_rate' => $input['interest_rate'],
            'tenor_months' => $input['tenor_months'],
            'monthly_installment' => $monthly,
            'remaining_amount' => $total,
            'application_date' => $input['application_date'],
            'approved_date' => $approvedDate,
            'status' => $status,
            'notes' => $input['notes'],
            'approved_by' => $approvedBy,
        ]);

        flash('finance', 'Pengajuan pinjaman berhasil disimpan.', 'success');
    } catch (Throwable $exception) {
        flash('finance', 'Pengajuan pinjaman gagal disimpan.', 'danger');
    }

    redirect(route_url('simpanan'));
}

function handle_loan_approval(int $id, string $status): void
{
    require_role(['admin', 'petugas']);
    verify_finance_request();

    if (!in_array($status, ['approved', 'rejected'], true)) {
        redirect(route_url('simpanan'));
    }

    try {
        $statement = db()->prepare(
            'UPDATE loans
             SET status = :status, approved_date = :approved_date, approved_by = :approved_by
             WHERE id = :id AND status = :pending'
        );
        $statement->execute([
            'id' => $id,
            'status' => $status,
            'approved_date' => $status === 'approved' ? date('Y-m-d') : null,
            'approved_by' => current_user()['id'],
            'pending' => 'pending',
        ]);

        flash('finance', $status === 'approved' ? 'Pinjaman disetujui.' : 'Pinjaman ditolak.', 'success');
    } catch (Throwable $exception) {
        flash('finance', 'Status pinjaman gagal diperbarui.', 'danger');
    }

    redirect(route_url('simpanan'));
}

function handle_installment_store(int $loanId): void
{
    require_role(['admin', 'petugas']);
    verify_finance_request();

    $loan = finance_find_loan($loanId);

    if (!$loan) {
        flash('finance', 'Pinjaman tidak ditemukan.', 'danger');
        redirect(route_url('simpanan'));
    }

    $amount = (float) ($_POST['amount'] ?? 0);
    $paidDate = trim($_POST['paid_date'] ?? date('Y-m-d'));
    $method = trim($_POST['payment_method'] ?? 'cash');
    $notes = trim($_POST['notes'] ?? '');

    if ($amount <= 0 || !strtotime($paidDate) || !in_array($method, ['cash', 'transfer', 'salary_deduction'], true)) {
        flash('finance', 'Data cicilan tidak valid.', 'danger');
        redirect(route_url('simpanan', ['action' => 'pinjaman-show', 'id' => $loanId]));
    }

    try {
        $pdo = db();
        $pdo->beginTransaction();

        $count = $pdo->prepare('SELECT COUNT(*) FROM loan_installments WHERE loan_id = :loan_id');
        $count->execute(['loan_id' => $loanId]);
        $number = ((int) $count->fetchColumn()) + 1;
        $remaining = max(0, (float) $loan['remaining_amount'] - $amount);

        $statement = $pdo->prepare(
            'INSERT INTO loan_installments
                (loan_id, installment_code, installment_number, amount, paid_date, payment_method, notes, created_by)
             VALUES
                (:loan_id, :installment_code, :installment_number, :amount, :paid_date, :payment_method, :notes, :created_by)'
        );
        $statement->execute([
            'loan_id' => $loanId,
            'installment_code' => finance_code('CIC'),
            'installment_number' => $number,
            'amount' => $amount,
            'paid_date' => $paidDate,
            'payment_method' => $method,
            'notes' => $notes,
            'created_by' => current_user()['id'],
        ]);

        $update = $pdo->prepare('UPDATE loans SET remaining_amount = :remaining, status = :status WHERE id = :id');
        $update->execute([
            'id' => $loanId,
            'remaining' => $remaining,
            'status' => $remaining <= 0 ? 'paid' : 'ongoing',
        ]);

        $pdo->commit();
        flash('finance', 'Cicilan berhasil dicatat.', 'success');
    } catch (Throwable $exception) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }

        flash('finance', 'Cicilan gagal dicatat.', 'danger');
    }

    redirect(route_url('simpanan', ['action' => 'pinjaman-show', 'id' => $loanId]));
}

function finance_member_scope(): ?int
{
    return user_role() === 'anggota' ? (int) current_user()['member_id'] : null;
}

function finance_can_access_member(int $memberId): bool
{
    return user_role() !== 'anggota' || (int) current_user()['member_id'] === $memberId;
}

function finance_members(): array
{
    if (user_role() === 'anggota') {
        $statement = db()->prepare('SELECT * FROM members WHERE id = :id');
        $statement->execute(['id' => current_user()['member_id']]);
        return $statement->fetchAll();
    }

    return db()->query("SELECT id, member_number, name FROM members WHERE status = 'active' ORDER BY name ASC")->fetchAll();
}

function finance_stats(?int $memberId): array
{
    $filter = $memberId ? 'WHERE member_id = :member_id' : '';
    $params = $memberId ? ['member_id' => $memberId] : [];
    $stats = ['pokok' => 0, 'wajib' => 0, 'sukarela' => 0, 'loans' => 0];

    $statement = db()->prepare(
        "SELECT saving_type, COALESCE(SUM(CASE WHEN transaction_type = 'deposit' THEN amount ELSE -amount END), 0) AS total
         FROM savings
         {$filter}
         GROUP BY saving_type"
    );
    $statement->execute($params);

    foreach ($statement->fetchAll() as $row) {
        $stats[$row['saving_type']] = (float) $row['total'];
    }

    $loanWhere = $memberId ? 'AND member_id = :member_id' : '';
    $loan = db()->prepare("SELECT COALESCE(SUM(remaining_amount), 0) FROM loans WHERE status IN ('approved', 'ongoing') {$loanWhere}");
    $loan->execute($params);
    $stats['loans'] = (float) $loan->fetchColumn();

    return $stats;
}

function finance_savings(?int $memberId): array
{
    $where = $memberId ? 'WHERE savings.member_id = :member_id' : '';
    $statement = db()->prepare(
        "SELECT savings.*, members.name AS member_name, members.member_number
         FROM savings
         INNER JOIN members ON members.id = savings.member_id
         {$where}
         ORDER BY savings.transaction_date DESC, savings.id DESC
         LIMIT 20"
    );
    $statement->execute($memberId ? ['member_id' => $memberId] : []);

    return $statement->fetchAll();
}

function finance_loans(?int $memberId): array
{
    $where = $memberId ? 'WHERE loans.member_id = :member_id' : '';
    $statement = db()->prepare(
        "SELECT loans.*, members.name AS member_name, members.member_number
         FROM loans
         INNER JOIN members ON members.id = loans.member_id
         {$where}
         ORDER BY loans.created_at DESC, loans.id DESC
         LIMIT 20"
    );
    $statement->execute($memberId ? ['member_id' => $memberId] : []);

    return $statement->fetchAll();
}

function finance_find_loan(int $id): ?array
{
    $statement = db()->prepare(
        'SELECT loans.*, members.name AS member_name, members.member_number
         FROM loans
         INNER JOIN members ON members.id = loans.member_id
         WHERE loans.id = :id
         LIMIT 1'
    );
    $statement->execute(['id' => $id]);
    $loan = $statement->fetch();

    return $loan ?: null;
}

function finance_validate_saving(array $input): array
{
    $errors = [];

    if ($input['member_id'] <= 0) {
        $errors['member_id'] = 'Anggota wajib dipilih.';
    }

    if (!in_array($input['saving_type'], ['pokok', 'wajib', 'sukarela'], true)) {
        $errors['saving_type'] = 'Jenis simpanan tidak valid.';
    }

    if (!in_array($input['transaction_type'], ['deposit', 'withdrawal'], true)) {
        $errors['transaction_type'] = 'Jenis transaksi tidak valid.';
    }

    if ($input['amount'] <= 0) {
        $errors['amount'] = 'Nominal wajib lebih dari 0.';
    }

    if (!strtotime($input['transaction_date'])) {
        $errors['transaction_date'] = 'Tanggal transaksi tidak valid.';
    }

    return $errors;
}

function finance_validate_loan(array $input): array
{
    $errors = [];

    if ($input['member_id'] <= 0) {
        $errors['member_id'] = 'Anggota wajib dipilih.';
    }

    if ($input['principal_amount'] <= 0) {
        $errors['principal_amount'] = 'Nominal pinjaman wajib lebih dari 0.';
    }

    if ($input['interest_rate'] < 0) {
        $errors['interest_rate'] = 'Bunga tidak boleh negatif.';
    }

    if ($input['tenor_months'] <= 0) {
        $errors['tenor_months'] = 'Tenor wajib lebih dari 0 bulan.';
    }

    if (!strtotime($input['application_date'])) {
        $errors['application_date'] = 'Tanggal pengajuan tidak valid.';
    }

    return $errors;
}

function verify_finance_request(): void
{
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        flash('finance', 'Sesi form tidak valid. Silakan coba lagi.', 'danger');
        redirect(route_url('simpanan'));
    }
}

function finance_code(string $prefix): string
{
    return $prefix . '-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

function finance_errors(): array
{
    $errors = $_SESSION['finance_errors'] ?? [];
    unset($_SESSION['finance_errors']);

    return $errors;
}
