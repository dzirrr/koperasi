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
        'photo' => null,
        'joined_date' => date('Y-m-d'),
        'status' => 'active',
    ];

    if ($id !== null) {
        $member = find_member($id);

        if (!$member) {
            flash('member', 'Data anggota tidak ditemukan.', 'danger');
            redirect(route_url('anggota'));
        }

        $account = find_member_user($id);
        $member['email'] = $account['email'] ?? '';
    }

    return ['member' => $member];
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
        'account' => find_member_user($id),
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

    if (user_email_exists($input['email'])) {
        $errors['email'] = 'Email login sudah digunakan.';
    }

    $photoErrors = validate_member_photo();
    $errors = array_merge($errors, $photoErrors);

    if ($errors) {
        remember_member_form($errors, $input);
        redirect(route_url('anggota', ['action' => 'anggota-create']));
    }

    try {
        $photoPath = upload_member_photo();
        $pdo = db();
        $pdo->beginTransaction();

        $statement = $pdo->prepare(
            'INSERT INTO members
                (member_number, name, identity_number, position, address, phone, photo, joined_date, status)
             VALUES
                (:member_number, :name, :identity_number, :position, :address, :phone, :photo, :joined_date, :status)'
        );

        $memberNumber = generate_member_number();
        $statement->execute([
            'member_number' => $memberNumber,
            'name' => $input['name'],
            'identity_number' => $input['identity_number'],
            'position' => $input['position'],
            'address' => $input['address'],
            'phone' => $input['phone'],
            'photo' => $photoPath,
            'joined_date' => $input['joined_date'],
            'status' => $input['status'],
        ]);

        $memberId = (int) $pdo->lastInsertId();
        create_member_user($pdo, $memberId, $input);
        $pdo->commit();

        flash('member', 'Data anggota dan akun login berhasil dibuat.', 'success');
        redirect(route_url('anggota'));
    } catch (Throwable $exception) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if (isset($photoPath) && $photoPath) {
            delete_member_photo($photoPath);
        }

        remember_member_form(['general' => 'Gagal menyimpan data anggota.'], $input);
        redirect(route_url('anggota', ['action' => 'anggota-create']));
    }
}

function handle_member_update(int $id): void
{
    require_role(['admin', 'petugas']);
    verify_member_request();

    $member = find_member($id);

    if (!$member) {
        flash('member', 'Data anggota tidak ditemukan.', 'danger');
        redirect(route_url('anggota'));
    }

    $input = member_input();
    $errors = validate_member_input($input);

    if (identity_number_exists($input['identity_number'], $id)) {
        $errors['identity_number'] = 'NIP/NIK sudah digunakan anggota lain.';
    }

    $account = find_member_user($id);
    $exceptUserId = $account ? (int) $account['id'] : null;

    if (user_email_exists($input['email'], $exceptUserId)) {
        $errors['email'] = 'Email login sudah digunakan.';
    }

    if (!$account && $input['password'] === '') {
        $errors['password'] = 'Password awal wajib diisi untuk membuat akun login anggota.';
    }

    $photoErrors = validate_member_photo();
    $errors = array_merge($errors, $photoErrors);

    if ($errors) {
        remember_member_form($errors, $input);
        redirect(route_url('anggota', ['action' => 'anggota-edit', 'id' => $id]));
    }

    try {
        $photoPath = upload_member_photo();
        $currentPhoto = $member['photo'] ?? null;
        $finalPhoto = $photoPath ?: $currentPhoto;
        $pdo = db();
        $pdo->beginTransaction();

        $statement = $pdo->prepare(
            'UPDATE members
             SET name = :name,
                 identity_number = :identity_number,
                 position = :position,
                 address = :address,
                 phone = :phone,
                 photo = :photo,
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
            'photo' => $finalPhoto,
            'joined_date' => $input['joined_date'],
            'status' => $input['status'],
        ]);

        sync_member_user($pdo, $id, $input, $account);
        $pdo->commit();

        if ($photoPath && $currentPhoto) {
            delete_member_photo($currentPhoto);
        }

        flash('member', 'Data anggota berhasil diperbarui.', 'success');
        redirect(route_url('anggota', ['action' => 'anggota-show', 'id' => $id]));
    } catch (Throwable $exception) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if (isset($photoPath) && $photoPath) {
            delete_member_photo($photoPath);
        }

        remember_member_form(['general' => 'Gagal memperbarui data anggota.'], $input);
        redirect(route_url('anggota', ['action' => 'anggota-edit', 'id' => $id]));
    }
}

function handle_member_delete(int $id): void
{
    require_role(['admin', 'petugas']);
    verify_member_request();

    try {
        $member = find_member($id);
        $pdo = db();
        $pdo->beginTransaction();

        $deleteUser = $pdo->prepare('DELETE FROM users WHERE member_id = :id');
        $deleteUser->execute(['id' => $id]);

        $statement = $pdo->prepare('DELETE FROM members WHERE id = :id');
        $statement->execute(['id' => $id]);
        $pdo->commit();

        if ($member && !empty($member['photo'])) {
            delete_member_photo($member['photo']);
        }

        flash('member', 'Data anggota berhasil dihapus.', 'success');
    } catch (Throwable $exception) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }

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
        'email' => trim($_POST['email'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'password_confirmation' => $_POST['password_confirmation'] ?? '',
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

    if ($input['email'] === '') {
        $errors['email'] = 'Email login wajib diisi.';
    } elseif (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Format email login tidak valid.';
    }

    $isCreate = ($_GET['action'] ?? '') === 'anggota-store';

    if ($isCreate && $input['password'] === '') {
        $errors['password'] = 'Password awal wajib diisi.';
    }

    if ($input['password'] !== '' && strlen($input['password']) < 8) {
        $errors['password'] = 'Password minimal 8 karakter.';
    }

    if ($input['password'] !== '' && $input['password'] !== $input['password_confirmation']) {
        $errors['password_confirmation'] = 'Konfirmasi password tidak sama.';
    }

    return $errors;
}

function validate_member_photo(): array
{
    if (empty($_FILES['photo']) || ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [];
    }

    if ($_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
        return ['photo' => 'Foto gagal diupload. Silakan coba lagi.'];
    }

    if ($_FILES['photo']['size'] > 2 * 1024 * 1024) {
        return ['photo' => 'Ukuran foto maksimal 2 MB.'];
    }

    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    $mimeType = mime_content_type($_FILES['photo']['tmp_name']);

    if (!array_key_exists($mimeType, $allowedTypes)) {
        return ['photo' => 'Format foto harus JPG, PNG, atau WEBP.'];
    }

    return [];
}

function upload_member_photo(): ?string
{
    if (empty($_FILES['photo']) || ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    $mimeType = mime_content_type($_FILES['photo']['tmp_name']);
    $extension = $allowedTypes[$mimeType] ?? null;

    if ($extension === null) {
        return null;
    }

    $uploadDir = __DIR__ . '/../../uploads/members';

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }

    $fileName = 'member-' . date('YmdHis') . '-' . bin2hex(random_bytes(6)) . '.' . $extension;
    $targetPath = $uploadDir . DIRECTORY_SEPARATOR . $fileName;

    if (!move_uploaded_file($_FILES['photo']['tmp_name'], $targetPath)) {
        return null;
    }

    return 'uploads/members/' . $fileName;
}

function delete_member_photo(string $photo): void
{
    $path = realpath(__DIR__ . '/../../' . $photo);
    $uploadRoot = realpath(__DIR__ . '/../../uploads/members');

    if ($path && $uploadRoot && str_starts_with($path, $uploadRoot) && is_file($path)) {
        unlink($path);
    }
}

function identity_number_exists(string $identityNumber, ?int $exceptId = null): bool
{
    try {
        $sql = 'SELECT COUNT(*) FROM members WHERE identity_number = :identity_number';
        $params = ['identity_number' => $identityNumber];

        if ($exceptId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $exceptId;
        }

        $statement = db()->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn() > 0;
    } catch (Throwable $exception) {
        return false;
    }
}

function find_member_user(int $memberId): ?array
{
    try {
        $statement = db()->prepare(
            'SELECT users.*
             FROM users
             INNER JOIN roles ON roles.id = users.role_id
             WHERE users.member_id = :member_id AND roles.name = :role
             LIMIT 1'
        );
        $statement->execute([
            'member_id' => $memberId,
            'role' => 'anggota',
        ]);
        $user = $statement->fetch();

        return $user ?: null;
    } catch (Throwable $exception) {
        return null;
    }
}

function user_email_exists(string $email, ?int $exceptUserId = null): bool
{
    if ($email === '') {
        return false;
    }

    try {
        $sql = 'SELECT COUNT(*) FROM users WHERE email = :email';
        $params = ['email' => $email];

        if ($exceptUserId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $exceptUserId;
        }

        $statement = db()->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn() > 0;
    } catch (Throwable $exception) {
        return false;
    }
}

function create_member_user(PDO $pdo, int $memberId, array $input): void
{
    $roleId = role_id_by_name($pdo, 'anggota');

    $statement = $pdo->prepare(
        'INSERT INTO users (role_id, member_id, name, email, password, status)
         VALUES (:role_id, :member_id, :name, :email, :password, :status)'
    );

    $statement->execute([
        'role_id' => $roleId,
        'member_id' => $memberId,
        'name' => $input['name'],
        'email' => $input['email'],
        'password' => password_hash($input['password'], PASSWORD_DEFAULT),
        'status' => $input['status'] === 'active' ? 'active' : 'inactive',
    ]);
}

function sync_member_user(PDO $pdo, int $memberId, array $input, ?array $account): void
{
    if (!$account) {
        if ($input['password'] === '') {
            return;
        }

        create_member_user($pdo, $memberId, $input);
        return;
    }

    $fields = [
        'name = :name',
        'email = :email',
        'status = :status',
    ];
    $params = [
        'id' => $account['id'],
        'name' => $input['name'],
        'email' => $input['email'],
        'status' => $input['status'] === 'active' ? 'active' : 'inactive',
    ];

    if ($input['password'] !== '') {
        $fields[] = 'password = :password';
        $params['password'] = password_hash($input['password'], PASSWORD_DEFAULT);
    }

    $statement = $pdo->prepare('UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = :id');
    $statement->execute($params);
}

function role_id_by_name(PDO $pdo, string $roleName): int
{
    $statement = $pdo->prepare('SELECT id FROM roles WHERE name = :name LIMIT 1');
    $statement->execute(['name' => $roleName]);
    $roleId = $statement->fetchColumn();

    if (!$roleId) {
        throw new RuntimeException('Role tidak ditemukan.');
    }

    return (int) $roleId;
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
    unset($input['password'], $input['password_confirmation']);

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
