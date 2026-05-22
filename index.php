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
require_once __DIR__ . '/app/controllers/MemberController.php';
require_once __DIR__ . '/app/controllers/FinanceController.php';

$action = $_GET['action'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'login') {
    handle_login();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'password-update') {
    handle_password_update();
}

if ($action === 'logout') {
    handle_logout();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'anggota-store') {
    handle_member_store();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'anggota-update') {
    handle_member_update((int) ($_GET['id'] ?? 0));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'anggota-delete') {
    handle_member_delete((int) ($_GET['id'] ?? 0));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'simpanan-store') {
    handle_saving_store();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'pinjaman-store') {
    handle_loan_store();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'pinjaman-approve') {
    handle_loan_approval((int) ($_GET['id'] ?? 0), 'approved');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'pinjaman-reject') {
    handle_loan_approval((int) ($_GET['id'] ?? 0), 'rejected');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'cicilan-store') {
    handle_installment_store((int) ($_GET['id'] ?? 0));
}

$page = $_GET['page'] ?? 'dashboard';
$modulePlaceholder = __DIR__ . '/app/views/shared/module_placeholder.php';
$allowedPages = [
    'dashboard' => __DIR__ . '/app/views/dashboard/index.php',
    'login' => __DIR__ . '/app/views/auth/login.php',
    'password' => __DIR__ . '/app/views/auth/change_password.php',
    'anggota' => __DIR__ . '/app/views/members/index.php',
    'simpanan' => __DIR__ . '/app/views/finance/index.php',
    'inventaris' => $modulePlaceholder,
    'toko' => $modulePlaceholder,
    'kasir' => $modulePlaceholder,
    'laporan' => $modulePlaceholder,
];

$pageTitles = [
    'dashboard' => 'Dashboard',
    'login' => 'Login',
    'password' => 'Ubah Password',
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
    'password' => ['admin', 'petugas', 'anggota'],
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

if ($page === 'anggota') {
    if ($action === 'anggota-create') {
        $viewPath = __DIR__ . '/app/views/members/form.php';
        $viewData['title'] = 'Tambah Anggota';
        $viewData['memberData'] = member_form_data();
    } elseif ($action === 'anggota-edit') {
        $viewPath = __DIR__ . '/app/views/members/form.php';
        $viewData['title'] = 'Edit Anggota';
        $viewData['memberData'] = member_form_data((int) ($_GET['id'] ?? 0));
    } elseif ($action === 'anggota-show') {
        $viewPath = __DIR__ . '/app/views/members/show.php';
        $viewData['title'] = 'Profil Anggota';
        $viewData['memberData'] = member_detail_data((int) ($_GET['id'] ?? 0));
    } else {
        $viewData['memberData'] = members_index_data();
    }
}

if ($page === 'simpanan') {
    if ($action === 'pinjaman-show') {
        $viewPath = __DIR__ . '/app/views/finance/loan_show.php';
        $viewData['title'] = 'Detail Pinjaman';
        $viewData['financeData'] = finance_loan_detail_data((int) ($_GET['id'] ?? 0));
    } else {
        $viewData['financeData'] = finance_index_data();
    }
}

render_view($viewPath, $viewData);
