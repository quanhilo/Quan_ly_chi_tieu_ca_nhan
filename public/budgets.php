<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Common/OwnershipGuard.php';
require_once __DIR__ . '/../src/budget.php';
require_once __DIR__ . '/../src/category.php';

$sessionUser = $_SESSION['user'] ?? null;
$userId = is_array($sessionUser) ? (int)($sessionUser['user_id'] ?? 0) : 0;

if ($userId <= 0 && PHP_SAPI !== 'cli') {
    header('Location: login.php');
    exit;
}

$periodFilter = (string)($_GET['period'] ?? 'all');
$statusFilter = (string)($_GET['status'] ?? 'all');
$budgets = [];
$expenseCategories = [];
$feedback = '';

if ($userId > 0) {
    try {
        $db = Database::getConnection();
        $budgetService = new BudgetService($db);
        $categoryService = new CategoryService($db);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';
            if ($action === 'create') {
                $catId = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
                $budgetService->create($userId, [
                    'category_id'  => $catId,
                    'amount_limit' => (float)($_POST['amount_limit'] ?? 0),
                    'period'       => $_POST['period'] ?? 'Hàng tháng',
                ]);
                header('Location: budgets.php');
                exit;
            } elseif ($action === 'update') {
                $budgetId = (int)($_POST['budget_id'] ?? 0);
                $budgetService->update($userId, $budgetId, [
                    'amount_limit' => (float)($_POST['amount_limit'] ?? 0),
                    'period'       => $_POST['period'] ?? 'Hàng tháng',
                ]);
                header('Location: budgets.php');
                exit;
            } elseif ($action === 'delete') {
                $budgetId = (int)($_POST['budget_id'] ?? 0);
                $budgetService->delete($userId, $budgetId);
                header('Location: budgets.php');
                exit;
            }
        }

        $allBudgets = $budgetService->getCurrentBudgets($userId);
        foreach ($allBudgets as $b) {
            if ($periodFilter !== 'all' && ($b['period'] ?? '') !== $periodFilter) {
                continue;
            }
            if ($statusFilter !== 'all' && ($b['status_level'] ?? '') !== $statusFilter) {
                continue;
            }
            $budgets[] = $b;
        }
        $expenseCategories = $categoryService->getUserCategories($userId, 'Chi')['categories'] ?? [];
    } catch (Throwable $e) {
        $feedback = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Quản lý Ngân sách - Quản lý chi tiêu cá nhân</title>
  <link rel="stylesheet" href="css/budgets.css" />
</head>
<body class="budgets-body">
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

          <a href="budgets.php" class="nav-item active">
            <span class="nav-icon s-icon" aria-hidden="true">S</span>
            <span>Ngân sách</span>
          </a>

          <a href="reports.php" class="nav-item">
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
        <div>
          <h1>Quản lý Ngân sách</h1>
          <p id="greetingUser">Xin chào, <?= htmlspecialchars((string)($sessionUser['full_name'] ?? 'bạn'), ENT_QUOTES, 'UTF-8') ?>!</p>
        </div>

        <div class="cycle-note" id="cycleDisplay">Tháng <?= date('m/Y') ?></div>
      </header>

      <?php if ($feedback !== ''): ?>
        <p style="color:#dc2626;font-size:13px;margin-bottom:12px;"><?= htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8') ?></p>
      <?php endif; ?>

      <!-- Bộ lọc & nút thêm ngân sách -->
      <form class="filter-controls" id="budgetFilterForm" method="GET" action="budgets.php">
        <div class="filter-group">
          <label for="cycleSelect">Chu kỳ</label>
          <select id="cycleSelect" name="period" class="pill-select">
            <option value="all" <?= $periodFilter === 'all' ? 'selected' : '' ?>>Tất cả</option>
            <option value="Hàng tháng" <?= $periodFilter === 'Hàng tháng' ? 'selected' : '' ?>>Hàng tháng</option>
            <option value="Hàng tuần" <?= $periodFilter === 'Hàng tuần' ? 'selected' : '' ?>>Hàng tuần</option>
          </select>
        </div>

        <div class="filter-group">
          <label for="statusFilter">Trạng thái</label>
          <select id="statusFilter" name="status" class="pill-select">
            <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Tất cả</option>
            <option value="SAFE" <?= $statusFilter === 'SAFE' ? 'selected' : '' ?>>An toàn</option>
            <option value="WARNING" <?= $statusFilter === 'WARNING' ? 'selected' : '' ?>>Cảnh báo</option>
            <option value="DANGER" <?= $statusFilter === 'DANGER' ? 'selected' : '' ?>>Nguy hiểm / Vượt mức</option>
          </select>
        </div>

        <button type="button" class="btn-add-budget" id="openAddBudgetBtn">+ Thêm ngân sách</button>
      </form>

      <h2 class="list-heading">Danh sách</h2>

      <!-- Danh sách thẻ ngân sách -->
      <section class="budget-list" id="budgetList">
        <?php if (empty($budgets)): ?>
          <p style="color:#6b7280;font-size:13px;">Chưa có ngân sách nào.</p>
        <?php else: ?>
          <?php foreach ($budgets as $b): ?>
            <?php
              $pct = (float)$b['percentage'];
              $cls = 'safe';
              $badgeText = 'An toàn';
              if ($pct >= 100) {
                  $cls = 'exceeded';
                  $badgeText = 'Đã vượt';
              } elseif ($pct >= 90) {
                  $cls = 'near-limit';
                  $badgeText = 'Sắp vượt mức';
              } elseif ($pct >= 70) {
                  $cls = 'warning';
                  $badgeText = 'Cảnh báo';
              }
            ?>
            <article class="budget-card">
              <div class="budget-icon-box" aria-hidden="true">💼</div>

              <div class="budget-body">
                <div class="budget-top-line">
                  <div class="budget-title">
                    <?= htmlspecialchars((string)$b['category_name'], ENT_QUOTES, 'UTF-8') ?>
                    <small style="font-weight:400;color:#4b5563;">(<?= htmlspecialchars((string)$b['period'], ENT_QUOTES, 'UTF-8') ?>)</small>
                  </div>
                  <span class="status-badge <?= $cls ?>"><?= $badgeText ?></span>
                </div>

                <div class="budget-sub-line">
                  <span class="spent-text">
                    Đã chi: <strong><?= number_format((float)$b['spent_amount'], 0, ',', '.') ?>đ</strong> / <?= number_format((float)$b['amount_limit'], 0, ',', '.') ?>đ
                  </span>
                  <span class="percent-text"><?= $pct ?>%</span>
                </div>

                <div class="progress-track">
                  <div class="progress-fill <?= $cls ?>" style="width: <?= min(100, $pct) ?>%;"></div>
                </div>
              </div>

              <div class="budget-right">
                <div class="card-tools">
                  <button
                    type="button"
                    class="tool-btn"
                    title="Chỉnh sửa"
                    data-edit-budget="<?= (int)$b['budget_id'] ?>"
                    data-cat="<?= htmlspecialchars((string)($b['category_id'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    data-limit="<?= htmlspecialchars((string)$b['amount_limit'], ENT_QUOTES, 'UTF-8') ?>"
                    data-period="<?= htmlspecialchars((string)$b['period'], ENT_QUOTES, 'UTF-8') ?>"
                  >✎</button>
                  <form method="POST" action="budgets.php" onsubmit="return confirm('Xóa ngân sách này?');" style="display:inline;">
                    <input type="hidden" name="action" value="delete" />
                    <input type="hidden" name="budget_id" value="<?= (int)$b['budget_id'] ?>" />
                    <button type="submit" class="tool-btn" title="Xóa">🗑</button>
                  </form>
                </div>
                <div class="remain-text">
                  Còn lại:<br /><strong><?= number_format((float)$b['remaining_amount'], 0, ',', '.') ?>đ</strong>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </section>
    </main>
  </div>

  <!-- Modal thêm / sửa ngân sách -->
  <div class="modal-backdrop" id="budgetModal" hidden>
    <div class="modal-card">
      <div class="modal-head">
        <h3 id="budgetModalTitle">Thêm ngân sách</h3>
        <button type="button" class="modal-close" id="closeBudgetModal" aria-label="Đóng">✕</button>
      </div>
      <form id="budgetForm" method="POST" action="budgets.php">
        <input type="hidden" name="action" id="budgetActionInput" value="create" />
        <input type="hidden" name="budget_id" id="editBudgetId" value="" />

        <div class="modal-field">
          <label for="budgetCategoryInput">Danh mục Chi</label>
          <select id="budgetCategoryInput" name="category_id">
            <option value="">Tất cả khoản chi</option>
            <?php foreach ($expenseCategories as $c): ?>
              <option value="<?= (int)$c['category_id'] ?>"><?= htmlspecialchars((string)$c['name'], ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="modal-field">
          <label for="budgetLimitInput">Hạn mức (đ)</label>
          <input type="number" id="budgetLimitInput" name="amount_limit" placeholder="5000000" min="1" step="0.01" required />
        </div>

        <div class="modal-field">
          <label for="budgetPeriodInput">Chu kỳ</label>
          <select id="budgetPeriodInput" name="period">
            <option value="Hàng tháng">Hàng tháng</option>
            <option value="Hàng tuần">Hàng tuần</option>
          </select>
        </div>

        <div class="modal-actions">
          <button type="submit" class="btn-save-budget">Lưu ngân sách</button>
        </div>
      </form>
    </div>
  </div>

  <script src="js/budgets.js"></script>
</body>
</html>
