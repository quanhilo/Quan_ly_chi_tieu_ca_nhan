<?php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';

$keyword = trim((string)($_GET['q'] ?? ''));
$statusFilter = (string)($_GET['status'] ?? 'all');
$sortFilter = (string)($_GET['sort'] ?? 'default');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

$toastMsg = $_SESSION['admin_toast'] ?? '';
unset($_SESSION['admin_toast']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_lock') {
    $targetUserId = (int)($_POST['user_id'] ?? 0);
    $lock = ((string)($_POST['lock'] ?? '1')) === '1';
    $reason = trim((string)($_POST['reason'] ?? ''));

    try {
        $adminService->toggleUserLock($adminId, $targetUserId, $lock, $reason);
        $_SESSION['admin_toast'] = $lock ? 'Đã khoá tài khoản thành công.' : 'Đã mở khoá tài khoản thành công.';
    } catch (Throwable $e) {
        $_SESSION['admin_toast'] = 'Lỗi: ' . $e->getMessage();
    }

    $query = http_build_query([
        'q'      => $keyword,
        'status' => $statusFilter,
        'sort'   => $sortFilter,
        'page'   => $page,
    ]);
    header('Location: users.php?' . $query);
    exit;
}

$statusMap = [
    'active' => 'Active',
    'locked' => 'Locked',
];
$dbStatus = $statusMap[$statusFilter] ?? null;

$allUsers = [];
$filteredUsers = [];
try {
    $allUsers = $adminService->getUsersList('', null, 'default');
    $filteredUsers = $adminService->getUsersList($keyword, $dbStatus, $sortFilter);
} catch (Throwable $e) {
    $toastMsg = 'Không thể tải danh sách người dùng: ' . $e->getMessage();
}

$totalUsersCount = count($allUsers);
$activeUsersCount = 0;
$lockedUsersCount = 0;
foreach ($allUsers as $u) {
    if (($u['status'] ?? '') === 'Active') {
        $activeUsersCount++;
    } elseif (($u['status'] ?? '') === 'Locked') {
        $lockedUsersCount++;
    }
}

$totalFiltered = count($filteredUsers);
$totalPages = max(1, (int)ceil($totalFiltered / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;
$pagedUsers = array_slice($filteredUsers, $offset, $perPage);

$baseQueryParams = [
    'q'      => $keyword,
    'status' => $statusFilter,
    'sort'   => $sortFilter,
];
$prevUrl = 'users.php?' . http_build_query(array_merge($baseQueryParams, ['page' => max(1, $page - 1)]));
$nextUrl = 'users.php?' . http_build_query(array_merge($baseQueryParams, ['page' => min($totalPages, $page + 1)]));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Quản lý Tài Khoản User</title>
  <link rel="stylesheet" href="style.css" />
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
  <div class="app-container">
    <!-- SIDEBAR -->
    <aside class="sidebar">
      <div class="brand-title">Quản lý chi tiêu<br />cá nhân</div>
      <nav class="nav-menu">
        <a href="dashboard.php" class="nav-item">
          <i data-lucide="layout-panel-top"></i>
          <span>Bảng điều khiển<br />Quản trị</span>
        </a>
        <a href="users.php" class="nav-item active">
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
        <h1>Quản lý Tài Khoản User</h1>
        <p class="subtitle">Danh sách người dùng hệ thống và các thao tác vận hành (Khoá / Mở khoá tài khoản).</p>
      </header>

      <!-- 3 THẺ THỐNG KÊ -->
      <div class="stats-grid-3">
        <div class="stat-card">
          <div class="stat-label-lg">Tổng người dùng</div>
          <div class="stat-value-lg" id="total-users-count"><?= $totalUsersCount ?></div>
        </div>
        <div class="stat-card">
          <div class="stat-header-inline">
            <span class="status-dot green"></span>
            <span class="stat-label-lg">Đang hoạt động</span>
            <span class="mini-pill green" id="active-users-pill"><?= $activeUsersCount ?></span>
          </div>
          <div class="stat-value-lg" id="active-users-count"><?= $activeUsersCount ?></div>
        </div>
        <div class="stat-card">
          <div class="stat-header-inline">
            <span class="status-dot red"></span>
            <span class="stat-label-lg">Đã khoá</span>
            <span class="mini-pill red" id="locked-users-pill"><?= $lockedUsersCount ?></span>
          </div>
          <div class="stat-value-lg" id="locked-users-count"><?= $lockedUsersCount ?></div>
        </div>
      </div>

      <!-- THANH TÌM KIẾM & BỘ LỌC -->
      <form method="GET" class="filter-bar">
        <div class="search-input-box">
          <i data-lucide="search"></i>
          <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>" placeholder="Tìm kiếm theo Tên, Email, Số điện thoại...." />
        </div>

        <select name="status" class="filter-select">
          <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Trạng thái: Tất cả</option>
          <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Trạng thái: Đang hoạt động</option>
          <option value="locked" <?= $statusFilter === 'locked' ? 'selected' : '' ?>>Trạng thái: Bị khoá</option>
        </select>

        <select name="sort" class="filter-select">
          <option value="default" <?= $sortFilter === 'default' ? 'selected' : '' ?>>Lọc theo: Ngày đăng ký</option>
          <option value="newest" <?= $sortFilter === 'newest' ? 'selected' : '' ?>>Mới nhất trước</option>
          <option value="oldest" <?= $sortFilter === 'oldest' ? 'selected' : '' ?>>Cũ nhất trước</option>
        </select>

        <button type="submit" class="btn-cyan">Tìm kiếm</button>
      </form>

      <!-- BẢNG DANH SÁCH USER -->
      <div class="table-card">
        <table class="data-table">
          <thead>
            <tr>
              <th>STT</th>
              <th>Họ &amp; tên/SĐT</th>
              <th>Email</th>
              <th>Ngày đăng ký</th>
              <th>Trạng thái</th>
              <th>Thao tác</th>
            </tr>
          </thead>
          <tbody id="user-table-body">
            <?php if (empty($pagedUsers)): ?>
              <tr>
                <td colspan="6" style="padding: 24px; color: #666;">Chưa có dữ liệu người dùng phù hợp.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($pagedUsers as $idx => $u): ?>
                <?php
                  $stt = $offset + $idx + 1;
                  $uid = (int)$u['user_id'];
                  $fullName = (string)($u['full_name'] ?? '');
                  $phone = (string)($u['phone'] ?? '');
                  $email = (string)($u['email'] ?? '');
                  $createdStr = !empty($u['created_at']) ? date('d/m/Y', strtotime((string)$u['created_at'])) : '-';
                  $status = (string)($u['status'] ?? 'Active');
                ?>
                <tr>
                  <td><?= $stt ?></td>
                  <td class="user-name-cell">
                    <div><?= htmlspecialchars($fullName) ?></div>
                    <?php if ($phone !== ''): ?>
                      <div style="font-size:12px;color:#555;"><?= htmlspecialchars($phone) ?></div>
                    <?php endif; ?>
                  </td>
                  <td><?= htmlspecialchars($email) ?></td>
                  <td><?= htmlspecialchars($createdStr) ?></td>
                  <td>
                    <?php if ($status === 'Active'): ?>
                      <span class="badge-pill badge-active-green">Đang hoạt động</span>
                    <?php elseif ($status === 'Locked'): ?>
                      <span class="badge-pill badge-locked-red">Bị khoá</span>
                    <?php else: ?>
                      <span class="badge-pill badge-pending-amber">Chờ xác thực</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if ($status === 'Active'): ?>
                      <button type="button" class="action-btn btn-lock"
                              onclick="openUserModal(<?= $uid ?>, <?= htmlspecialchars(json_encode($fullName, JSON_UNESCAPED_UNICODE)) ?>, <?= htmlspecialchars(json_encode($email, JSON_UNESCAPED_UNICODE)) ?>, 'active')">
                        Khoá tài khoản
                      </button>
                    <?php elseif ($status === 'Locked'): ?>
                      <button type="button" class="action-btn btn-unlock"
                              onclick="openUserModal(<?= $uid ?>, <?= htmlspecialchars(json_encode($fullName, JSON_UNESCAPED_UNICODE)) ?>, <?= htmlspecialchars(json_encode($email, JSON_UNESCAPED_UNICODE)) ?>, 'locked')">
                        Mở khoá
                      </button>
                    <?php else: ?>
                      <span style="font-size:12px;color:#666;">Chưa kích hoạt</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- PHÂN TRANG -->
      <div class="pagination-bar">
        <span id="page-indicator">Trang <?= $page ?>/<?= $totalPages ?></span>
        <button type="button" class="page-btn" id="prev-page-btn" <?= $page <= 1 ? 'disabled' : '' ?>
                onclick="window.location.href='<?= htmlspecialchars($prevUrl) ?>'">
          <i data-lucide="chevron-left"></i>
        </button>
        <button type="button" class="page-btn" id="next-page-btn" <?= $page >= $totalPages ? 'disabled' : '' ?>
                onclick="window.location.href='<?= htmlspecialchars($nextUrl) ?>'">
          <i data-lucide="chevron-right"></i>
        </button>
      </div>
    </main>
  </div>

  <!-- FORM ẨN THỰC HIỆN KHOÁ / MỞ KHOÁ -->
  <form id="user-action-form" method="POST" style="display:none;">
    <input type="hidden" name="action" value="toggle_lock" />
    <input type="hidden" name="user_id" id="action-user-id" value="" />
    <input type="hidden" name="lock" id="action-lock-val" value="1" />
    <input type="hidden" name="reason" id="action-reason-val" value="" />
  </form>

  <!-- POP-UP XÁC NHẬN KHOÁ / MỞ KHOÁ USER -->
  <div id="user-modal" class="modal-overlay" onclick="if(event.target === this) closeUserModal()">
    <div class="modal-box">
      <div class="modal-header">
        <h3 id="modal-user-title">Xác nhận thao tác</h3>
        <button class="modal-close" onclick="closeUserModal()">×</button>
      </div>
      <div class="modal-body">
        <p id="modal-user-desc"></p>
        <div id="lock-reason-box" class="reason-box">
          <label for="lock-reason-select">Lý do khoá tài khoản:</label>
          <select id="lock-reason-select">
            <option value="Vi phạm điều khoản sử dụng">Vi phạm điều khoản sử dụng</option>
            <option value="Phát hiện hành vi spam / bất thường">Phát hiện hành vi spam / bất thường</option>
            <option value="Theo yêu cầu tạm khoá của người dùng">Theo yêu cầu tạm khoá của người dùng</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button class="modal-btn-cancel" onclick="closeUserModal()">Huỷ bỏ</button>
        <button id="modal-user-confirm" class="modal-btn-confirm" onclick="confirmUserAction()">Xác nhận</button>
      </div>
    </div>
  </div>

  <div id="toast" class="toast"></div>

  <script>
    lucide.createIcons();

    let pendingUserId = 0;
    let pendingLock = true;

    function showToast(msg) {
      const t = document.getElementById('toast');
      t.textContent = msg;
      t.classList.add('show');
      setTimeout(() => t.classList.remove('show'), 2500);
    }

    function openUserModal(userId, name, email, status) {
      pendingUserId = userId;
      pendingLock = (status === 'active');

      const title = document.getElementById('modal-user-title');
      const desc = document.getElementById('modal-user-desc');
      const reasonBox = document.getElementById('lock-reason-box');
      const confirmBtn = document.getElementById('modal-user-confirm');

      desc.textContent = '';
      if (pendingLock) {
        title.textContent = 'Xác nhận khoá tài khoản';
        desc.append('Bạn có chắc muốn khoá tài khoản ');
        const strong = document.createElement('strong');
        strong.textContent = name;
        desc.append(strong, ` (${email})? Người dùng sẽ không thể đăng nhập cho đến khi được mở khoá.`);
        reasonBox.style.display = 'block';
        confirmBtn.textContent = 'Khoá ngay';
        confirmBtn.className = 'modal-btn-confirm red';
      } else {
        title.textContent = 'Xác nhận mở khoá tài khoản';
        desc.append('Khôi phục quyền truy cập cho tài khoản ');
        const strong = document.createElement('strong');
        strong.textContent = name;
        desc.append(strong, ` (${email})?`);
        reasonBox.style.display = 'none';
        confirmBtn.textContent = 'Mở khoá';
        confirmBtn.className = 'modal-btn-confirm green';
      }
      document.getElementById('user-modal').classList.add('show');
    }

    function closeUserModal() {
      document.getElementById('user-modal').classList.remove('show');
    }

    function confirmUserAction() {
      if (!pendingUserId) return;
      document.getElementById('action-user-id').value = String(pendingUserId);
      document.getElementById('action-lock-val').value = pendingLock ? '1' : '0';
      document.getElementById('action-reason-val').value = pendingLock
        ? document.getElementById('lock-reason-select').value
        : '';
      document.getElementById('user-action-form').submit();
    }

    <?php if ($toastMsg !== ''): ?>
      showToast(<?= json_encode($toastMsg, JSON_UNESCAPED_UNICODE) ?>);
    <?php endif; ?>
  </script>
</body>
</html>
