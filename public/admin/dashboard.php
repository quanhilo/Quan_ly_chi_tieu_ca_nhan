<?php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';

$dashboardData = [
    'platform_stats' => [
        'total_users'         => 0,
        'new_users_this_week' => 0,
        'active_users'        => 0,
        'active_rate_pct'     => 0.0,
        'locked_users'        => 0,
        'default_categories'  => 0,
    ],
    'user_growth_chart' => [],
    'recent_audit_logs' => [],
];
$errorMsg = '';

try {
    $dashboardData = $adminService->getAdminDashboard();
} catch (Throwable $e) {
    $errorMsg = 'Không thể tải dữ liệu bảng điều khiển: ' . $e->getMessage();
}

$stats = $dashboardData['platform_stats'];
$growth = $dashboardData['user_growth_chart'];
$logs = $dashboardData['recent_audit_logs'];

$maxUsers = 0;
foreach ($growth as $item) {
    $cnt = (int)($item['new_users'] ?? 0);
    if ($cnt > $maxUsers) {
        $maxUsers = $cnt;
    }
}
$yMax = max(250, (int)(ceil($maxUsers / 50) * 50));
$yStep = (int)($yMax / 5);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Bảng điều khiển Quản trị</title>
  <link rel="stylesheet" href="style.css" />
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
  <div class="app-container">
    <!-- SIDEBAR -->
    <aside class="sidebar">
      <div class="brand-title">Quản lý chi tiêu<br />cá nhân</div>
      <nav class="nav-menu">
        <a href="dashboard.php" class="nav-item active">
          <i data-lucide="layout-panel-top"></i>
          <span>Bảng điều khiển<br />Quản trị</span>
        </a>
        <a href="users.php" class="nav-item">
          <i data-lucide="user"></i>
          <span>Quản lý tài khoản<br />user</span>
        </a>
        <a href="categories.php" class="nav-item">
          <i data-lucide="folder"></i>
          <span>Quản lý danh mục<br />mẫu</span>
        </a>
      </nav>
      <div class="sidebar-footer">
        <a href="?action=logout" class="nav-item logout-link">
          <i data-lucide="log-out"></i>
          <span>Đăng xuất</span>
        </a>
      </div>
    </aside>

    <!-- NỘI DUNG CHÍNH -->
    <main class="main-content">
      <header class="page-header">
        <h1>Bảng điều khiển Quản trị</h1>
        <p class="subtitle">Xin chào, <?= htmlspecialchars((string)($sessionUser['full_name'] ?? 'Quản trị viên')) ?> | Phiên làm việc bảo mật</p>
      </header>

      <div class="security-banner">
        <i data-lucide="alert-triangle"></i>
        <span>Lưu ý bảo mật: Hệ thống tuyệt đối chặn truy cập vào dữ liệu thu/chi chi tiết người dùng cá nhân</span>
      </div>

      <?php if ($errorMsg !== ''): ?>
        <div class="security-banner" style="background-color:#FDE8E8;color:#991B1B;">
          <i data-lucide="x-circle"></i>
          <span><?= htmlspecialchars($errorMsg) ?></span>
        </div>
      <?php endif; ?>

      <h2 class="section-heading">Thống kê nền tảng (Tuyệt đối không có tiền thu/chi)</h2>

      <div class="stats-grid-4">
        <div class="stat-card">
          <div class="stat-label">Tổng số người dùng</div>
          <div class="stat-value" id="stat-total-users"><?= (int)$stats['total_users'] ?></div>
          <div class="stat-note">+<?= (int)$stats['new_users_this_week'] ?> người dùng mới tuần này</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Tài khoản đang hoạt động</div>
          <div class="stat-value" id="stat-active-users"><?= (int)$stats['active_users'] ?></div>
          <div class="stat-note"><?= number_format((float)$stats['active_rate_pct'], 1) ?>% tỉ lệ hoạt động</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Tài khoản bị khoá</div>
          <div class="stat-value" id="stat-locked-users"><?= (int)$stats['locked_users'] ?></div>
          <div class="stat-note">Tạm ngưng do vi phạm</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Bộ danh mục mặc định</div>
          <div class="stat-value" id="stat-categories"><?= (int)$stats['default_categories'] ?></div>
          <div class="stat-note">Áp dụng cho user mới</div>
        </div>
      </div>

      <div class="dashboard-bottom-grid">
        <!-- Biểu đồ tăng trưởng -->
        <div class="panel-box chart-panel">
          <h3 class="panel-title">Biểu đồ tăng trưởng người dùng mới</h3>
          <div class="chart-wrapper">
            <div class="y-axis">
              <?php for ($i = 5; $i >= 0; $i--): ?>
                <span><?= $i * $yStep ?></span>
              <?php endfor; ?>
            </div>
            <div class="chart-area">
              <div class="grid-lines">
                <div class="line"></div><div class="line"></div><div class="line"></div>
                <div class="line"></div><div class="line"></div><div class="line"></div>
              </div>
              <div class="bars-container" id="chart-bars">
                <?php if (empty($growth)): ?>
                  <div style="margin:auto;color:#666;font-size:13px;font-weight:600;">Chưa có dữ liệu tăng trưởng.</div>
                <?php else: ?>
                  <?php foreach ($growth as $g): ?>
                    <?php
                      $val = (int)($g['new_users'] ?? 0);
                      $pct = $yMax > 0 ? min(100, round(($val / $yMax) * 100, 1)) : 0;
                      $monthStr = (string)($g['month'] ?? '');
                    ?>
                    <div class="bar-group">
                      <div class="bar" style="height: <?= $pct ?>%;" title="<?= htmlspecialchars($monthStr . ': ' . $val . ' người dùng mới') ?>"></div>
                      <span class="x-label"><?= htmlspecialchars($monthStr) ?></span>
                    </div>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>

        <!-- Nhật ký hoạt động -->
        <div class="panel-box log-panel">
          <h3 class="panel-title">Nhật ký hoạt động gần đây</h3>
          <ul class="timeline-list" id="dashboard-logs">
            <?php if (empty($logs)): ?>
              <li class="timeline-item">
                <span class="timeline-dot"></span>
                <div class="timeline-content">
                  <div class="log-line-1">Chưa có nhật ký hoạt động nào.</div>
                </div>
              </li>
            <?php else: ?>
              <?php foreach ($logs as $log): ?>
                <?php
                  $timeStr = !empty($log['created_at']) ? date('d/m/Y H:i', strtotime((string)$log['created_at'])) : '';
                  $line1 = sprintf('[%s] %s - %s', $timeStr, (string)$log['action'], (string)($log['masked_email'] ?? 'System'));
                  $line2 = (string)($log['details'] ?? $log['target_entity'] ?? '');
                ?>
                <li class="timeline-item"
                    data-line1="<?= htmlspecialchars($line1) ?>"
                    data-line2="<?= htmlspecialchars($line2) ?>"
                    onclick="openLogModal(this)">
                  <span class="timeline-dot"></span>
                  <div class="timeline-content">
                    <div class="log-line-1"><?= htmlspecialchars($line1) ?></div>
                    <?php if ($line2 !== ''): ?>
                      <div class="log-line-2"><?= htmlspecialchars($line2) ?></div>
                    <?php endif; ?>
                  </div>
                </li>
              <?php endforeach; ?>
            <?php endif; ?>
          </ul>
        </div>
      </div>
    </main>
  </div>

  <!-- POP-UP CHI TIẾT NHẬT KÝ -->
  <div id="log-modal" class="modal-overlay" onclick="if(event.target === this) closeLogModal()">
    <div class="modal-box">
      <div class="modal-header">
        <h3>Chi tiết nhật ký hệ thống</h3>
        <button class="modal-close" onclick="closeLogModal()">×</button>
      </div>
      <div class="modal-body" id="log-modal-content"></div>
      <div class="modal-footer">
        <button class="modal-btn-cancel" onclick="closeLogModal()">Đóng</button>
      </div>
    </div>
  </div>

  <script>
    lucide.createIcons();

    function openLogModal(el) {
      const line1 = el.getAttribute('data-line1') || '';
      const line2 = el.getAttribute('data-line2') || '';
      const content = document.getElementById('log-modal-content');
      content.innerHTML = '';

      const rows = [
        ['Sự kiện:', line1],
        ['Nội dung:', line2 || 'Không có mô tả chi tiết'],
        ['Trạng thái bảo mật:', 'Đã mã hoá, không chứa dữ liệu thu/chi cá nhân.']
      ];
      rows.forEach(([label, val]) => {
        const p = document.createElement('p');
        const strong = document.createElement('strong');
        strong.textContent = label + ' ';
        p.appendChild(strong);
        p.appendChild(document.createTextNode(val));
        content.appendChild(p);
      });

      document.getElementById('log-modal').classList.add('show');
    }

    function closeLogModal() {
      document.getElementById('log-modal').classList.remove('show');
    }
  </script>
</body>
</html>
