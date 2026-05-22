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
