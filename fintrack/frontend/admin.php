<?php
$pageTitle = 'Bảng điều khiển Quản trị Hệ thống';
$activeNav = 'admin';
$isAdminPage = true;
require_once __DIR__ . '/includes/app_shell_start.php';
?>

<div class="alert alert-info" style="margin-bottom:20px;">
  <i class="fa-solid fa-shield-halved" style="margin-top:2px;"></i>
  <div>
    <strong>Chính sách Bảo mật &amp; Quyền riêng tư:</strong> Quản trị viên chỉ quản lý tài khoản người dùng và bộ danh mục mặc định. Hệ thống chặn tuyệt đối quyền truy cập vào giao dịch, ví và ngân sách riêng tư của từng cá nhân.
  </div>
</div>

<!-- Platform Stats (SR-2.3) -->
<div class="grid grid-4" style="margin-bottom:24px;">
  <div class="card stat-card">
    <div>
      <div class="stat-label">Tổng người dùng</div>
      <div class="stat-value" id="adm-total-users">0</div>
    </div>
    <div class="stat-icon" style="background:var(--primary-light); color:var(--primary);"><i class="fa-solid fa-users"></i></div>
  </div>
  <div class="card stat-card">
    <div>
      <div class="stat-label">Đang hoạt động</div>
      <div class="stat-value" style="color:var(--success);" id="adm-active-users">0</div>
    </div>
    <div class="stat-icon" style="background:var(--success-light); color:var(--success);"><i class="fa-solid fa-user-check"></i></div>
  </div>
  <div class="card stat-card">
    <div>
      <div class="stat-label">Đang bị khóa</div>
      <div class="stat-value" style="color:var(--danger);" id="adm-locked-users">0</div>
    </div>
    <div class="stat-icon" style="background:var(--danger-light); color:var(--danger);"><i class="fa-solid fa-user-lock"></i></div>
  </div>
  <div class="card stat-card">
    <div>
      <div class="stat-label">Danh mục mặc định</div>
      <div class="stat-value" id="adm-master-cats">0</div>
    </div>
    <div class="stat-icon" style="background:var(--info-light); color:var(--info);"><i class="fa-solid fa-layer-group"></i></div>
  </div>
</div>

<!-- User Management (SR-2.3) -->
<div class="card" style="margin-bottom:24px;">
  <div class="card-header">
    <h3 class="card-title">Quản lý Tài khoản Người dùng</h3>
    <input type="text" id="adm-user-search" class="form-control" style="width:240px;" placeholder="Tìm theo email hoặc tên..." oninput="loadAdminUsers()">
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Họ tên</th>
          <th>Email</th>
          <th>Tiền tệ</th>
          <th>Xác thực</th>
          <th>Trạng thái</th>
          <th style="text-align:right;">Hành động</th>
        </tr>
      </thead>
      <tbody id="adm-users-tbody"></tbody>
    </table>
  </div>
</div>

<!-- Master Categories Management (SR-4.5) -->
<div class="card">
  <div class="card-header">
    <div>
      <h3 class="card-title">Bộ Danh mục Mặc định (Master Categories)</h3>
      <p style="font-size:12px; color:var(--text-muted);">Chỉ áp dụng cho người dùng đăng ký mới từ thời điểm thay đổi, không ảnh hưởng dữ liệu người dùng cũ.</p>
    </div>
    <button class="btn btn-primary btn-sm" onclick="openMasterCatModal()"><i class="fa-solid fa-plus"></i> Thêm danh mục mặc định</button>
  </div>
  <div id="adm-master-grid" class="grid grid-3"></div>
</div>

<!-- Master Category Modal -->
<div class="modal-backdrop" id="master-cat-modal">
  <div class="modal">
    <div class="modal-header">
      <h3 class="card-title" id="mc-modal-title">Thêm danh mục mặc định</h3>
      <button class="modal-close" onclick="closeModal('master-cat-modal')">&times;</button>
    </div>
    <form id="mc-form">
      <input type="hidden" id="mc-id">
      <div class="form-group" id="mc-type-group">
        <label class="form-label">Phân loại</label>
        <select id="mc-type" class="form-control">
          <option value="expense">Khoản Chi</option>
          <option value="income">Khoản Thu</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Tên danh mục <span style="color:var(--danger);">*</span></label>
        <input type="text" id="mc-name" class="form-control" required>
      </div>
      <div class="grid grid-2">
        <div class="form-group">
          <label class="form-label">Icon</label>
          <select id="mc-icon" class="form-control">
            <option value="fa-utensils">Ăn uống</option>
            <option value="fa-motorcycle">Di chuyển</option>
            <option value="fa-house">Nhà cửa</option>
            <option value="fa-bag-shopping">Mua sắm</option>
            <option value="fa-gamepad">Giải trí</option>
            <option value="fa-heart-pulse">Sức khỏe</option>
            <option value="fa-graduation-cap">Giáo dục</option>
            <option value="fa-money-bill-wave">Lương</option>
            <option value="fa-gift">Thưởng</option>
            <option value="fa-chart-line">Đầu tư</option>
            <option value="fa-tag">Khác</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Màu sắc</label>
          <input type="color" id="mc-color" class="form-control" value="#4f46e5" style="height:42px; padding:4px;">
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Lưu danh mục mặc định</button>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', async () => {
  if (!requireAuth('admin')) return;
  await Promise.all([loadAdminStats(), loadAdminUsers(), loadMasterCats()]);
});

async function loadAdminStats() {
  const { stats } = await apiFetch('/admin/stats');
  document.getElementById('adm-total-users').textContent = stats.totalUsers || 0;
  document.getElementById('adm-active-users').textContent = stats.activeUsers || 0;
  document.getElementById('adm-locked-users').textContent = stats.lockedUsers || 0;
  document.getElementById('adm-master-cats').textContent = stats.totalMasterCategories || 0;
}

async function loadAdminUsers() {
  const search = document.getElementById('adm-user-search').value.trim();
  const qs = search ? `?search=${encodeURIComponent(search)}` : '';
  const { users } = await apiFetch(`/admin/users${qs}`);
  document.getElementById('adm-users-tbody').innerHTML = users.map(u => `
    <tr>
      <td><strong>${escapeHtml(u.full_name || 'Chưa cập nhật')}</strong></td>
      <td>${escapeHtml(u.email)}</td>
      <td>${escapeHtml(u.currency)}</td>
      <td>${u.is_verified ? '<span class="badge badge-success">Đã xác thực</span>' : '<span class="badge badge-warning">Chưa xác thực</span>'}</td>
      <td>${u.is_active ? '<span class="badge badge-success">Hoạt động</span>' : '<span class="badge badge-danger">Đã khóa</span>'}</td>
      <td style="text-align:right;">
        <button class="btn btn-sm ${u.is_active ? 'btn-danger' : 'btn-success'}" onclick="toggleUserActive(${u.id})">
          <i class="fa-solid ${u.is_active ? 'fa-lock' : 'fa-unlock'}"></i> ${u.is_active ? 'Khóa' : 'Mở khóa'}
        </button>
      </td>
    </tr>
  `).join('') || '<tr><td colspan="6" style="text-align:center; color:var(--text-muted);">Không có người dùng nào.</td></tr>';
}

async function toggleUserActive(id) {
  try {
    const res = await apiFetch(`/admin/users/${id}/toggle-active`, { method: 'PATCH' });
    showToast(res.message, 'success');
    await Promise.all([loadAdminStats(), loadAdminUsers()]);
  } catch (err) {
    showToast(err.message, 'danger');
  }
}

async function loadMasterCats() {
  const { categories } = await apiFetch('/admin/master-categories');
  document.getElementById('adm-master-grid').innerHTML = categories.map(c => `
    <div class="card" style="padding:14px; display:flex; align-items:center; justify-content:space-between; ${!c.is_active ? 'opacity:0.55;' : ''}">
      <div style="display:flex; align-items:center; gap:10px;">
        <div class="cat-icon" style="background:${escapeHtml(c.color)};"><i class="fa-solid ${escapeHtml(c.icon)}"></i></div>
        <div>
          <div style="font-weight:700; font-size:14px;">${escapeHtml(c.name)}</div>
          <div style="font-size:12px; color:var(--text-muted);">${c.type === 'income' ? 'Khoản Thu' : 'Khoản Chi'} ${!c.is_active ? '(Vô hiệu)' : ''}</div>
        </div>
      </div>
      <div style="display:flex; gap:6px;">
        <button class="btn btn-outline btn-sm" onclick='editMasterCat(${JSON.stringify(c)})'><i class="fa-solid fa-pen"></i></button>
        ${c.is_active
          ? `<button class="btn btn-danger btn-sm" onclick="disableMasterCat(${c.id})"><i class="fa-solid fa-ban"></i></button>`
          : `<button class="btn btn-success btn-sm" onclick="enableMasterCat(${c.id})">Bật</button>`
        }
      </div>
    </div>
  `).join('');
}

function openMasterCatModal() {
  document.getElementById('mc-id').value = '';
  document.getElementById('mc-modal-title').textContent = 'Thêm danh mục mặc định';
  document.getElementById('mc-type-group').style.display = 'block';
  document.getElementById('mc-name').value = '';
  openModal('master-cat-modal');
}

function editMasterCat(c) {
  document.getElementById('mc-id').value = c.id;
  document.getElementById('mc-modal-title').textContent = 'Chỉnh sửa danh mục mặc định';
  document.getElementById('mc-type-group').style.display = 'none';
  document.getElementById('mc-name').value = c.name;
  document.getElementById('mc-icon').value = c.icon;
  document.getElementById('mc-color').value = c.color;
  openModal('master-cat-modal');
}

document.getElementById('mc-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const id = document.getElementById('mc-id').value;
  const payload = {
    name: document.getElementById('mc-name').value,
    icon: document.getElementById('mc-icon').value,
    color: document.getElementById('mc-color').value
  };
  if (!id) payload.type = document.getElementById('mc-type').value;

  try {
    const res = await apiFetch(id ? `/admin/master-categories/${id}` : '/admin/master-categories', {
      method: id ? 'PUT' : 'POST',
      body: JSON.stringify(payload)
    });
    closeModal('master-cat-modal');
    showToast(res.message, 'success');
    await Promise.all([loadAdminStats(), loadMasterCats()]);
  } catch (err) {
    showToast(err.message, 'danger');
  }
});

async function disableMasterCat(id) {
  if (!confirm('Vô hiệu hóa danh mục này khỏi kho mặc định?')) return;
  const res = await apiFetch(`/admin/master-categories/${id}`, { method: 'DELETE' });
  showToast(res.message, 'success');
  await Promise.all([loadAdminStats(), loadMasterCats()]);
}

async function enableMasterCat(id) {
  await apiFetch(`/admin/master-categories/${id}`, { method: 'PUT', body: JSON.stringify({ is_active: true }) });
  showToast('Đã kích hoạt lại danh mục mặc định.', 'success');
  await Promise.all([loadAdminStats(), loadMasterCats()]);
}
</script>

<?php require_once __DIR__ . '/includes/app_shell_end.php'; ?>
// Cap nhat chuc nang admin