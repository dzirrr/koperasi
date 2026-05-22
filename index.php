<?php

declare(strict_types=1);

require_once __DIR__ . '/app/config/app.php';
require_once __DIR__ . '/app/config/session.php';
require_once __DIR__ . '/app/helpers/url_helper.php';
require_once __DIR__ . '/app/helpers/flash_helper.php';
require_once __DIR__ . '/app/helpers/view_helper.php';
require_once __DIR__ . '/app/helpers/security_helper.php';
require_once __DIR__ . '/app/helpers/auth_helper.php';
require_once __DIR__ . '/app/controllers/AuthController.php';
require_once __DIR__ . '/app/controllers/DashboardController.php';

$action = $_GET['action'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'login') {
    handle_login();
}

if ($action === 'logout') {
    handle_logout();
}

$page = $_GET['page'] ?? 'dashboard';
$modulePlaceholder = __DIR__ . '/app/views/shared/module_placeholder.php';
$allowedPages = [
    'dashboard' => __DIR__ . '/app/views/dashboard/index.php',
    'login' => __DIR__ . '/app/views/auth/login.php',
    'anggota' => $modulePlaceholder,
    'simpanan' => $modulePlaceholder,
    'inventaris' => $modulePlaceholder,
    'toko' => $modulePlaceholder,
    'kasir' => $modulePlaceholder,
    'laporan' => $modulePlaceholder,
];

$pageTitles = [
    'dashboard' => 'Dashboard',
    'login' => 'Login',
    'anggota' => 'Data Anggota',
    'simpanan' => 'Simpan Pinjam',
    'inventaris' => 'Inventaris',
    'toko' => 'Toko Online',
    'kasir' => 'Kasir',
    'laporan' => 'Laporan',
];

if (!array_key_exists($page, $allowedPages)) {
    $page = 'dashboard';
}

if ($page === 'login' && is_logged_in()) {
    redirect(route_url('dashboard'));
}

if ($page !== 'login') {
    require_auth();
}

$roleAccess = [
    'dashboard' => ['admin', 'petugas', 'anggota'],
    'anggota' => ['admin', 'petugas'],
    'simpanan' => ['admin', 'petugas', 'anggota'],
    'inventaris' => ['admin', 'petugas'],
    'toko' => ['admin', 'petugas', 'anggota'],
    'kasir' => ['admin', 'petugas'],
    'laporan' => ['admin'],
];

if (isset($roleAccess[$page])) {
    require_role($roleAccess[$page]);
}

$viewPath = $allowedPages[$page];
$viewData = [
    'title' => $pageTitles[$page],
    'page' => $page,
];

if ($page === 'dashboard') {
    $viewData['dashboard'] = dashboard_data();
}

render_view($viewPath, $viewData);
