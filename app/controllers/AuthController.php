<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

function handle_login(): void
{
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        flash('auth', 'Sesi form tidak valid. Silakan coba lagi.', 'danger');
        redirect(route_url('login'));
    }

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        flash('auth', 'Email dan password wajib diisi.', 'danger');
        redirect(route_url('login'));
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('auth', 'Format email tidak valid.', 'danger');
        redirect(route_url('login'));
    }

    try {
        $statement = db()->prepare(
            'SELECT users.*, roles.name AS role_name
             FROM users
             INNER JOIN roles ON roles.id = users.role_id
             WHERE users.email = :email
             LIMIT 1'
        );
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();
    } catch (PDOException $exception) {
        flash('auth', 'Database belum siap atau koneksi gagal. Import file SQL terlebih dahulu.', 'danger');
        redirect(route_url('login'));
    }

    if (!$user || !password_verify($password, $user['password'])) {
        flash('auth', 'Email atau password salah.', 'danger');
        redirect(route_url('login'));
    }

    if ($user['status'] !== 'active') {
        flash('auth', 'Akun tidak aktif. Hubungi administrator.', 'danger');
        redirect(route_url('login'));
    }

    $update = db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
    $update->execute(['id' => $user['id']]);

    login_user($user);
    flash('app', 'Login berhasil. Selamat datang, ' . $user['name'] . '.', 'success');
    redirect(route_url('dashboard'));
}

function handle_logout(): void
{
    logout_user();

    session_name('KOPDOSKAR_SESSION');
    session_start();
    flash('auth', 'Anda berhasil logout.', 'success');
    redirect(route_url('login'));
}

function handle_password_update(): void
{
    require_auth();

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        flash('password', 'Sesi form tidak valid. Silakan coba lagi.', 'danger');
        redirect(route_url('password'));
    }

    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmation = $_POST['new_password_confirmation'] ?? '';
    $errors = [];

    if ($currentPassword === '') {
        $errors['current_password'] = 'Password lama wajib diisi.';
    }

    if ($newPassword === '') {
        $errors['new_password'] = 'Password baru wajib diisi.';
    } elseif (strlen($newPassword) < 8) {
        $errors['new_password'] = 'Password baru minimal 8 karakter.';
    }

    if ($newPassword !== $confirmation) {
        $errors['new_password_confirmation'] = 'Konfirmasi password baru tidak sama.';
    }

    if ($errors) {
        $_SESSION['password_errors'] = $errors;
        redirect(route_url('password'));
    }

    try {
        $statement = db()->prepare('SELECT id, password FROM users WHERE id = :id LIMIT 1');
        $statement->execute(['id' => current_user()['id']]);
        $user = $statement->fetch();

        if (!$user || !password_verify($currentPassword, $user['password'])) {
            $_SESSION['password_errors'] = ['current_password' => 'Password lama tidak sesuai.'];
            redirect(route_url('password'));
        }

        $update = db()->prepare('UPDATE users SET password = :password WHERE id = :id');
        $update->execute([
            'id' => current_user()['id'],
            'password' => password_hash($newPassword, PASSWORD_DEFAULT),
        ]);

        flash('password', 'Password berhasil diperbarui.', 'success');
        redirect(route_url('password'));
    } catch (Throwable $exception) {
        flash('password', 'Password gagal diperbarui. Periksa koneksi database.', 'danger');
        redirect(route_url('password'));
    }
}

function password_form_errors(): array
{
    $errors = $_SESSION['password_errors'] ?? [];
    unset($_SESSION['password_errors']);

    return $errors;
}
