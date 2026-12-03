<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/budget.php';
require_once __DIR__ . '/../src/dashboard.php';
require_once __DIR__ . '/../src/export.php';

$sessionUser = $_SESSION['user'] ?? null;
$userId = is_array($sessionUser) ? (int)($sessionUser['user_id'] ?? 0) : 0;

if ($userId <= 0 && PHP_SAPI !== 'cli') {
    header('Location: login.php');
    exit;
}

$period = (string)($_GET['period'] ?? 'month');
if ($period === 'week') {
    $dateFrom = date('Y-m-d', strtotime('monday this week'));
    $dateTo = date('Y-m-d', strtotime('sunday this week'));
} elseif ($period === 'prev-month') {
    $dateFrom = date('Y-m-01', strtotime('first day of last month'));
    $dateTo = date('Y-m-t', strtotime('last day of last month'));
} elseif ($period === 'year') {
    $dateFrom = date('Y-01-01');
    $dateTo = date('Y-12-31');
} elseif ($period === 'custom' && !empty($_GET['date_from']) && !empty($_GET['date_to'])) {
    $dateFrom = (string)$_GET['date_from'];
    $dateTo = (string)$_GET['date_to'];
} else {
    $period = 'month';
    $dateFrom = date('Y-m-01');
    $dateTo = date('Y-m-t');
}

$report = [
    'total_income'  => 0.0,
    'total_expense' => 0.0,
    'net_balance'   => 0.0,
    'evaluation'    => 'Cân bằng',
    'series'        => [],
];
$feedback = '';

if ($userId > 0) {
    try {
        $db = Database::getConnection();
        if (($_GET['export'] ?? '') === 'csv') {
            $exportService = new ExportService($db);
            $exportService->downloadTransactionsCsv($userId, $dateFrom, $dateTo);
        }

        $budgetService = new BudgetService($db);
        $reportService = new DashboardReportService($db, $budgetService);
        $report = $reportService->getCashflowReport($userId, $dateFrom, $dateTo);
    } catch (Throwable $e) {
        $feedback = $e->getMessage();
    }
}

$maxChartVal = 15000000.0;
foreach ($report['series'] as $pt) {
    $maxChartVal = max($maxChartVal, (float)$pt['income'], (float)$pt['expense']);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Báo Cáo Tổng quan Thu - Chi - Quản lý chi tiêu cá nhân</title>
  <link rel="stylesheet" href="css/reports.css" />
</head>
<body class="reports-body">
  <div class="app-layout">
    <!-- Sidebar trái -->
    <aside class="sidebar">
      <div class="sidebar-top">
        <div class="brand-title">Quản lý chi tiêu<br />cá nhân</div>

        <nav class="sidebar-nav" aria-label="Điều hướng chính">
          <a href="dashboard.php" class="nav-item">
            <span class="nav-icon" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="4" width="18" height="16" rx="2" />
                <line x1="3" y1="10" x2="21" y2="10" />
                <line x1="9" y1="10" x2="9" y2="20" />
              </svg>
            </span>
            <span>Bảng điều khiển</span>
          </a>

          <a href="history.php" class="nav-item">
            <span class="nav-icon" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="9" />
                <polyline points="12 7 12 12 15 14" />
              </svg>
            </span>
            <span>Lịch sử giao dịch</span>
          </a>

          <a href="wallets.php" class="nav-item" data-nav="wallets">
            <span class="nav-icon" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="5" width="18" height="14" rx="2" />
                <line x1="3" y1="10" x2="21" y2="10" />
              </svg>
            </span>
            <span>Quản lý ví<br />nguồn tiền</span>
          </a>

          <a href="categories.php" class="nav-item">
            <span class="nav-icon" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7z" />
              </svg>
            </span>
            <span>Quản lý danh mục</span>
          </a>

          <a href="budgets.php" class="nav-item">
            <span class="nav-icon s-icon" aria-hidden="true">S</span>
            <span>Ngân sách</span>
          </a>

          <a href="reports.php" class="nav-item active">
            <span class="nav-icon" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="4" y1="4" x2="4" y2="20" />
                <line x1="4" y1="20" x2="20" y2="20" />
                <line x1="9" y1="10" x2="9" y2="17" />
                <line x1="14" y1="7" x2="14" y2="17" />
                <line x1="19" y1="12" x2="19" y2="17" />
              </svg>
            </span>
            <span>Báo cáo</span>
          </a>
        </nav>
      </div>

      <div class="sidebar-bottom">
        <a href="profile.php?logout=1" class="nav-item logout-item" id="logoutLink">
          <span class="nav-icon" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M10 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h5" />
              <polyline points="15 16 20 12 15 8" />
              <line x1="20" y1="12" x2="9" y2="12" />
            </svg>
          </span>
          <span>Đăng xuất</span>
        </a>
      </div>
    </aside>

    <!-- Nội dung chính -->
    <main class="main-content">
      <header class="page-header">
        <h1>Báo Cáo Tổng quan Thu - Chi</h1>

        <a
          href="reports.php?export=csv&date_from=<?= urlencode($dateFrom) ?>&date_to=<?= urlencode($dateTo) ?>"
          class="btn-export"
          id="exportReportBtn"
        >
          <span aria-hidden="true">⤓</span>
          <span>Xuất dữ liệu</span>
        </a>
      </header>

      <?php if ($feedback !== ''): ?>
        <p style="color:#dc2626;font-size:13px;margin-bottom:12px;"><?= htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8') ?></p>
      <?php endif; ?>

      <!-- Thanh bộ lọc thời gian -->
      <section class="period-bar" aria-label="Bộ lọc thời gian">
        <a href="reports.php?period=week" class="period-pill <?= $period === 'week' ? 'active' : '' ?>">Tuần này</a>
        <a href="reports.php?period=month" class="period-pill <?= $period === 'month' ? 'active' : '' ?>">Tháng này</a>
        <a href="reports.php?period=prev-month" class="period-pill <?= $period === 'prev-month' ? 'active' : '' ?>">Tháng trước</a>
        <a href="reports.php?period=year" class="period-pill <?= $period === 'year' ? 'active' : '' ?>">Năm nay</a>

        <div
          class="custom-date-box"
          id="customDateBox"
          data-from="<?= htmlspecialchars($dateFrom, ENT_QUOTES, 'UTF-8') ?>"
          data-to="<?= htmlspecialchars($dateTo, ENT_QUOTES, 'UTF-8') ?>"
          title="Tùy chỉnh khoảng ngày"
        >
          <div class="custom-date-text">
            <span>Tùy chỉnh ngày...</span>
            <strong id="dateRangeText">
              <?= htmlspecialchars(date('d/m/Y', strtotime($dateFrom)) . ' - ' . date('d/m/Y', strtotime($dateTo)), ENT_QUOTES, 'UTF-8') ?>
            </strong>
          </div>
          <span class="calendar-icon" aria-hidden="true">📅</span>
        </div>
      </section>

      <!-- 3 thẻ tổng hợp -->
      <section class="kpi-grid">
        <article class="kpi-card kpi-income">
          <div class="kpi-label">Tổng thu</div>
          <div class="kpi-value" id="totalIncomeVal">+<?= number_format((float)$report['total_income'], 0, ',', '.') ?> đ</div>
        </article>

        <article class="kpi-card kpi-expense">
          <div class="kpi-label">Tổng chi</div>
          <div class="kpi-value" id="totalExpenseVal">-<?= number_format((float)$report['total_expense'], 0, ',', '.') ?> đ</div>
        </article>

        <article class="kpi-card kpi-reserve">
          <div class="kpi-label">Số dư dự phòng</div>
          <div class="kpi-value" id="reserveBalanceVal">
            = <?= $report['net_balance'] >= 0 ? '+' : '' ?><?= number_format((float)$report['net_balance'], 0, ',', '.') ?> đ
          </div>
          <div class="kpi-sub"><?= htmlspecialchars((string)$report['evaluation'], ENT_QUOTES, 'UTF-8') ?></div>
        </article>
      </section>

      <!-- Biểu đồ so sánh Thu & Chi -->
      <section class="chart-card">
        <div class="chart-card-head">
          <h2>Biểu đồ so sánh Thu &amp; Chi</h2>

          <div class="chart-legend">
            <span class="legend-item">
              <i class="legend-dot dot-blue"></i>
              <span>Tổng thu</span>
            </span>
            <span class="legend-item">
              <i class="legend-dot dot-red"></i>
              <span>Tổng chi</span>
            </span>
          </div>
        </div>

        <div class="chart-body">
          <div class="y-axis">
            <span><?= number_format($maxChartVal, 0, ',', '.') ?> đ</span>
            <span><?= number_format($maxChartVal * 2 / 3, 0, ',', '.') ?> đ</span>
            <span><?= number_format($maxChartVal / 3, 0, ',', '.') ?> đ</span>
            <span>0 đ</span>
          </div>

          <div class="plot-area">
            <div class="grid-lines" aria-hidden="true">
              <div class="grid-line"></div>
              <div class="grid-line"></div>
              <div class="grid-line"></div>
              <div class="grid-line"></div>
            </div>

            <div class="bars-container" id="barsContainer"></div>
          </div>
        </div>
      </section>
    </main>
  </div>

  <script>
    window.__REPORT_SERIES__ = <?= json_encode($report['series'] ?? [], JSON_UNESCAPED_UNICODE) ?>;
  </script>
  <script src="js/reports.js"></script>
</body>
</html>
