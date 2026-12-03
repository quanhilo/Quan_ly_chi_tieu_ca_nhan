<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$sessionUser = $_SESSION['user'] ?? null;
if (!is_array($sessionUser) || (int)($sessionUser['user_id'] ?? 0) <= 0) {
    header('Location: login.php');
    exit;
}

if (($sessionUser['role'] ?? '') !== 'Admin') {
    header('Location: dashboard.php');
    exit;
}

header('Location: admin/dashboard.php');
exit;
