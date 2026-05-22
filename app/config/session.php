<?php

declare(strict_types=1);

ini_set('session.use_only_cookies', '1');
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');

if (session_status() === PHP_SESSION_NONE) {
    session_name('KOPDOSKAR_SESSION');
    session_start();
}

if (!isset($_SESSION['initiated_at'])) {
    session_regenerate_id(true);
    $_SESSION['initiated_at'] = time();
}
