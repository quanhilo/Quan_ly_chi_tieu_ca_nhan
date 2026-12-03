<?php
require_once __DIR__ . '/config.php';
$pageTitle = $pageTitle ?? 'Quản lý chi tiêu cá nhân';
$activeNav = $activeNav ?? '';
$isAdminPage = $isAdminPage ?? false;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="assets/css/style.css">
  <script>
    window.FINTRACK_API_BASE = <?= json_encode(API_BASE_URL) ?>;
    window.FINTRACK_UPLOADS_BASE = <?= json_encode(UPLOADS_BASE_URL) ?>;
  </script>
</head>
<body>
<div class="app-layout">
  <aside class="sidebar" id="app-sidebar">
    <a href="index.php" class="sidebar-brand" style="text-decoration:none;">
      <i class="fa-solid fa-wallet" style="color:#34d399;"></i>
      <span>Quản lý chi tiêu</span>
    </a>
    <nav class="sidebar-nav">
      <?php if ($isAdminPage): ?>
        <a href="admin.php" class="nav-item <?= $activeNav === 'admin' ? 'active' : '' ?>">
          <i class="fa-solid fa-shield-halved"></i> Quản trị Hệ thống
        </a>
        <a href="index.php" class="nav-item">
          <i class="fa-solid fa-house"></i> Về Trang chủ
        </a>
      <?php else: ?>
        <a href="dashboard.php" class="nav-item <?= $activeNav === 'dashboard' ? 'active' : '' ?>">
          <i class="fa-solid fa-gauge-high"></i> Tổng quan
        </a>
        <a href="transactions.php" class="nav-item <?= $activeNav === 'transactions' ? 'active' : '' ?>">
          <i class="fa-solid fa-money-bill-transfer"></i> Giao dịch thu chi
        </a>
        <a href="wallets.php" class="nav-item <?= $activeNav === 'wallets' ? 'active' : '' ?>">
          <i class="fa-solid fa-wallet"></i> Ví & Nguồn tiền
        </a>
        <a href="categories.php" class="nav-item <?= $activeNav === 'categories' ? 'active' : '' ?>">
          <i class="fa-solid fa-tags"></i> Danh mục thu chi
        </a>
        <a href="budgets.php" class="nav-item <?= $activeNav === 'budgets' ? 'active' : '' ?>">
          <i class="fa-solid fa-bullseye"></i> Ngân sách
        </a>
        <a href="reports.php" class="nav-item <?= $activeNav === 'reports' ? 'active' : '' ?>">
          <i class="fa-solid fa-chart-pie"></i> Báo cáo & Xuất file
        </a>
        <a href="index.php" class="nav-item">
          <i class="fa-solid fa-house"></i> Trang chủ
        </a>
      <?php endif; ?>
    </nav>
    <div class="sidebar-footer">
      <div id="sidebar-user-name" style="font-weight:600; color:#fff; margin-bottom:2px;">Đang tải...</div>
      <div id="sidebar-user-email" style="font-size:12px; color:#94a3b8; margin-bottom:10px; word-break:break-all;"></div>
      <button onclick="logout()" class="btn btn-outline btn-sm btn-block" style="background:rgba(255,255,255,0.08); color:#fff; border-color:rgba(255,255,255,0.15);">
        <i class="fa-solid fa-right-from-bracket"></i> Đăng xuất
      </button>
    </div>
  </aside>

  <div class="main-wrapper">
    <header class="topbar">
      <div style="display:flex; align-items:center; gap:12px;">
        <button class="mobile-menu-btn" onclick="toggleSidebar()"><i class="fa-solid fa-bars"></i></button>
        <h1 style="font-size:18px; font-weight:700;"><?= htmlspecialchars($pageTitle) ?></h1>
      </div>
      <div id="topbar-actions" style="display:flex; align-items:center; gap:10px;"></div>
    </header>
    <main class="main-content">
