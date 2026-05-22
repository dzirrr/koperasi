<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

function members_index_data(): array
{
    $search = trim($_GET['search'] ?? '');
    $status = trim($_GET['status'] ?? '');
    $currentPage = max(1, (int) ($_GET['p'] ?? 1));
    $perPage = 10;
    $offset = ($currentPage - 1) * $perPage;

    $where = [];
    $params = [];

    if ($search !== '') {
        $where[] = '(name LIKE :search OR member_number LIKE :search OR identity_number LIKE :search OR phone LIKE :search)';
        $params['search'] = '%' . $search . '%';
    }

    if (in_array($status, ['active', 'inactive', 'suspended'], true)) {
        $where[] = 'status = :status';
        $params['status'] = $status;
    } else {
        $status = '';
    }

    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    try {
        $countStatement = db()->prepare("SELECT COUNT(*) FROM members {$whereSql}");
        $countStatement->execute($params);
        $totalRows = (int) $countStatement->fetchColumn();

        $statement = db()->prepare(
            "SELECT *
             FROM members
             {$whereSql}
             ORDER BY created_at DESC, id DESC
             LIMIT :limit OFFSET :offset"
        );

        foreach ($params as $key => $value) {
            $statement->bindValue(':' . $key, $value);
        }

        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return [
            'members' => $statement->fetchAll(),
            'search' => $search,
            'status' => $status,
            'current_page' => $currentPage,
            'per_page' => $perPage,
            'total_rows' => $totalRows,
            'total_pages' => max(1, (int) ceil($totalRows / $perPage)),
            'database_error' => null,
        ];
    } catch (Throwable $exception) {
        return [
            'members' => [],
            'search' => $search,
            'status' => $status,
            'current_page' => 1,
            'per_page' => $perPage,
            'total_rows' => 0,
            'total_pages' => 1,
            'database_error' => 'Data anggota belum bisa dibaca. Pastikan MySQL aktif dan database sudah di-import.',
        ];
    }
}

function member_form_data(?int $id = null): array
{
    $member = [
        'id' => null,
        'member_number' => generate_member_number(),
        'name' => '',
        'identity_number' => '',
        'position' => '',
        'address' => '',
        'phone' => '',
        'joined_date' => date('Y-m-d'),
        'status' => 'active',
    ];

    if ($id !== null) {
        $member = find_member($id);

        if (!$member) {
            flash('member', 'Data anggota tidak ditemukan.', 'danger');
            redirect(route_url('anggota'));
        }
    }

    return [
        'member' => $member,
        'errors' => $_SESSION['form_errors'] ?? [],
        'old' => $_SESSION['old_input'] ?? [],
    ];
}

function member_detail_data(int $id): array
{
    $member = find_member($id);

    if (!$member) {
        flash('member', 'Data anggota tidak ditemukan.', 'danger');
        redirect(route_url('anggota'));
    }

    $summary = [
        'total_savings' => 0,
        'active_loans' => 0,
        'remaining_loans' => 0,
    ];

    try {
        $savingStatement = db()->prepare(
            "SELECT COALESCE(SUM(CASE WHEN transaction_type = 'deposit' THEN amount ELSE -amount END), 0)
             FROM savings
             WHERE member_id = :member_id"
        );
        $savingStatement->execute(['member_id' => $id]);
        $summary['total_savings'] = (float) $savingStatement->fetchColumn();

        $loanStatement = db()->prepare(
            "SELECT COUNT(*), COALESCE(SUM(remaining_amount), 0)
             FROM loans
             WHERE member_id = :member_id AND status IN ('approved', 'ongoing')"
        );
        $loanStatement->execute(['member_id' => $id]);
        $loan = $loanStatement->fetch(PDO::FETCH_NUM);
        $summary['active_loans'] = (int) ($loan[0] ?? 0);
        $summary['remaining_loans'] = (float) ($loan[1] ?? 0);
    } catch (Throwable $exception) {
        $summary['error'] = 'Ringkasan simpan pinjam belum bisa dibaca.';
    }

    return [
        'member' => $member,
        'summary' => $summary,
    ];
}

function handle_member_store(): void
{
    require_role(['admin', 'petugas']);
    verify_member_request();

    $input = member_input();
    $errors = validate_member_input($input);

    if (identity_number_exists($input['identity_number'])) {
        $errors['identity_number'] = 'NIP/NIK sudah digunakan anggota lain.';
    }

    if ($errors) {
        remember_member_form($errors, $input);
        redirect(route_url('anggota', ['action' => 'anggota-create']));
    }

    try {
        $statement = db()->prepare(
            'INSERT INTO members
                (member_number, name, identity_number, position, address, phone, joined_date, status)
             VALUES
                (:member_number, :name, :identity_number, :position, :address, :phone, :joined_date, :status)'
        );

        $statement->execute([
            'member_number' => generate_member_number(),
            'name' => $input['name'],
            'identity_number' => $input['identity_number'],
            'position' => $input['position'],
            'address' => $input['address'],
            'phone' => $input['phone'],
            'joined_date' => $input['joined_date'],
            'status' => $input['status'],
        ]);

        flash('member', 'Data anggota berhasil ditambahkan.', 'success');
        redirect(route_url('anggota'));
    } catch (Throwable $exception) {
        remember_member_form(['general' => 'Gagal menyimpan data anggota.'], $input);
        redirect(route_url('anggota', ['action' => 'anggota-create']));
    }
}

function handle_member_update(int $id): void
{
    require_role(['admin', 'petugas']);
    verify_member_request();

    if (!find_member($id)) {
        flash('member', 'Data anggota tidak ditemukan.', 'danger');
        redirect(route_url('anggota'));
    }

    $input = member_input();
    $errors = validate_member_input($input);

    if (identity_number_exists($input['identity_number'], $id)) {
        $errors['identity_number'] = 'NIP/NIK sudah digunakan anggota lain.';
    }

    if ($errors) {
        remember_member_form($errors, $input);
        redirect(route_url('anggota', ['action' => 'anggota-edit', 'id' => $id]));
    }

    try {
        $statement = db()->prepare(
            'UPDATE members
             SET name = :name,
                 identity_number = :identity_number,
                 position = :position,
                 address = :address,
                 phone = :phone,
                 joined_date = :joined_date,
                 status = :status
             WHERE id = :id'
        );

        $statement->execute([
            'id' => $id,
            'name' => $input['name'],
            'identity_number' => $input['identity_number'],
            'position' => $input['position'],
            'address' => $input['address'],
            'phone' => $input['phone'],
            'joined_date' => $input['joined_date'],
            'status' => $input['status'],
        ]);

        flash('member', 'Data anggota berhasil diperbarui.', 'success');
        redirect(route_url('anggota', ['action' => 'anggota-show', 'id' => $id]));
    } catch (Throwable $exception) {
        remember_member_form(['general' => 'Gagal memperbarui data anggota.'], $input);
        redirect(route_url('anggota', ['action' => 'anggota-edit', 'id' => $id]));
    }
}

function handle_member_delete(int $id): void
{
    require_role(['admin', 'petugas']);
    verify_member_request();

    try {
        $statement = db()->prepare('DELETE FROM members WHERE id = :id');
        $statement->execute(['id' => $id]);

        flash('member', 'Data anggota berhasil dihapus.', 'success');
    } catch (Throwable $exception) {
        flash('member', 'Data anggota tidak bisa dihapus karena sudah memiliki transaksi.', 'danger');
    }

    redirect(route_url('anggota'));
}

function find_member(int $id): ?array
{
    try {
        $statement = db()->prepare('SELECT * FROM members WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $id]);
        $member = $statement->fetch();

        return $member ?: null;
    } catch (Throwable $exception) {
        return null;
    }
}

function generate_member_number(): string
{
    $year = date('Y');

    try {
        $statement = db()->prepare(
            'SELECT member_number
             FROM members
             WHERE member_number LIKE :prefix
             ORDER BY member_number DESC
             LIMIT 1'
        );
        $statement->execute(['prefix' => "AGT-{$year}-%"]);
        $lastNumber = $statement->fetchColumn();

        $sequence = $lastNumber ? ((int) substr((string) $lastNumber, -4)) + 1 : 1;
    } catch (Throwable $exception) {
        $sequence = 1;
    }

    return sprintf('AGT-%s-%04d', $year, $sequence);
}

function member_input(): array
{
    return [
        'name' => trim($_POST['name'] ?? ''),
        'identity_number' => trim($_POST['identity_number'] ?? ''),
        'position' => trim($_POST['position'] ?? ''),
        'address' => trim($_POST['address'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'joined_date' => trim($_POST['joined_date'] ?? ''),
        'status' => trim($_POST['status'] ?? 'active'),
    ];
}

function validate_member_input(array $input): array
{
    $errors = [];

    if ($input['name'] === '') {
        $errors['name'] = 'Nama anggota wajib diisi.';
    }

    if ($input['identity_number'] === '') {
        $errors['identity_number'] = 'NIP/NIK wajib diisi.';
    }

    if ($input['joined_date'] === '') {
        $errors['joined_date'] = 'Tanggal bergabung wajib diisi.';
    } elseif (!strtotime($input['joined_date'])) {
        $errors['joined_date'] = 'Tanggal bergabung tidak valid.';
    }

    if (!in_array($input['status'], ['active', 'inactive', 'suspended'], true)) {
        $errors['status'] = 'Status anggota tidak valid.';
    }

    if ($input['phone'] !== '' && !preg_match('/^[0-9+\-\s]{8,30}$/', $input['phone'])) {
        $errors['phone'] = 'Nomor HP hanya boleh berisi angka, spasi, +, atau -.';
    }

    return $errors;
}

function identity_number_exists(string $identityNumber, ?int $exceptId = null): bool
{
    $sql = 'SELECT COUNT(*) FROM members WHERE identity_number = :identity_number';
    $params = ['identity_number' => $identityNumber];

    if ($exceptId !== null) {
        $sql .= ' AND id != :id';
        $params['id'] = $exceptId;
    }

    $statement = db()->prepare($sql);
    $statement->execute($params);

    return (int) $statement->fetchColumn() > 0;
}

function verify_member_request(): void
{
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        flash('member', 'Sesi form tidak valid. Silakan coba lagi.', 'danger');
        redirect(route_url('anggota'));
    }
}

function remember_member_form(array $errors, array $input): void
{
    $_SESSION['form_errors'] = $errors;
    $_SESSION['old_input'] = $input;
}

function pull_member_form_state(): array
{
    $state = [
        'errors' => $_SESSION['form_errors'] ?? [],
        'old' => $_SESSION['old_input'] ?? [],
    ];

    unset($_SESSION['form_errors'], $_SESSION['old_input']);

    return $state;
}
