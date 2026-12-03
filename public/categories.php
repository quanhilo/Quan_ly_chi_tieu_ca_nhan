<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Common/OwnershipGuard.php';
require_once __DIR__ . '/../src/category.php';

$sessionUser = $_SESSION['user'] ?? null;
$userId = is_array($sessionUser) ? (int)($sessionUser['user_id'] ?? 0) : 0;

if ($userId <= 0 && PHP_SAPI !== 'cli') {
    header('Location: login.php');
    exit;
}

$activeTab = ($_GET['type'] ?? 'Chi') === 'Thu' ? 'Thu' : 'Chi';
$search = trim((string)($_GET['search'] ?? ''));
$summary = ['total' => 0, 'expense_count' => 0, 'income_count' => 0];
$categories = [];
$feedback = '';

if ($userId > 0) {
    try {
        $db = Database::getConnection();
        $categoryService = new CategoryService($db);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';
            if ($action === 'create') {
                $categoryService->create($userId, [
                    'name'  => trim((string)($_POST['name'] ?? '')),
                    'type'  => $_POST['type'] ?? 'Chi',
                    'color' => $_POST['color'] ?? '#f97316',
                ]);
                $activeTab = ($_POST['type'] ?? 'Chi') === 'Thu' ? 'Thu' : 'Chi';
                header('Location: categories.php?type=' . urlencode($activeTab));
                exit;
            } elseif ($action === 'update') {
                $catId = (int)($_POST['category_id'] ?? 0);
                $categoryService->update($userId, $catId, [
                    'name'  => trim((string)($_POST['name'] ?? '')),
                    'color' => $_POST['color'] ?? '#f97316',
                ]);
                header('Location: categories.php?type=' . urlencode($activeTab));
                exit;
            } elseif ($action === 'delete') {
                $catId = (int)($_POST['category_id'] ?? 0);
                try {
                    $categoryService->deleteOrMerge($userId, $catId, 'DELETE');
                } catch (RuntimeException) {
                    $categoryService->deleteOrMerge($userId, $catId, 'HIDE');
                }
                header('Location: categories.php?type=' . urlencode($activeTab));
                exit;
            }
        }

        $data = $categoryService->getUserCategories($userId, $activeTab, $search);
        $summary = $data['summary'] ?? $summary;
        $categories = $data['categories'] ?? [];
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
  <title>Quản lý Danh mục cá nhân - Quản lý chi tiêu cá nhân</title>
  <link rel="stylesheet" href="css/categories.css" />
</head>
<body class="cat-body">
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

          <a href="categories.php" class="nav-item active">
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
          <h1>Quản lý Danh mục cá nhân</h1>
          <p>Tạo và sắp xếp các danh mục thu, chi của bạn</p>
        </div>

        <button type="button" class="btn-add-cat" id="openAddCatBtn">+ Thêm danh mục mới</button>
      </header>

      <?php if ($feedback !== ''): ?>
        <p style="color:#dc2626;font-size:13px;margin-bottom:12px;"><?= htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8') ?></p>
      <?php endif; ?>

      <!-- Thẻ thống kê danh mục -->
      <section class="summary-banner">
        <div class="summary-stat first-stat">
          <span class="summary-badge-icon" aria-hidden="true">▦</span>
          <div>
            <div class="stat-label">Tổng số danh mục</div>
            <div class="stat-num" id="totalCount"><?= str_pad((string)$summary['total'], 2, '0', STR_PAD_LEFT) ?> danh mục</div>
          </div>
        </div>

        <div class="summary-stat">
          <div class="stat-label">Danh mục chi</div>
          <div class="stat-num orange" id="expenseCount"><?= str_pad((string)$summary['expense_count'], 2, '0', STR_PAD_LEFT) ?></div>
        </div>

        <div class="summary-stat">
          <div class="stat-label">Danh mục thu</div>
          <div class="stat-num green" id="incomeCount"><?= str_pad((string)$summary['income_count'], 2, '0', STR_PAD_LEFT) ?></div>
        </div>

        <div class="summary-hint">
          Bạn có thể chỉnh sửa hoặc xóa danh mục bất kỳ lúc nào.
        </div>
      </section>

      <!-- Thanh tìm kiếm + Tab Danh mục Chi / Danh mục Thu -->
      <section class="toolbar-row">
        <div class="search-box">
          <span class="search-icon" aria-hidden="true">🔍</span>
          <input type="text" id="catSearchInput" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="Tìm kiếm danh mục..." aria-label="Tìm kiếm danh mục" />
        </div>

        <div class="tab-bar" role="tablist">
          <a href="categories.php?type=Chi" class="tab-btn <?= $activeTab === 'Chi' ? 'active' : '' ?>">Danh mục Chi</a>
          <a href="categories.php?type=Thu" class="tab-btn <?= $activeTab === 'Thu' ? 'active' : '' ?>">Danh mục Thu</a>
        </div>
      </section>

      <div class="group-header">
        <h2 id="groupTitle"><?= $activeTab === 'Chi' ? 'Danh mục chi tiêu' : 'Danh mục thu nhập' ?></h2>
        <p id="groupSub"><?= $activeTab === 'Chi' ? 'Các nhóm chi tiêu thường dùng' : 'Các nguồn thu nhập cá nhân' ?></p>
      </div>

      <!-- Lưới thẻ danh mục -->
      <section class="cat-grid" id="catGrid">
        <?php foreach ($categories as $cat): ?>
          <article class="cat-card" data-name="<?= htmlspecialchars((string)$cat['name'], ENT_QUOTES, 'UTF-8') ?>">
            <div class="cat-actions">
              <button
                type="button"
                class="card-action-btn"
                title="Chỉnh sửa"
                data-edit-cat="<?= (int)$cat['category_id'] ?>"
                data-name="<?= htmlspecialchars((string)$cat['name'], ENT_QUOTES, 'UTF-8') ?>"
                data-type="<?= htmlspecialchars((string)$cat['type'], ENT_QUOTES, 'UTF-8') ?>"
                data-color="<?= htmlspecialchars((string)($cat['color'] ?? '#f97316'), ENT_QUOTES, 'UTF-8') ?>"
              >✎</button>
              <form method="POST" action="categories.php?type=<?= urlencode($activeTab) ?>" onsubmit="return confirm('Xóa hoặc ẩn danh mục này?');" style="display:inline;">
                <input type="hidden" name="action" value="delete" />
                <input type="hidden" name="category_id" value="<?= (int)$cat['category_id'] ?>" />
                <button type="submit" class="card-action-btn" title="Xóa">✕</button>
              </form>
            </div>
            <div class="cat-circle-icon" style="background-color: <?= htmlspecialchars((string)($cat['color'] ?? '#f97316'), ENT_QUOTES, 'UTF-8') ?>22;">
              <?= $activeTab === 'Thu' ? '💰' : '🏷' ?>
            </div>
            <div class="cat-info">
              <h3><?= htmlspecialchars((string)$cat['name'], ENT_QUOTES, 'UTF-8') ?></h3>
              <span><?= htmlspecialchars((string)$cat['type'], ENT_QUOTES, 'UTF-8') ?></span>
            </div>
          </article>
        <?php endforeach; ?>
      </section>
    </main>
  </div>

  <!-- Modal thêm / sửa danh mục -->
  <div class="modal-backdrop" id="catModal" hidden>
    <div class="modal-card">
      <div class="modal-head">
        <h3 id="catModalTitle">Thêm danh mục mới</h3>
        <button type="button" class="modal-close" id="closeCatModal" aria-label="Đóng">✕</button>
      </div>
      <form id="catForm" method="POST" action="categories.php?type=<?= urlencode($activeTab) ?>">
        <input type="hidden" name="action" id="catActionInput" value="create" />
        <input type="hidden" name="category_id" id="editCatId" value="" />
        <div class="modal-field">
          <label for="catNameInput">Tên danh mục</label>
          <input type="text" id="catNameInput" name="name" placeholder="Ví dụ: Ăn uống" required />
        </div>
        <div class="modal-field">
          <label for="catTypeSelect">Loại danh mục</label>
          <select id="catTypeSelect" name="type" data-default="<?= htmlspecialchars($activeTab, ENT_QUOTES, 'UTF-8') ?>">
            <option value="Chi" <?= $activeTab === 'Chi' ? 'selected' : '' ?>>Danh mục chi</option>
            <option value="Thu" <?= $activeTab === 'Thu' ? 'selected' : '' ?>>Danh mục thu</option>
          </select>
        </div>
        <div class="modal-field">
          <label for="catColorSelect">Màu biểu tượng</label>
          <select id="catColorSelect" name="color">
            <option value="#f97316">Cam</option>
            <option value="#22c55e">Xanh lá</option>
            <option value="#1d9bf0">Xanh dương</option>
            <option value="#f43f5e">Đỏ hồng</option>
            <option value="#9333ea">Tím</option>
            <option value="#0d9488">Xanh ngọc</option>
            <option value="#eab308">Vàng</option>
            <option value="#ec4899">Hồng</option>
            <option value="#9ca3af">Xám</option>
          </select>
        </div>
        <div class="modal-actions">
          <button type="submit" class="btn-add-cat">Lưu danh mục</button>
        </div>
      </form>
    </div>
  </div>

  <script src="js/categories.js"></script>
</body>
</html>
