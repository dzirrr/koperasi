<?php

declare(strict_types=1);

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function user_role(): ?string
{
    return current_user()['role_name'] ?? null;
}

function login_user(array $user): void
{
    session_regenerate_id(true);

    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'role_id' => (int) $user['role_id'],
        'role_name' => $user['role_name'],
        'member_id' => $user['member_id'] !== null ? (int) $user['member_id'] : null,
        'name' => $user['name'],
        'email' => $user['email'],
    ];
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

function require_auth(): void
{
    if (is_logged_in()) {
        return;
    }

    flash('auth', 'Silakan login terlebih dahulu.', 'warning');
    redirect(route_url('login'));
}

function require_role(array $roles): void
{
    require_auth();

    if (in_array(user_role(), $roles, true)) {
        return;
    }

    http_response_code(403);
    render_view(__DIR__ . '/../views/errors/403.php', [
        'title' => 'Akses Ditolak',
        'page' => '403',
    ]);
    exit;
}
