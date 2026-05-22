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
