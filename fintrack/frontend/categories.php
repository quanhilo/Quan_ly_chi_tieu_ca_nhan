<?php
$pageTitle = 'Quản lý Danh mục Thu - Chi';
$activeNav = 'categories';
require_once __DIR__ . '/includes/app_shell_start.php';
?>

<div class="card">
  <div class="card-header">
    <div class="tabs" style="margin-bottom:0; border-bottom:none;">
      <button class="tab-btn active" id="tab-expense" onclick="switchCatTab('expense')">Danh mục Chi</button>
      <button class="tab-btn" id="tab-income" onclick="switchCatTab('income')">Danh mục Thu</button>
    </div>
    <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
      <input type="text" id="cat-search" class="form-control" style="width:220px;" placeholder="Tìm kiếm danh mục..." oninput="loadCategories()">
      <button class="btn btn-primary btn-sm" onclick="openCatModal()"><i class="fa-solid fa-plus"></i> Thêm danh mục</button>
    </div>
  </div>

  <div id="cat-grid" class="grid grid-3" style="margin-top:16px;"></div>
</div>

<!-- Add / Edit Category Modal -->
<div class="modal-backdrop" id="cat-modal">
  <div class="modal">
    <div class="modal-header">
      <h3 class="card-title" id="cat-modal-title">Thêm danh mục mới</h3>
      <button class="modal-close" onclick="closeModal('cat-modal')">&times;</button>
    </div>
    <form id="cat-form">
      <input type="hidden" id="c-id">
      <div class="form-group" id="c-type-group">
        <label class="form-label">Phân loại</label>
        <select id="c-type" class="form-control">
          <option value="expense">Khoản Chi</option>
          <option value="income">Khoản Thu</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Tên danh mục <span style="color:var(--danger);">*</span></label>
        <input type="text" id="c-name" class="form-control" placeholder="VD: Trà sữa, Tiền thưởng..." required>
      </div>
      <div class="grid grid-2">
        <div class="form-group">
          <label class="form-label">Biểu tượng (Icon)</label>
          <select id="c-icon" class="form-control">
            <option value="fa-utensils">Ăn uống</option>
            <option value="fa-mug-hot">Cà phê / Trà sữa</option>
            <option value="fa-motorcycle">Di chuyển</option>
            <option value="fa-house">Nhà cửa</option>
            <option value="fa-bag-shopping">Mua sắm</option>
            <option value="fa-gamepad">Giải trí</option>
            <option value="fa-heart-pulse">Sức khỏe</option>
            <option value="fa-graduation-cap">Giáo dục</option>
            <option value="fa-money-bill-wave">Lương</option>
            <option value="fa-gift">Thưởng / Quà</option>
            <option value="fa-chart-line">Đầu tư</option>
            <option value="fa-tag">Khác</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Màu sắc</label>
          <input type="color" id="c-color" class="form-control" value="#4f46e5" style="height:42px; padding:4px;">
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Lưu danh mục</button>
    </form>
  </div>
</div>

<!-- Delete Conflict Modal (SR-4.4: Merge or Hide) -->
<div class="modal-backdrop" id="cat-delete-modal">
  <div class="modal">
    <div class="modal-header">
      <h3 class="card-title" style="color:var(--danger);">Danh mục đang chứa giao dịch</h3>
      <button class="modal-close" onclick="closeModal('cat-delete-modal')">&times;</button>
    </div>
    <p id="cat-delete-msg" style="font-size:14px; margin-bottom:16px;"></p>
    <div style="background:#f8fafc; padding:14px; border-radius:10px; margin-bottom:14px;">
      <div style="font-weight:700; font-size:14px; margin-bottom:8px;">Tùy chọn 1: Chuyển tiếp giao dịch sang danh mục khác</div>
      <select id="merge-target-select" class="form-control" style="margin-bottom:10px;"></select>
      <button class="btn btn-primary btn-sm btn-block" onclick="confirmMergeDelete()">Chuyển toàn bộ giao dịch &amp; Xóa danh mục cũ</button>
    </div>
    <div style="background:#f8fafc; padding:14px; border-radius:10px;">
      <div style="font-weight:700; font-size:14px; margin-bottom:8px;">Tùy chọn 2: Ẩn danh mục (Khuyên dùng)</div>
      <p style="font-size:12px; color:var(--text-muted); margin-bottom:10px;">Ẩn khỏi danh sách chọn khi tạo giao dịch mới, vẫn giữ nguyên ở lịch sử cũ.</p>
      <button class="btn btn-warning btn-sm btn-block" onclick="confirmHideCategory()">Ẩn danh mục này</button>
    </div>
  </div>
</div>

<script>
let activeCatTab = 'expense';
let currentCats = [];
let pendingDeleteCat = null;

document.addEventListener('DOMContentLoaded', () => {
  if (!requireAuth('user')) return;
  loadCategories();
});

function switchCatTab(type) {
  activeCatTab = type;
  document.getElementById('tab-expense').classList.toggle('active', type === 'expense');
  document.getElementById('tab-income').classList.toggle('active', type === 'income');
  loadCategories();
}

async function loadCategories() {
  const search = document.getElementById('cat-search').value.trim();
  const qs = new URLSearchParams({ type: activeCatTab, includeInactive: 'true' });
  if (search) qs.append('search', search);
  const data = await apiFetch(`/categories?${qs.toString()}`);
  currentCats = data.categories;

  const grid = document.getElementById('cat-grid');
  grid.innerHTML = currentCats.map(c => `
    <div class="card" style="padding:16px; display:flex; align-items:center; justify-content:space-between; ${!c.is_active ? 'opacity:0.55;' : ''}">
      <div style="display:flex; align-items:center; gap:12px;">
        <div class="cat-icon" style="background:${escapeHtml(c.color)};"><i class="fa-solid ${escapeHtml(c.icon)}"></i></div>
        <div>
          <div style="font-weight:700; font-size:14px;">${escapeHtml(c.name)} ${!c.is_active ? '(Đã ẩn)' : ''}</div>
          <div style="font-size:12px; color:var(--text-muted);">${c.tx_count} giao dịch</div>
        </div>
      </div>
      <div style="display:flex; gap:6px;">
        <button class="btn btn-outline btn-sm" onclick='editCat(${JSON.stringify(c)})'><i class="fa-solid fa-pen"></i></button>
        ${c.is_active
          ? `<button class="btn btn-danger btn-sm" onclick='tryDeleteCat(${JSON.stringify(c)})'><i class="fa-solid fa-trash"></i></button>`
          : `<button class="btn btn-success btn-sm" onclick="restoreCat(${c.id})">Hiện</button>`
        }
      </div>
    </div>
  `).join('') || '<div style="color:var(--text-muted);">Không tìm thấy danh mục nào.</div>';
}

function openCatModal() {
  document.getElementById('c-id').value = '';
  document.getElementById('cat-modal-title').textContent = 'Thêm danh mục mới';
  document.getElementById('c-type').value = activeCatTab;
  document.getElementById('c-type-group').style.display = 'block';
  document.getElementById('c-name').value = '';
  openModal('cat-modal');
}

function editCat(c) {
  document.getElementById('c-id').value = c.id;
  document.getElementById('cat-modal-title').textContent = 'Chỉnh sửa danh mục';
  document.getElementById('c-type-group').style.display = 'none'; // SR-4.3: cannot change type
  document.getElementById('c-name').value = c.name;
  document.getElementById('c-icon').value = c.icon;
  document.getElementById('c-color').value = c.color;
  openModal('cat-modal');
}

document.getElementById('cat-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const id = document.getElementById('c-id').value;
  const payload = {
    name: document.getElementById('c-name').value,
    icon: document.getElementById('c-icon').value,
    color: document.getElementById('c-color').value
  };
  if (!id) payload.type = document.getElementById('c-type').value;

  try {
    const res = await apiFetch(id ? `/categories/${id}` : '/categories', {
      method: id ? 'PUT' : 'POST',
      body: JSON.stringify(payload)
    });
    closeModal('cat-modal');
    showToast(res.message, 'success');
    loadCategories();
  } catch (err) {
    showToast(err.message, 'danger');
  }
});

async function tryDeleteCat(cat) {
  try {
    const res = await apiFetch(`/categories/${cat.id}`, { method: 'DELETE' });
    showToast(res.message, 'success');
    loadCategories();
  } catch (err) {
    if (err.data && err.data.hasTransactions) {
      pendingDeleteCat = cat;
      document.getElementById('cat-delete-msg').textContent = err.message;
      const others = currentCats.filter(x => x.id !== cat.id && x.is_active && x.type === cat.type);
      document.getElementById('merge-target-select').innerHTML = others.map(o => `<option value="${o.id}">${escapeHtml(o.name)}</option>`).join('');
      openModal('cat-delete-modal');
    } else {
      showToast(err.message, 'danger');
    }
  }
}

async function confirmMergeDelete() {
  const targetId = document.getElementById('merge-target-select').value;
  if (!targetId) return showToast('Không có danh mục đích phù hợp.', 'danger');
  try {
    const res = await apiFetch(`/categories/${pendingDeleteCat.id}?action=merge&targetCategoryId=${targetId}`, { method: 'DELETE' });
    closeModal('cat-delete-modal');
    showToast(res.message, 'success');
    loadCategories();
  } catch (err) {
    showToast(err.message, 'danger');
  }
}

async function confirmHideCategory() {
  try {
    const res = await apiFetch(`/categories/${pendingDeleteCat.id}?action=hide`, { method: 'DELETE' });
    closeModal('cat-delete-modal');
    showToast(res.message, 'success');
    loadCategories();
  } catch (err) {
    showToast(err.message, 'danger');
  }
}

async function restoreCat(id) {
  await apiFetch(`/categories/${id}`, { method: 'PUT', body: JSON.stringify({ is_active: true }) });
  showToast('Đã hiện lại danh mục.', 'success');
  loadCategories();
}
</script>

<?php require_once __DIR__ . '/includes/app_shell_end.php'; ?>
