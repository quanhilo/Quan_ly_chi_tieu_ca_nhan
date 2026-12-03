<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Common/OwnershipGuard.php';
require_once __DIR__ . '/../src/Common/StorageService.php';
require_once __DIR__ . '/../src/budget.php';
require_once __DIR__ . '/../src/category.php';
require_once __DIR__ . '/../src/wallet.php';
require_once __DIR__ . '/../src/transaction.php';
require_once __DIR__ . '/../src/dashboard.php';
require_once __DIR__ . '/../src/nofication.php';

$sessionUser = $_SESSION['user'] ?? null;
$userId = is_array($sessionUser) ? (int)($sessionUser['user_id'] ?? 0) : 0;

if ($userId <= 0 && PHP_SAPI !== 'cli') {
    header('Location: login.php');
    exit;
}

$monthYm = $_GET['month'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $monthYm)) {
    $monthYm = date('Y-m');
}

$dashboard = [
    'total_balance'       => 0.0,
    'monthly_income'      => 0.0,
    'income_change_pct'   => 0.0,
    'monthly_expense'     => 0.0,
    'expense_change_pct'  => 0.0,
    'weekly_chart'        => [],
    'recent_transactions' => [],
    'budget_alerts'       => [],
];
$wallets = [];
$categories = [];
$unreadNotifCount = 0;
$feedback = '';

if ($userId > 0) {
    try {
        $db = Database::getConnection();
        $budgetService      = new BudgetService($db);
        $reportService      = new DashboardReportService($db, $budgetService);
        $walletService      = new WalletService($db);
        $categoryService    = new CategoryService($db);
        $transactionService = new TransactionService($db, $budgetService);
        $cmsService         = new CmsAndNotificationService($db);

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'quick_tx') {
            $txType = $_POST['type'] ?? 'Chi';
            $payload = [
                'type'             => $txType,
                'amount'           => (float)($_POST['amount'] ?? 0),
                'transaction_date' => date('Y-m-d H:i:s'),
                'category_id'      => !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null,
                'source_wallet_id' => !empty($_POST['source_wallet_id']) ? (int)$_POST['source_wallet_id'] : null,
                'target_wallet_id' => !empty($_POST['target_wallet_id']) ? (int)$_POST['target_wallet_id'] : null,
                'note'             => trim((string)($_POST['note'] ?? '')),
            ];
            $transactionService->create($userId, $payload);
            header('Location: dashboard.php?month=' . urlencode($monthYm));
            exit;
        }

        $dashboard = $reportService->getDashboard($userId, $monthYm);
        $wallets = $walletService->getAll($userId)['wallets'] ?? [];
        $categories = $categoryService->getUserCategories($userId)['categories'] ?? [];
        $notifs = $cmsService->getUserNotifications($userId);
        foreach ($notifs as $n) {
            if (empty($n['is_read'])) {
                $unreadNotifCount++;
            }
        }
    } catch (Throwable $e) {
        $feedback = $e->getMessage();
    }
}

$monthOptions = [];
for ($i = 0; $i < 6; $i++) {
    $ym = date('Y-m', strtotime("-{$i} month"));
    $monthOptions[$ym] = 'Tháng ' . date('m/Y', strtotime($ym . '-01'));
}
if (!isset($monthOptions[$monthYm])) {
    $monthOptions[$monthYm] = 'Tháng ' . date('m/Y', strtotime($monthYm . '-01'));
}

function fmtMoney(float $amount): string {
    return number_format($amount, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Bảng điều khiển - Quản lý chi tiêu cá nhân</title>
  <link rel="stylesheet" href="css/dashboard.css" />
</head>
<body class="dashboard-body">
  <div class="dashboard-layout">
    <!-- Sidebar trái -->
    <aside class="sidebar">
      <div class="sidebar-top">
        <div class="brand-title">Quản lý chi tiêu cá nhân</div>

        <nav class="sidebar-nav" aria-label="Điều hướng chính">
          <a href="dashboard.php" class="nav-item active">
            <span class="nav-icon" aria-hidden="true">▣</span>
            <span>Bảng điều khiển</span>
          </a>
          <a href="history.php" class="nav-item">
            <span class="nav-icon" aria-hidden="true">◔</span>
            <span>Lịch sử giao dịch</span>
          </a>
          <a href="wallets.php" class="nav-item" data-nav="wallets">
            <span class="nav-icon" aria-hidden="true">▭</span>
            <span>Quản lý ví nguồn tiền</span>
          </a>
          <a href="categories.php" class="nav-item">
            <span class="nav-icon" aria-hidden="true">◫</span>
            <span>Quản lý danh mục</span>
          </a>
          <a href="budgets.php" class="nav-item">
            <span class="nav-icon" aria-hidden="true">S</span>
            <span>Ngân sách</span>
          </a>
          <a href="reports.php" class="nav-item">
            <span class="nav-icon" aria-hidden="true">▤</span>
            <span>Báo cáo</span>
          </a>
        </nav>
      </div>

      <div class="sidebar-bottom">
        <a href="profile.php?logout=1" class="nav-item logout-item" id="logoutLink">
          <span class="nav-icon" aria-hidden="true">⇥</span>
          <span>Đăng xuất</span>
        </a>
      </div>
    </aside>

    <!-- Khu vực nội dung chính -->
    <main class="main-content">
      <header class="page-header">
        <div class="greeting-wrap">
          <h1>Bảng điều khiển</h1>
          <p id="greetingUser">Xin chào, <?= htmlspecialchars((string)($sessionUser['full_name'] ?? 'bạn'), ENT_QUOTES, 'UTF-8') ?>!</p>
        </div>

        <div class="header-actions">
          <select id="monthSelect" class="month-select" aria-label="Chọn tháng">
            <?php foreach ($monthOptions as $val => $label): ?>
              <option value="<?= htmlspecialchars($val, ENT_QUOTES, 'UTF-8') ?>" <?= $val === $monthYm ? 'selected' : '' ?>>
                <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
              </option>
            <?php endforeach; ?>
          </select>

          <button type="button" class="icon-btn" id="notifBtn" data-unread="<?= $unreadNotifCount ?>" title="Thông báo" aria-label="Thông báo">
            🔔
          </button>

          <a href="profile.php" class="avatar-btn" id="avatarLink" title="Hồ sơ cá nhân" aria-label="Hồ sơ cá nhân">
            👤
          </a>
        </div>
      </header>

      <?php if ($feedback !== ''): ?>
        <section class="alert-banner" role="alert">
          <span class="alert-icon" aria-hidden="true">⚠</span>
          <div class="alert-text"><?= htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8') ?></div>
        </section>
      <?php endif; ?>

      <!-- Cảnh báo ngân sách -->
      <?php if (!empty($dashboard['budget_alerts'])): ?>
        <?php $firstAlert = $dashboard['budget_alerts'][0]; ?>
        <section class="alert-banner" role="alert">
          <span class="alert-icon" aria-hidden="true">⚠</span>
          <div class="alert-text">
            <strong>Cảnh báo:</strong> Bạn đã chi tiêu đạt <?= htmlspecialchars((string)$firstAlert['percentage'], ENT_QUOTES, 'UTF-8') ?>% hạn mức Ngân sách <?= htmlspecialchars((string)$firstAlert['category_name'], ENT_QUOTES, 'UTF-8') ?>
            <span>(Đã tiêu: <?= fmtMoney((float)$firstAlert['spent_amount']) ?>đ trên hạn mức <?= fmtMoney((float)$firstAlert['amount_limit']) ?>đ)</span>
          </div>
        </section>
      <?php endif; ?>

      <!-- Tổng quan tài chính -->
      <section class="section-block">
        <div class="section-head">
          <h2>Tổng quan tài chính</h2>
          <button type="button" class="btn-add-tx" data-open-tx>+ Thêm giao dịch mới</button>
        </div>

        <div class="stat-grid">
          <article class="stat-card card-balance">
            <div class="stat-title">Tổng số dư</div>
            <div class="stat-sub">Tổng tài sản</div>
            <div class="stat-value"><?= fmtMoney((float)$dashboard['total_balance']) ?> ₫</div>
          </article>

          <article class="stat-card card-income">
            <div class="stat-title">Tổng thu</div>
            <div class="stat-value">+<?= fmtMoney((float)$dashboard['monthly_income']) ?> ₫</div>
            <div class="stat-sub"><?= htmlspecialchars((string)$dashboard['income_change_pct'], ENT_QUOTES, 'UTF-8') ?>% so với tháng trước</div>
          </article>

          <article class="stat-card card-expense">
            <div class="stat-title">Tổng chi</div>
            <div class="stat-value">-<?= fmtMoney((float)$dashboard['monthly_expense']) ?> ₫</div>
            <div class="stat-sub"><?= htmlspecialchars((string)$dashboard['expense_change_pct'], ENT_QUOTES, 'UTF-8') ?>% so với tháng trước</div>
          </article>
        </div>
      </section>

      <!-- Nội dung chính: Biểu đồ + Giao dịch gần đây -->
      <section class="section-block">
        <h2 class="main-section-title">Nội dung chính</h2>

        <div class="content-grid">
          <!-- Biểu đồ -->
          <div class="panel chart-panel">
            <div class="panel-header">
              <h3>Biểu đồ tóm tắt thu chi</h3>
              <div class="legend">
                <span class="legend-item"><i class="dot dot-dark"></i> Thu</span>
                <span class="legend-item"><i class="dot dot-gray"></i> Chi</span>
              </div>
            </div>

            <div class="chart-canvas-wrap">
              <canvas id="weeklyChart" width="460" height="210"></canvas>
            </div>
            <div class="chart-x-label">7 ngày gần nhất</div>
          </div>

          <!-- Giao dịch gần đây -->
          <div class="panel tx-panel">
            <div class="panel-header">
              <h3>Giao dịch gần đây</h3>
              <a href="history.php" class="view-all-link" id="viewAllTx">Xem tất cả</a>
            </div>

            <ul class="tx-list" id="recentTxList">
              <?php if (empty($dashboard['recent_transactions'])): ?>
                <li class="tx-item">
                  <div class="tx-name">Chưa có giao dịch nào.</div>
                </li>
              <?php else: ?>
                <?php foreach ($dashboard['recent_transactions'] as $tx): ?>
                  <?php
                    $isIncome = ($tx['type'] ?? '') === 'Thu';
                    $sign = $isIncome ? '+' : (($tx['type'] ?? '') === 'Chi' ? '-' : '');
                  ?>
                  <li class="tx-item">
                    <div class="tx-left">
                      <span class="tx-icon" aria-hidden="true"><?= $isIncome ? '▭' : '🛍' ?></span>
                      <div>
                        <div class="tx-name">
                          <a href="transaction-detail.php?id=<?= (int)$tx['transaction_id'] ?>">
                            <?= htmlspecialchars((string)$tx['category_name'], ENT_QUOTES, 'UTF-8') ?>
                          </a>
                        </div>
                        <div class="tx-time"><?= htmlspecialchars((string)$tx['transaction_date'], ENT_QUOTES, 'UTF-8') ?></div>
                      </div>
                    </div>
                    <div class="tx-right">
                      <div class="tx-amount <?= $isIncome ? 'income' : 'expense' ?>">
                        <?= $sign . fmtMoney((float)$tx['amount']) ?>đ
                      </div>
                      <div class="tx-wallet"><?= htmlspecialchars((string)($tx['wallet_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                  </li>
                <?php endforeach; ?>
              <?php endif; ?>
            </ul>

            <div class="tx-footer-btn">
              <button type="button" class="btn-add-tx" data-open-tx>+ Thêm giao dịch mới</button>
            </div>
          </div>
        </div>
      </section>
    </main>
  </div>

  <!-- Modal thêm giao dịch nhanh -->
  <div class="modal-backdrop" id="txModal" hidden>
    <div class="modal-card">
      <div class="modal-head">
        <h3>Thêm giao dịch mới</h3>
        <button type="button" class="modal-close" id="closeTxModal" aria-label="Đóng">✕</button>
      </div>
      <form id="quickTxForm" method="POST" action="dashboard.php?month=<?= urlencode($monthYm) ?>">
        <input type="hidden" name="action" value="quick_tx" />

        <div class="modal-field">
          <label for="txType">Loại giao dịch</label>
          <select id="txType" name="type">
            <option value="Chi">Chi tiêu</option>
            <option value="Thu">Thu nhập</option>
            <option value="Chuyển khoản">Chuyển khoản</option>
          </select>
        </div>

        <div class="modal-field" id="txCatWrap">
          <label for="txCategory">Danh mục</label>
          <select id="txCategory" name="category_id">
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int)$cat['category_id'] ?>" data-type="<?= htmlspecialchars((string)$cat['type'], ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars((string)$cat['name'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars((string)$cat['type'], ENT_QUOTES, 'UTF-8') ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="modal-field" id="txSourceWrap">
          <label for="txSourceWallet">Ví nguồn</label>
          <select id="txSourceWallet" name="source_wallet_id">
            <?php foreach ($wallets as $w): ?>
              <option value="<?= (int)$w['wallet_id'] ?>">
                <?= htmlspecialchars((string)$w['name'], ENT_QUOTES, 'UTF-8') ?> (<?= fmtMoney((float)$w['current_balance']) ?>đ)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="modal-field" id="txTargetWrap" hidden>
          <label for="txTargetWallet">Ví đích</label>
          <select id="txTargetWallet" name="target_wallet_id">
            <?php foreach ($wallets as $w): ?>
              <option value="<?= (int)$w['wallet_id'] ?>">
                <?= htmlspecialchars((string)$w['name'], ENT_QUOTES, 'UTF-8') ?> (<?= fmtMoney((float)$w['current_balance']) ?>đ)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="modal-field">
          <label for="txAmount">Số tiền (đ)</label>
          <input type="number" id="txAmount" name="amount" min="1" step="0.01" placeholder="Ví dụ: 50000" required />
        </div>

        <div class="modal-field">
          <label for="txTitle">Ghi chú</label>
          <input type="text" id="txTitle" name="note" placeholder="Ví dụ: Ăn trưa, Tiền điện..." />
        </div>

        <div class="modal-actions">
          <button type="submit" class="btn-add-tx">Lưu giao dịch</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    window.__WEEKLY_CHART__ = <?= json_encode($dashboard['weekly_chart'] ?? [], JSON_UNESCAPED_UNICODE) ?>;
  </script>
  <script src="js/dashboard.js"></script>
</body>
</html>
