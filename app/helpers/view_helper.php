<?php

declare(strict_types=1);

function render_view(string $viewPath, array $data = []): void
{
    extract($data, EXTR_SKIP);

    require __DIR__ . '/../views/layouts/main.php';
}

function rupiah(float|int|string $amount): string
{
    return 'Rp' . number_format((float) $amount, 0, ',', '.');
}

function short_number(float|int|string $amount): string
{
    $amount = (float) $amount;

    if ($amount >= 1000000000) {
        return 'Rp' . number_format($amount / 1000000000, 1, ',', '.') . 'M';
    }

    if ($amount >= 1000000) {
        return 'Rp' . number_format($amount / 1000000, 1, ',', '.') . 'Jt';
    }

    return rupiah($amount);
}

function format_datetime(?string $datetime): string
{
    if (!$datetime) {
        return '-';
    }

    return date('d M Y H:i', strtotime($datetime));
}

function member_status_badge(string $status): string
{
    $labels = [
        'active' => 'Aktif',
        'inactive' => 'Tidak Aktif',
        'suspended' => 'Ditangguhkan',
    ];

    $classes = [
        'active' => 'text-bg-success',
        'inactive' => 'text-bg-secondary',
        'suspended' => 'text-bg-warning',
    ];

    $label = $labels[$status] ?? $status;
    $class = $classes[$status] ?? 'text-bg-light';

    return '<span class="badge ' . e($class) . '">' . e($label) . '</span>';
}

function member_photo_url(?string $photo): ?string
{
    if (!$photo) {
        return null;
    }

    return base_url($photo);
}

function loan_status_badge(string $status): string
{
    $labels = [
        'pending' => 'Menunggu',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
        'ongoing' => 'Berjalan',
        'paid' => 'Lunas',
    ];

    $classes = [
        'pending' => 'text-bg-warning',
        'approved' => 'text-bg-primary',
        'rejected' => 'text-bg-danger',
        'ongoing' => 'text-bg-info',
        'paid' => 'text-bg-success',
    ];

    return '<span class="badge ' . e($classes[$status] ?? 'text-bg-light') . '">' . e($labels[$status] ?? $status) . '</span>';
}
