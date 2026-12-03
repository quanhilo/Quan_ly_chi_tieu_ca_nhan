<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (($_GET['action'] ?? '') === 'logout') {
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
    header('Location: ../login.php');
    exit;
}

$sessionUser = $_SESSION['user'] ?? null;
$adminId = is_array($sessionUser) ? (int)($sessionUser['user_id'] ?? 0) : 0;

if (PHP_SAPI !== 'cli') {
    if ($adminId <= 0) {
        header('Location: ../login.php');
        exit;
    }
    if (($sessionUser['role'] ?? '') !== 'Admin') {
        header('Location: ../dashboard.php');
        exit;
    }
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../Admin/admin.php';

$db = Database::getConnection();
$adminService = new AdminService($db);
