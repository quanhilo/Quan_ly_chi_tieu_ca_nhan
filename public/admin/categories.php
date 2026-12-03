<?php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';

$availableIcons = [
  'home', 'car', 'soup', 'gift',
  'fuel', 'baby', 'piggy-bank', 'graduation-cap',
  'clapperboard', 'shopping-bag', 'heart-pulse', 'more-horizontal'
];

$availableColors = [
  '#2196F3', '#FF5252', '#EC407A', '#FFD54F', '#8D6E63', '#A5D6A7',
  '#FF9800', '#B39DDB', '#78909C', '#66BB6A', '#4DD0E1', '#E0E0E0'
];

$currentType = ($_GET['type'] ?? 'Chi') === 'Thu' ? 'Thu' : 'Chi';
$keyword = trim((string)($_GET['q'] ?? ''));

$toastMsg = $_SESSION['admin_toast'] ?? '';
unset($_SESSION['admin_toast']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? 'save_category');
    $redirectType = $currentType;

    try {
        if ($action === 'toggle_category') {
            $catId = (int)($_POST['catId'] ?? 0);
            $isHidden = ((string)($_POST['is_hidden'] ?? '1')) === '1' ? 1 : 0;
            $adminService->updateMasterCategory($adminId, $catId, ['is_hidden' => $isHidden]);
            $_SESSION['admin_toast'] = $isHidden ? 'Đã ẩn danh mục mẫu.' : 'Đã khôi phục danh mục mẫu.';
        } else {
            $catId = (int)($_POST['catId'] ?? 0);
            $catType = (($_POST['catType'] ?? 'Chi') === 'Thu') ? 'Thu' : 'Chi';
            $redirectType = $catType;
            $payload = [
                'name'  => trim((string)($_POST['catName'] ?? '')),
                'type'  => $catType,
                'icon'  => trim((string)($_POST['catIcon'] ?? 'soup')),
                'color' => trim((string)($_POST['catColor'] ?? '#2196F3')),
            ];

            if ($catId > 0) {
                $adminService->updateMasterCategory($adminId, $catId, $payload);
                $_SESSION['admin_toast'] = 'Đã cập nhật danh mục mẫu thành công.';
            } else {
                $adminService->createMasterCategory($adminId, $payload);
                $_SESSION['admin_toast'] = 'Đã thêm danh mục mẫu mới thành công.';
            }
        }
    } catch (Throwable $e) {
        $_SESSION['admin_toast'] = 'Lỗi: ' . $e->getMessage();
    }

    $query = http_build_query([
        'type' => $redirectType,
        'q'    => $keyword,
    ]);
    header('Location: categories.php?' . $query);
    exit;
}

$allCategories = [];
try {
    $allCategories = $adminService->getMasterCategories();
} catch (Throwable $e) {
    $toastMsg = 'Không thể tải danh mục mẫu: ' . $e->getMessage();
}

$filteredCategories = array_values(array_filter($allCategories, static function (array $cat) use ($currentType, $keyword): bool {
    if (($cat['type'] ?? '') !== $currentType) {
        return false;
    }
    if ($keyword !== '') {
        $name = mb_strtolower((string)($cat['name'] ?? ''), 'UTF-8');
        $kw = mb_strtolower($keyword, 'UTF-8');
        if (!str_contains($name, $kw)) {
            return false;
        }
    }
    return true;
}));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Quản lý Danh mục hệ thống mặc định</title>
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
        <a href="users.php" class="nav-item">
          <i data-lucide="user"></i>
          <span>Quản lý tài khoản<br />user</span>
        </a>
        <a href="categories.php" class="nav-item active">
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
        <h1>Quản lý Danh mục hệ thống mặc định</h1>
        <p class="subtitle">Quản lý bộ danh mục mẫu (Master Categories) tự động nhân bản cho người dùng mới đăng ký</p>
      </header>

      <div class="category-workspace">
        <!-- CỘT TRÁI: TAB, TÌM KIẾM & BẢNG -->
        <div class="category-left">
          <div class="category-toolbar">
            <div class="cat-tabs">
              <a href="?type=Chi<?= $keyword !== '' ? '&q=' . urlencode($keyword) : '' ?>" class="cat-tab <?= $currentType === 'Chi' ? 'active' : '' ?>">Danh mục chi</a>
              <a href="?type=Thu<?= $keyword !== '' ? '&q=' . urlencode($keyword) : '' ?>" class="cat-tab <?= $currentType === 'Thu' ? 'active' : '' ?>">Danh mục thu</a>
            </div>

            <form method="GET" class="cat-actions">
              <input type="hidden" name="type" value="<?= $currentType ?>" />
              <div class="cat-search-box">
                <i data-lucide="search"></i>
                <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>" placeholder="Tìm kiếm danh mục" />
              </div>
              <button type="button" class="btn-dark" onclick="focusAddForm()">+ Thêm danh mục mẫu</button>
            </form>
          </div>

          <div class="table-card">
            <table class="cat-table">
              <thead>
                <tr>
                  <th>Biểu &amp; Tên danh mục</th>
                  <th>Loại</th>
                  <th>Trạng thái</th>
                  <th>Thao tác</th>
                </tr>
              </thead>
              <tbody id="category-table-body">
                <?php if (empty($filteredCategories)): ?>
                  <tr>
                    <td colspan="4" style="padding: 24px; color: #666;">Chưa có danh mục mẫu nào.</td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($filteredCategories as $cat): ?>
                    <?php
                      $cid = (int)$cat['category_id'];
                      $cname = (string)($cat['name'] ?? '');
                      $ctype = (string)($cat['type'] ?? 'Chi');
                      $cicon = (string)($cat['icon'] ?? 'more-horizontal');
                      $ccolor = (string)($cat['color'] ?? '#2196F3');
                      $isActive = ((int)($cat['is_hidden'] ?? 0)) === 0;
                    ?>
                    <tr>
                      <td>
                        <div class="cat-icon-name">
                          <span class="cat-icon-box" style="border-color: <?= htmlspecialchars($ccolor) ?>; color: <?= htmlspecialchars($ccolor) ?>;">
                            <i data-lucide="<?= htmlspecialchars($cicon) ?>"></i>
                          </span>
                          <span><?= htmlspecialchars($cname) ?></span>
                        </div>
                      </td>
                      <td><?= htmlspecialchars($ctype) ?></td>
                      <td>
                        <?php if ($isActive): ?>
                          <span class="badge-teal">Đang hoạt động</span>
                        <?php else: ?>
                          <span class="badge-hidden-pink">Đã ẩn</span>
                        <?php endif; ?>
                      </td>
                      <td>
                        <div class="cat-action-btns">
                          <button type="button" class="btn-mini-gray"
                                  onclick='editCategory(<?= $cid ?>, <?= json_encode($cname, JSON_UNESCAPED_UNICODE) ?>, <?= json_encode($ctype) ?>, <?= json_encode($cicon) ?>, <?= json_encode($ccolor) ?>)'>
                            Sửa
                          </button>
                          <button type="button" class="btn-mini-gray"
                                  onclick='openCatModal(<?= $cid ?>, <?= json_encode($cname, JSON_UNESCAPED_UNICODE) ?>, <?= json_encode($ctype) ?>, <?= $isActive ? 'true' : 'false' ?>)'>
                            <?= $isActive ? 'Ẩn' : 'Khôi phục' ?>
                          </button>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- CỘT PHẢI: FORM THÊM / SỬA -->
        <aside class="category-right-panel">
          <form method="POST" id="cat-form">
            <input type="hidden" name="action" value="save_category" />
            <input type="hidden" name="catId" id="cat-id-input" value="" />

            <h3 class="form-panel-title" id="form-panel-title">Thêm mới/ Chỉnh sửa danh mục mẫu</h3>

            <div class="type-selector">
              <label class="type-option">
                <input type="radio" name="catType" value="Chi" <?= $currentType === 'Chi' ? 'checked' : '' ?> />
                <span class="type-circle blue"></span>
                <span>Chi</span>
              </label>
              <label class="type-option">
                <input type="radio" name="catType" value="Thu" <?= $currentType === 'Thu' ? 'checked' : '' ?> />
                <span class="type-circle red"></span>
                <span>Thu</span>
              </label>
            </div>

            <div class="form-group">
              <label for="cat-name-input">Tên danh mục mẫu<span class="req">*</span></label>
              <input type="text" id="cat-name-input" name="catName" value="" placeholder="Nhập tên danh mục..." required />
              <small class="hint-text">Ví dụ: Lương, Ăn uống</small>
            </div>

            <input type="hidden" id="selected-icon-input" name="catIcon" value="soup" />
            <input type="hidden" id="selected-color-input" name="catColor" value="#2196F3" />

            <div class="form-group">
              <label>Chọn biểu tượng (icon)</label>
              <div class="icon-picker-grid">
                <?php foreach ($availableIcons as $icon): ?>
                  <button type="button" class="icon-choice <?= $icon === 'soup' ? 'selected' : '' ?>" data-icon="<?= $icon ?>" onclick="selectIcon(this, '<?= $icon ?>')">
                    <i data-lucide="<?= $icon ?>"></i>
                  </button>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="form-group">
              <label>Chọn màu sắc</label>
              <div class="color-picker-grid">
                <?php foreach ($availableColors as $hex): ?>
                  <button type="button" class="color-choice <?= $hex === '#2196F3' ? 'selected' : '' ?>" data-color="<?= $hex ?>" style="background-color: <?= $hex ?>;" onclick="selectColor(this, '<?= $hex ?>')"></button>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="constraint-note">
              <strong>Ràng buộc SR-4.5</strong><br />
              *Lưu ý: Thay đổi chỉ áp dụng cho người mới đăng ký mới từ thời điểm này, không ảnh hưởng tới cấu hình người dùng cũ.
            </div>

            <div class="form-footer-btns">
              <button type="button" class="btn-cancel-blue" onclick="focusAddForm()">Huỷ bỏ</button>
              <button type="submit" class="btn-save-dark">Lưu danh mục mẫu</button>
            </div>
          </form>
        </aside>
      </div>
    </main>
  </div>

  <!-- FORM ẨN ẨN/KHÔI PHỤC DANH MỤC -->
  <form id="cat-toggle-form" method="POST" style="display:none;">
    <input type="hidden" name="action" value="toggle_category" />
    <input type="hidden" name="catId" id="toggle-cat-id" value="" />
    <input type="hidden" name="is_hidden" id="toggle-cat-hidden" value="1" />
  </form>

  <!-- POP-UP XÁC NHẬN ẨN / KHÔI PHỤC DANH MỤC -->
  <div id="cat-modal" class="modal-overlay" onclick="if(event.target === this) closeCatModal()">
    <div class="modal-box">
      <div class="modal-header">
        <h3 id="modal-cat-title">Xác nhận thay đổi</h3>
        <button class="modal-close" onclick="closeCatModal()">×</button>
      </div>
      <div class="modal-body">
        <p id="modal-cat-desc"></p>
        <div class="modal-sr-warning">
          <strong>Ràng buộc SR-4.5:</strong> Thay đổi chỉ áp dụng cho người dùng đăng ký mới, không làm mất dữ liệu danh mục của người dùng cũ.
        </div>
      </div>
      <div class="modal-footer">
        <button class="modal-btn-cancel" onclick="closeCatModal()">Huỷ bỏ</button>
        <button id="modal-cat-confirm" class="modal-btn-confirm" onclick="confirmCatAction()">Xác nhận</button>
      </div>
    </div>
  </div>

  <div id="toast" class="toast"></div>

  <script>
    lucide.createIcons();

    let pendingCatId = 0;
    let pendingIsHidden = 1;

    function showToast(msg) {
      const t = document.getElementById('toast');
      t.textContent = msg;
      t.classList.add('show');
      setTimeout(() => t.classList.remove('show'), 2500);
    }

    function focusAddForm() {
      document.getElementById('cat-id-input').value = '';
      document.getElementById('form-panel-title').textContent = 'Thêm mới danh mục mẫu';
      const input = document.getElementById('cat-name-input');
      input.value = '';

      const defaultType = <?= json_encode($currentType) ?>;
      document.querySelectorAll('input[name="catType"]').forEach(r => {
        r.checked = (r.value === defaultType);
      });

      const defaultIconBtn = document.querySelector('.icon-choice[data-icon="soup"]');
      if (defaultIconBtn) selectIcon(defaultIconBtn, 'soup');

      const defaultColorBtn = document.querySelector('.color-choice[data-color="#2196F3"]');
      if (defaultColorBtn) selectColor(defaultColorBtn, '#2196F3');

      input.focus();
    }

    function editCategory(id, name, type, icon, color) {
      document.getElementById('cat-id-input').value = String(id);
      document.getElementById('form-panel-title').textContent = 'Chỉnh sửa danh mục mẫu #' + id;
      document.getElementById('cat-name-input').value = name;

      document.querySelectorAll('input[name="catType"]').forEach(r => {
        r.checked = (r.value === type);
      });

      const iconBtn = document.querySelector(`.icon-choice[data-icon="${icon}"]`);
      if (iconBtn) {
        selectIcon(iconBtn, icon);
      } else {
        document.getElementById('selected-icon-input').value = icon;
      }

      const colorBtn = document.querySelector(`.color-choice[data-color="${color}"]`);
      if (colorBtn) {
        selectColor(colorBtn, color);
      } else {
        document.getElementById('selected-color-input').value = color;
      }

      document.getElementById('cat-name-input').focus();
    }

    function selectIcon(btn, iconName) {
      document.querySelectorAll('.icon-choice').forEach(b => b.classList.remove('selected'));
      btn.classList.add('selected');
      document.getElementById('selected-icon-input').value = iconName;
    }

    function selectColor(btn, hex) {
      document.querySelectorAll('.color-choice').forEach(b => b.classList.remove('selected'));
      btn.classList.add('selected');
      document.getElementById('selected-color-input').value = hex;
    }

    function openCatModal(catId, name, type, isActive) {
      pendingCatId = catId;
      pendingIsHidden = isActive ? 1 : 0;

      const title = document.getElementById('modal-cat-title');
      const desc = document.getElementById('modal-cat-desc');
      const confirmBtn = document.getElementById('modal-cat-confirm');

      desc.textContent = '';
      if (isActive) {
        title.textContent = 'Ẩn / Vô hiệu hoá danh mục mẫu';
        desc.append('Bạn muốn ẩn danh mục ');
        const strong = document.createElement('strong');
        strong.textContent = `"${name}"`;
        desc.append(strong, ` (${type}) khỏi bộ danh mục mặc định?`);
        confirmBtn.textContent = 'Xác nhận ẩn';
        confirmBtn.className = 'modal-btn-confirm pink';
      } else {
        title.textContent = 'Khôi phục danh mục mẫu';
        desc.append('Kích hoạt lại danh mục ');
        const strong = document.createElement('strong');
        strong.textContent = `"${name}"`;
        desc.append(strong, ` (${type}) cho người dùng mới?`);
        confirmBtn.textContent = 'Khôi phục';
        confirmBtn.className = 'modal-btn-confirm teal';
      }
      document.getElementById('cat-modal').classList.add('show');
    }

    function closeCatModal() {
      document.getElementById('cat-modal').classList.remove('show');
    }

    function confirmCatAction() {
      if (!pendingCatId) return;
      document.getElementById('toggle-cat-id').value = String(pendingCatId);
      document.getElementById('toggle-cat-hidden').value = String(pendingIsHidden);
      document.getElementById('cat-toggle-form').submit();
    }

    <?php if ($toastMsg !== ''): ?>
      showToast(<?= json_encode($toastMsg, JSON_UNESCAPED_UNICODE) ?>);
    <?php endif; ?>
  </script>
</body>
</html>
