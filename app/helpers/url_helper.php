<?php

declare(strict_types=1);

function base_url(string $path = ''): string
{
    return rtrim(APP_URL, '/') . '/' . ltrim($path, '/');
}

function route_url(string $page, array $params = []): string
{
    $params = array_filter($params, static fn ($value): bool => $value !== null && $value !== '');
    $query = array_merge(['page' => $page], $params);

    return base_url('index.php?' . http_build_query($query));
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
