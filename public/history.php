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

$sessionUser = $_SESSION['user'] ?? null;
$userId = is_array($sessionUser) ? (int)($sessionUser['user_id'] ?? 0) : 0;

if ($userId <= 0 && PHP_SAPI !== 'cli') {
    header('Location: login.php');
    exit;
}

$search = trim((string)($_GET['search'] ?? ''));
$categoryId = (string)($_GET['category_id'] ?? '');
$walletId = (string)($_GET['wallet_id'] ?? '');
$timeRange = (string)($_GET['time'] ?? 'this-month');
$txTypeFilter = (string)($_GET['type'] ?? '');
$minAmount = (string)($_GET['min_amount'] ?? '');
$maxAmount = (string)($_GET['max_amount'] ?? '');
$limit = max(6, min(100, (int)($_GET['limit'] ?? 6)));

$dateFrom = null;
$dateTo = null;
if ($timeRange === 'this-month') {
    $dateFrom = date('Y-m-01');
    $dateTo = date('Y-m-t');
} elseif ($timeRange === 'last-7-days') {
    $dateFrom = date('Y-m-d', strtotime('-6 days'));
    $dateTo = date('Y-m-d');
} elseif ($timeRange === 'last-month') {
    $dateFrom = date('Y-m-01', strtotime('first day of last month'));
    $dateTo = date('Y-m-t', strtotime('last day of last month'));
}

$history = ['total' => 0, 'has_more' => false, 'grouped' => [], 'items' => []];
$categories = [];
$wallets = [];
$feedback = '';

if ($userId > 0) {
    try {
        $db = Database::getConnection();
        $budgetService      = new BudgetService($db);
        $transactionService = new TransactionService($db, $budgetService);
        $categoryService    = new CategoryService($db);
        $walletService      = new WalletService($db);

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_tx') {
            $transactionService->create($userId, [
                'type'             => $_POST['type'] ?? 'Chi',
                'amount'           => (float)($_POST['amount'] ?? 0),
                'transaction_date' => date('Y-m-d H:i:s'),
                'category_id'      => !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null,
                'source_wallet_id' => !empty($_POST['source_wallet_id']) ? (int)$_POST['source_wallet_id'] : null,
                'target_wallet_id' => !empty($_POST['target_wallet_id']) ? (int)$_POST['target_wallet_id'] : null,
                'note'             => trim((string)($_POST['note'] ?? '')),
            ]);
            header('Location: history.php');
            exit;
        }

        $categories = $categoryService->getUserCategories($userId)['categories'] ?? [];
        $wallets = $walletService->getAll($userId)['wallets'] ?? [];

        $history = $transactionService->getHistory($userId, [
            'search'      => $search,
            'category_id' => $categoryId,
            'wallet_id'   => $walletId,
            'type'        => $txTypeFilter,
            'date_from'   => $dateFrom,
            'date_to'     => $dateTo,
            'min_amount'  => $minAmount,
            'max_amount'  => $maxAmount,
            'limit'       => $limit,
            'offset'      => 0,
        ]);
    } catch (Throwable $e) {
        $feedback = $e->getMessage();
    }
}

$nextQuery = $_GET;
$nextQuery['limit'] = $limit + 6;
$loadMoreUrl = 'history.php?' . http_build_query($nextQuery);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Lịch sử giao dịch - Quản lý chi tiêu cá nhân</title>
  <link rel="stylesheet" href="css/history.css" />
</head>
<body class="history-body">
  <div class="app-layout">
    <!-- Sidebar trái -->
    <aside class="sidebar">
      <div class="sidebar-top">
        <div class="brand-title">Quản lý chi tiêu cá nhân</div>

        <nav class="sidebar-nav" aria-label="Điều hướng chính">
          <a href="dashboard.php" class="nav-item">
            <span class="nav-icon" aria-hidden="true">▣</span>
            <span>Bảng điều khiển</span>
          </a>
          <a href="history.php" class="nav-item active">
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

    <!-- Nội dung chính -->
    <main class="main-content">
      <header class="page-header">
        <div>
          <h1>Lịch sử giao dịch</h1>
          <p id="greetingUser">Xin chào, <?= htmlspecialchars((string)($sessionUser['full_name'] ?? 'bạn'), ENT_QUOTES, 'UTF-8') ?>!</p>
        </div>

        <button type="button" class="btn-primary-blue" id="openAddTxBtn">+ Thêm giao dịch</button>
      </header>

      <?php if ($feedback !== ''): ?>
        <p style="color:#dc2626;font-size:13px;margin-bottom:12px;"><?= htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8') ?></p>
      <?php endif; ?>

      <!-- Thanh tìm kiếm & bộ lọc -->
      <form class="filter-bar" id="historyFilterForm" method="GET" action="history.php">
        <input type="hidden" name="limit" value="<?= $limit ?>" />
        <div class="filter-row-top">
          <div class="search-box">
            <span class="search-icon" aria-hidden="true">🔍</span>
            <input
              type="text"
              id="searchInput"
              name="search"
              value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
              placeholder="Tìm kiếm giao dịch, ghi chú........."
              aria-label="Tìm kiếm giao dịch, ghi chú"
            />
          </div>

          <div class="select-pill-wrap">
            <label for="categoryFilter">Danh mục:</label>
            <select id="categoryFilter" name="category_id" class="pill-select">
              <option value="">Tất cả</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= (int)$c['category_id'] ?>" <?= $categoryId === (string)$c['category_id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars((string)$c['name'], ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="select-pill-wrap">
            <label for="walletFilter">Ví:</label>
            <select id="walletFilter" name="wallet_id" class="pill-select">
              <option value="">Tất cả</option>
              <?php foreach ($wallets as $w): ?>
                <option value="<?= (int)$w['wallet_id'] ?>" <?= $walletId === (string)$w['wallet_id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars((string)$w['name'], ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="advanced-wrap">
            <button type="button" class="btn-filter-icon" id="toggleAdvancedBtn" title="Bộ lọc nâng cao">
              ⚙
            </button>
            <span class="advanced-label">Bộ lọc nâng cao</span>
          </div>
        </div>

        <div class="filter-row-sub">
          <div class="sub-filter">
            <label for="timeFilter">Thời gian:</label>
            <select id="timeFilter" name="time" class="pill-select">
              <option value="this-month" <?= $timeRange === 'this-month' ? 'selected' : '' ?>>Tháng này</option>
              <option value="last-7-days" <?= $timeRange === 'last-7-days' ? 'selected' : '' ?>>7 ngày qua</option>
              <option value="last-month" <?= $timeRange === 'last-month' ? 'selected' : '' ?>>Tháng trước</option>
              <option value="all" <?= $timeRange === 'all' ? 'selected' : '' ?>>Tất cả</option>
            </select>
          </div>

          <div class="sub-filter">
            <label for="typeFilter">Loại:</label>
            <select id="typeFilter" name="type" class="pill-select">
              <option value="">Tất cả</option>
              <option value="Chi" <?= $txTypeFilter === 'Chi' ? 'selected' : '' ?>>Chi tiêu</option>
              <option value="Thu" <?= $txTypeFilter === 'Thu' ? 'selected' : '' ?>>Thu nhập</option>
              <option value="Chuyển khoản" <?= $txTypeFilter === 'Chuyển khoản' ? 'selected' : '' ?>>Chuyển khoản</option>
            </select>
          </div>
        </div>

        <div class="advanced-panel" id="advancedPanel" <?= ($minAmount === '' && $maxAmount === '') ? 'hidden' : '' ?>>
          <div class="adv-field">
            <label for="minAmount">Số tiền từ (đ)</label>
            <input type="number" id="minAmount" name="min_amount" value="<?= htmlspecialchars($minAmount, ENT_QUOTES, 'UTF-8') ?>" placeholder="0" min="0" />
          </div>
          <div class="adv-field">
            <label for="maxAmount">Đến (đ)</label>
            <input type="number" id="maxAmount" name="max_amount" value="<?= htmlspecialchars($maxAmount, ENT_QUOTES, 'UTF-8') ?>" placeholder="10000000" min="0" />
          </div>
          <button type="submit" class="btn-primary-blue">Áp dụng</button>
          <a href="history.php" class="btn-reset-filter" id="resetFilterBtn">Xóa lọc</a>
        </div>
      </form>

      <!-- Danh sách giao dịch theo ngày -->
      <section class="tx-groups" id="txGroupsContainer">
        <?php if (empty($history['grouped'])): ?>
          <p style="color:#6b7280;font-size:13px;padding:16px 0;">Không có giao dịch nào phù hợp.</p>
        <?php else: ?>
          <?php foreach ($history['grouped'] as $dateKey => $rows): ?>
            <div class="date-group">
              <h2 class="date-heading"><?= htmlspecialchars(date('d/m/Y', strtotime((string)$dateKey)), ENT_QUOTES, 'UTF-8') ?></h2>
              <?php foreach ($rows as $tx): ?>
                <?php
                  $isIncome = ($tx['type'] ?? '') === 'Thu';
                  $sign = $isIncome ? '+' : (($tx['type'] ?? '') === 'Chi' ? '-' : '');
                  $walletLabel = ($tx['type'] ?? '') === 'Thu'
                    ? ($tx['target_wallet_name'] ?? '')
                    : (($tx['type'] ?? '') === 'Chi'
                        ? ($tx['source_wallet_name'] ?? '')
                        : (($tx['source_wallet_name'] ?? '') . ' → ' . ($tx['target_wallet_name'] ?? '')));
                  $timeStr = substr((string)$tx['transaction_date'], 11, 5);
                ?>
                <div class="tx-row">
                  <div class="tx-left">
                    <span class="row-plus"><?= $isIncome ? '+' : '-' ?></span>
                    <div class="cat-badge">
                      <span class="cat-icon"><?= $isIncome ? '💰' : '🧾' ?></span>
                      <span class="cat-name"><?= htmlspecialchars((string)$tx['category_name'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                  </div>
                  <div class="tx-time"><?= htmlspecialchars($timeStr, ENT_QUOTES, 'UTF-8') ?></div>
                  <div class="tx-wallet"><?= htmlspecialchars($walletLabel, ENT_QUOTES, 'UTF-8') ?></div>
                  <div class="tx-amount <?= $isIncome ? 'income' : 'expense' ?>">
                    <?= $sign . number_format((float)$tx['amount'], 0, ',', '.') ?>đ
                  </div>
                  <a href="transaction-detail.php?id=<?= (int)$tx['transaction_id'] ?>" class="more-btn" aria-label="Chi tiết giao dịch">•••</a>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </section>

      <?php if (!empty($history['has_more'])): ?>
        <div class="load-more-wrap">
          <a href="<?= htmlspecialchars($loadMoreUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn-load-more" id="loadMoreBtn">
            Xem thêm (<?= count($history['items']) ?> trên <?= (int)$history['total'] ?> giao dịch)
          </a>
        </div>
      <?php endif; ?>
    </main>
  </div>

  <!-- Modal thêm giao dịch -->
  <div class="modal-backdrop" id="addTxModal" hidden>
    <div class="modal-card">
      <div class="modal-head">
        <h3>Thêm giao dịch</h3>
        <button type="button" class="modal-close" id="closeModalBtn" aria-label="Đóng">✕</button>
      </div>
      <form id="addTxForm" method="POST" action="history.php">
        <input type="hidden" name="action" value="create_tx" />

        <div class="modal-field">
          <label for="newType">Loại</label>
          <select id="newType" name="type">
            <option value="Chi">Chi tiêu (-)</option>
            <option value="Thu">Thu nhập (+)</option>
            <option value="Chuyển khoản">Chuyển khoản</option>
          </select>
        </div>

        <div class="modal-field" id="newCatWrap">
          <label for="newCategory">Danh mục</label>
          <select id="newCategory" name="category_id">
            <?php foreach ($categories as $c): ?>
              <option value="<?= (int)$c['category_id'] ?>" data-type="<?= htmlspecialchars((string)$c['type'], ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars((string)$c['name'], ENT_QUOTES, 'UTF-8') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="modal-field" id="newSourceWrap">
          <label for="newSourceWallet">Ví nguồn</label>
          <select id="newSourceWallet" name="source_wallet_id">
            <?php foreach ($wallets as $w): ?>
              <option value="<?= (int)$w['wallet_id'] ?>"><?= htmlspecialchars((string)$w['name'], ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="modal-field" id="newTargetWrap" hidden>
          <label for="newTargetWallet">Ví đích</label>
          <select id="newTargetWallet" name="target_wallet_id">
            <?php foreach ($wallets as $w): ?>
              <option value="<?= (int)$w['wallet_id'] ?>"><?= htmlspecialchars((string)$w['name'], ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="modal-field">
          <label for="newAmount">Số tiền (đ)</label>
          <input type="number" id="newAmount" name="amount" placeholder="50000" min="1" step="0.01" required />
        </div>

        <div class="modal-field">
          <label for="newNote">Ghi chú</label>
          <input type="text" id="newNote" name="note" placeholder="Ghi chú giao dịch..." />
        </div>

        <div class="modal-actions">
          <button type="submit" class="btn-primary-blue">Thêm</button>
        </div>
      </form>
    </div>
  </div>

  <script src="js/history.js"></script>
</body>
</html>
