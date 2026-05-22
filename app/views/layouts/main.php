<?php

declare(strict_types=1);

$title = $title ?? APP_NAME;
$page = $page ?? 'dashboard';
$isAuthPage = $page === 'login';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title); ?> - <?= e(APP_FULL_NAME); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('public/assets/css/app.css'); ?>" rel="stylesheet">
</head>
<body>
<?php if ($isAuthPage): ?>
    <?php require $viewPath; ?>
<?php else: ?>
    <div class="app-shell">
        <?php require __DIR__ . '/partials/sidebar.php'; ?>

        <main class="app-main">
            <?php require __DIR__ . '/partials/navbar.php'; ?>

            <section class="app-content">
                <?php require $viewPath; ?>
            </section>
        </main>
    </div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if ($page === 'dashboard'): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<?php endif; ?>
<script src="<?= base_url('public/assets/js/app.js'); ?>"></script>
</body>
</html>
