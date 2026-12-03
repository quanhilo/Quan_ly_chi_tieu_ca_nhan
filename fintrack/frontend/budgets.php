<?php
$pageTitle = 'Quản lý Ngân sách Chi tiêu';
$activeNav = 'budgets';
require_once __DIR__ . '/includes/app_shell_start.php';
?>

<div class="card" style="margin-bottom:20px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
  <div>
    <h3 class="card-title">Ngân sách đang theo dõi</h3>
    <p style="font-size:13px; color:var(--text-muted);">
      Ngưỡng cảnh báo: <span class="badge badge-success">&lt; 70% An toàn</span>
      <span class="badge badge-warning">70% – &lt; 90% Cảnh báo</span>
      <span class="badge badge-danger">&ge; 90% Nguy hiểm / Vượt mức</span>
    </p>
  </div>
  <button class="btn btn-primary" onclick="openBudgetModal()"><i class="fa-solid fa-plus"></i> Thiết lập ngân sách</button>
</div>

<div id="budgets-grid" class="grid grid-2"></div>

<!-- Add / Edit Budget Modal (SR-5.2) -->
<div class="modal-backdrop" id="budget-modal">
  <div class="modal">
    <div class="modal-header">
      <h3 class="card-title" id="budget-modal-title">Thiết lập ngân sách mới</h3>
      <button class="modal-close" onclick="closeModal('budget-modal')">&times;</button>
    </div>
    <form id="budget-form">
      <input type="hidden" id="b-id">
      <div class="form-group">
        <label class="form-label">Tên ngân sách <span style="color:var(--danger);">*</span></label>
        <input type="text" id="b-name" class="form-control" placeholder="VD: Ngân sách Ăn uống tháng" required>
      </div>
      <div class="form-group">
        <label class="form-label">Áp dụng cho Danh mục chi</label>
        <select id="b-category" class="form-control">
          <option value="">Toàn bộ khoản chi</option>
        </select>
      </div>
      <div class="grid grid-2">
        <div class="form-group">
          <label class="form-label">Hạn mức tối đa <span style="color:var(--danger);">*</span></label>
          <input type="number" id="b-limit" class="form-control" min="1" step="any" placeholder="VD: 3000000" required>
        </div>
        <div class="form-group">
          <label class="form-label">Chu kỳ lặp lại</label>
          <select id="b-period" class="form-control">
            <option value="monthly">Hàng tháng</option>
            <option value="weekly">Hàng tuần</option>
          </select>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Lưu ngân sách</button>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', async () => {
  if (!requireAuth('user')) return;
  await loadExpenseCategories();
  await loadBudgets();
});

async function loadExpenseCategories() {
  const data = await apiFetch('/categories?type=expense');
  const sel = document.getElementById('b-category');
  sel.innerHTML = '<option value="">Toàn bộ khoản chi</option>' +
    data.categories.map(c => `<option value="${c.id}">${escapeHtml(c.name)}</option>`).join('');
}

async function loadBudgets() {
  const data = await apiFetch('/budgets');
  const grid = document.getElementById('budgets-grid');

  grid.innerHTML = data.budgets.map(b => {
    const pct = Math.min(100, b.ratio);
    const fillClass = b.status === 'danger' ? 'progress-danger' : b.status === 'warning' ? 'progress-warning' : 'progress-safe';
    const badgeClass = b.status === 'danger' ? 'badge-danger' : b.status === 'warning' ? 'badge-warning' : 'badge-success';
    const statusText = b.status === 'danger' ? (b.ratio > 100 ? 'Vượt hạn mức' : 'Nguy hiểm') : b.status === 'warning' ? 'Cảnh báo' : 'An toàn';
    const periodLabel = b.period === 'weekly' ? 'Tuần này' : 'Tháng này';
    const catLabel = b.category_name ? b.category_name : 'Toàn bộ khoản chi';

    return `
      <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:12px;">
          <div>
            <div style="font-weight:700; font-size:16px;">${escapeHtml(b.name)}</div>
            <div style="font-size:12px; color:var(--text-muted); margin-top:2px;">
              <i class="fa-solid fa-tag"></i> ${escapeHtml(catLabel)} &bull; <i class="fa-regular fa-calendar"></i> ${periodLabel}
            </div>
          </div>
          <span class="badge ${badgeClass}">${statusText} (${b.ratio}%)</span>
        </div>

        <div style="display:flex; justify-content:space-between; font-size:14px; margin-bottom:8px;">
          <span>Đã tiêu: <strong>${formatMoney(b.spent)}</strong></span>
          <span>Hạn mức: <strong>${formatMoney(b.amount_limit)}</strong></span>
        </div>

        <div class="progress-track" style="margin-bottom:14px;">
          <div class="progress-fill ${fillClass}" style="width:${pct}%;"></div>
        </div>

        <div style="display:flex; justify-content:flex-end; gap:8px;">
          <button class="btn btn-outline btn-sm" onclick='editBudget(${JSON.stringify(b)})'><i class="fa-solid fa-pen"></i> Sửa</button>
          <button class="btn btn-danger btn-sm" onclick="deleteBudget(${b.id})"><i class="fa-solid fa-trash"></i> Xóa</button>
        </div>
      </div>
    `;
  }).join('') || '<div class="card" style="grid-column:span 2; text-align:center; color:var(--text-muted);">Chưa có ngân sách nào được thiết lập.</div>';
}

function openBudgetModal() {
  document.getElementById('b-id').value = '';
  document.getElementById('budget-modal-title').textContent = 'Thiết lập ngân sách mới';
  document.getElementById('b-name').value = '';
  document.getElementById('b-category').value = '';
  document.getElementById('b-limit').value = '';
  document.getElementById('b-period').value = 'monthly';
  openModal('budget-modal');
}

function editBudget(b) {
  document.getElementById('b-id').value = b.id;
  document.getElementById('budget-modal-title').textContent = 'Chỉnh sửa ngân sách';
  document.getElementById('b-name').value = b.name;
  document.getElementById('b-category').value = b.category_id || '';
  document.getElementById('b-limit').value = b.amount_limit;
  document.getElementById('b-period').value = b.period;
  openModal('budget-modal');
}

document.getElementById('budget-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const id = document.getElementById('b-id').value;
  const payload = {
    name: document.getElementById('b-name').value,
    category_id: document.getElementById('b-category').value || null,
    amount_limit: document.getElementById('b-limit').value,
    period: document.getElementById('b-period').value
  };
  try {
    const res = await apiFetch(id ? `/budgets/${id}` : '/budgets', {
      method: id ? 'PUT' : 'POST',
      body: JSON.stringify(payload)
    });
    closeModal('budget-modal');
    showToast(res.message, 'success');
    loadBudgets();
  } catch (err) {
    showToast(err.message, 'danger');
  }
});

async function deleteBudget(id) {
  if (!confirm('Xóa ngân sách này? (Các giao dịch thu/chi cũ vẫn được giữ nguyên)')) return;
  try {
    const res = await apiFetch(`/budgets/${id}`, { method: 'DELETE' });
    showToast(res.message, 'success');
    loadBudgets();
  } catch (err) {
    showToast(err.message, 'danger');
  }
}
</script>

<?php require_once __DIR__ . '/includes/app_shell_end.php'; ?>
