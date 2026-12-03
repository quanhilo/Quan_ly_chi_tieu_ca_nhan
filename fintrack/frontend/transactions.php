<?php
$pageTitle = 'Quản lý Giao dịch Thu - Chi';
$activeNav = 'transactions';
require_once __DIR__ . '/includes/app_shell_start.php';
?>

<div id="tx-budget-alert-area"></div>

<!-- Filters (SR-3.1) -->
<div class="card" style="margin-bottom:20px;">
  <div class="grid grid-4" style="gap:12px;">
    <div class="form-group" style="margin-bottom:0;">
      <label class="form-label">Tìm kiếm</label>
      <input type="text" id="f-search" class="form-control" placeholder="Ghi chú, danh mục, ví...">
    </div>
    <div class="form-group" style="margin-bottom:0;">
      <label class="form-label">Loại giao dịch</label>
      <select id="f-type" class="form-control">
        <option value="">Tất cả</option>
        <option value="expense">Khoản Chi</option>
        <option value="income">Khoản Thu</option>
        <option value="transfer">Chuyển khoản</option>
      </select>
    </div>
    <div class="form-group" style="margin-bottom:0;">
      <label class="form-label">Danh mục</label>
      <select id="f-category" class="form-control"><option value="">Tất cả danh mục</option></select>
    </div>
    <div class="form-group" style="margin-bottom:0;">
      <label class="form-label">Ví sử dụng</label>
      <select id="f-wallet" class="form-control"><option value="">Tất cả ví</option></select>
    </div>
    <div class="form-group" style="margin-bottom:0;">
      <label class="form-label">Từ ngày</label>
      <input type="date" id="f-start" class="form-control">
    </div>
    <div class="form-group" style="margin-bottom:0;">
      <label class="form-label">Đến ngày</label>
      <input type="date" id="f-end" class="form-control">
    </div>
    <div style="display:flex; align-items:flex-end; gap:8px; grid-column:span 2;">
      <button class="btn btn-primary" onclick="loadTransactions(1)"><i class="fa-solid fa-filter"></i> Lọc dữ liệu</button>
      <button class="btn btn-outline" onclick="resetFilters()">Đặt lại</button>
    </div>
  </div>
</div>

<!-- Transactions Table -->
<div class="card">
  <div class="card-header">
    <h3 class="card-title">Lịch sử giao dịch</h3>
    <button class="btn btn-primary btn-sm" onclick="openAddTxModal()"><i class="fa-solid fa-plus"></i> Thêm giao dịch</button>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Danh mục</th>
          <th>Ví</th>
          <th>Ngày giờ</th>
          <th>Ghi chú</th>
          <th style="text-align:right;">Số tiền</th>
          <th style="text-align:center;">Thao tác</th>
        </tr>
      </thead>
      <tbody id="tx-table-body"></tbody>
    </table>
  </div>
  <div id="tx-pagination" style="display:flex; justify-content:space-between; align-items:center; margin-top:16px; font-size:13px;"></div>
</div>

<!-- Add / Edit Transaction Modal (SR-3.3, SR-3.4) -->
<div class="modal-backdrop" id="tx-form-modal">
  <div class="modal">
    <div class="modal-header">
      <h3 class="card-title" id="tx-modal-title">Thêm giao dịch mới</h3>
      <button class="modal-close" onclick="closeModal('tx-form-modal')">&times;</button>
    </div>
    <form id="tx-form">
      <input type="hidden" id="tx-id">
      <div class="tabs">
        <button type="button" class="tab-btn active" data-txtype="expense" onclick="switchTxType('expense')">Khoản Chi</button>
        <button type="button" class="tab-btn" data-txtype="income" onclick="switchTxType('income')">Khoản Thu</button>
        <button type="button" class="tab-btn" data-txtype="transfer" onclick="switchTxType('transfer')">Chuyển khoản</button>
      </div>
      <input type="hidden" id="tx-type" value="expense">

      <div class="form-group">
        <label class="form-label">Số tiền <span style="color:var(--danger);">*</span></label>
        <input type="number" id="tx-amount" class="form-control" min="1" step="any" placeholder="VD: 50000" required>
      </div>

      <div class="form-group" id="tx-category-group">
        <label class="form-label">Danh mục <span style="color:var(--danger);">*</span></label>
        <select id="tx-category" class="form-control"></select>
      </div>

      <div class="grid grid-2">
        <div class="form-group">
          <label class="form-label" id="tx-wallet-label">Ví nguồn <span style="color:var(--danger);">*</span></label>
          <select id="tx-wallet" class="form-control" required></select>
        </div>
        <div class="form-group" id="tx-towallet-group" style="display:none;">
          <label class="form-label">Ví đích <span style="color:var(--danger);">*</span></label>
          <select id="tx-towallet" class="form-control"></select>
        </div>
        <div class="form-group" id="tx-date-group">
          <label class="form-label">Ngày giờ thực hiện <span style="color:var(--danger);">*</span></label>
          <input type="datetime-local" id="tx-date" class="form-control" required>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Ghi chú</label>
        <textarea id="tx-note" class="form-control" rows="2" placeholder="Nhập mô tả chi tiết..."></textarea>
      </div>

      <div class="form-group">
        <label class="form-label">Hình ảnh hóa đơn / chứng từ (tùy chọn)</label>
        <input type="file" id="tx-receipt" class="form-control" accept="image/*">
      </div>

      <button type="submit" class="btn btn-primary btn-block"><i class="fa-solid fa-floppy-disk"></i> Lưu giao dịch</button>
    </form>
  </div>
</div>

<!-- Detail Transaction Modal (SR-3.2) -->
<div class="modal-backdrop" id="tx-detail-modal">
  <div class="modal">
    <div class="modal-header">
      <h3 class="card-title">Chi tiết giao dịch</h3>
      <button class="modal-close" onclick="closeModal('tx-detail-modal')">&times;</button>
    </div>
    <div id="tx-detail-body" style="display:flex; flex-direction:column; gap:12px; font-size:14px;"></div>
    <div style="display:flex; gap:10px; margin-top:20px;">
      <button class="btn btn-primary" style="flex:1;" id="detail-edit-btn"><i class="fa-solid fa-pen"></i> Chỉnh sửa</button>
      <button class="btn btn-danger" style="flex:1;" id="detail-delete-btn"><i class="fa-solid fa-trash"></i> Xóa giao dịch</button>
    </div>
  </div>
</div>

<script>
let allCategories = [];
let allWallets = [];
let currentPage = 1;

document.addEventListener('DOMContentLoaded', async () => {
  const user = requireAuth('user');
  if (!user) return;

  document.getElementById('topbar-actions').innerHTML = `
    <button class="btn btn-primary btn-sm" onclick="openAddTxModal()"><i class="fa-solid fa-plus"></i> Thêm giao dịch</button>
  `;

  await loadRefs();

  // Check URL params (e.g. ?category_id=... from SR-5.5 or ?add=1)
  const params = new URLSearchParams(window.location.search);
  if (params.get('category_id')) {
    document.getElementById('f-category').value = params.get('category_id');
  }
  await loadTransactions(1);

  if (params.get('add') === '1') {
    openAddTxModal();
  }
});

async function loadRefs() {
  const [catData, walData] = await Promise.all([
    apiFetch('/categories?includeInactive=true'),
    apiFetch('/wallets')
  ]);
  allCategories = catData.categories;
  allWallets = walData.wallets;

  const fCat = document.getElementById('f-category');
  fCat.innerHTML = '<option value="">Tất cả danh mục</option>' +
    allCategories.map(c => `<option value="${c.id}">${escapeHtml(c.name)} (${c.type === 'income' ? 'Thu' : 'Chi'})</option>`).join('');

  const fWal = document.getElementById('f-wallet');
  fWal.innerHTML = '<option value="">Tất cả ví</option>' +
    allWallets.map(w => `<option value="${w.id}">${escapeHtml(w.name)}</option>`).join('');

  const wOpts = allWallets.map(w => `<option value="${w.id}">${escapeHtml(w.name)} (${formatMoney(w.balance)})</option>`).join('');
  document.getElementById('tx-wallet').innerHTML = wOpts;
  document.getElementById('tx-towallet').innerHTML = wOpts;
}

function populateTxCategoryOptions(type) {
  const sel = document.getElementById('tx-category');
  const active = allCategories.filter(c => c.is_active && c.type === type);
  sel.innerHTML = active.map(c => `<option value="${c.id}">${escapeHtml(c.name)}</option>`).join('');
}

function switchTxType(type) {
  document.getElementById('tx-type').value = type;
  document.querySelectorAll('#tx-form .tab-btn').forEach(b => {
    b.classList.toggle('active', b.dataset.txtype === type);
  });
  const catGroup = document.getElementById('tx-category-group');
  const toGroup = document.getElementById('tx-towallet-group');
  const wLabel = document.getElementById('tx-wallet-label');

  if (type === 'transfer') {
    catGroup.style.display = 'none';
    toGroup.style.display = 'block';
    wLabel.innerHTML = 'Ví nguồn <span style="color:var(--danger);">*</span>';
  } else {
    catGroup.style.display = 'block';
    toGroup.style.display = 'none';
    wLabel.innerHTML = (type === 'income' ? 'Ví đích' : 'Ví nguồn') + ' <span style="color:var(--danger);">*</span>';
    populateTxCategoryOptions(type);
  }
}

function openAddTxModal() {
  document.getElementById('tx-id').value = '';
  document.getElementById('tx-modal-title').textContent = 'Thêm giao dịch mới';
  document.getElementById('tx-amount').value = '';
  document.getElementById('tx-note').value = '';
  document.getElementById('tx-receipt').value = '';
  const now = new Date();
  now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
  document.getElementById('tx-date').value = now.toISOString().slice(0, 16);
  switchTxType('expense');
  openModal('tx-form-modal');
}

function resetFilters() {
  document.getElementById('f-search').value = '';
  document.getElementById('f-type').value = '';
  document.getElementById('f-category').value = '';
  document.getElementById('f-wallet').value = '';
  document.getElementById('f-start').value = '';
  document.getElementById('f-end').value = '';
  loadTransactions(1);
}

async function loadTransactions(page = 1) {
  currentPage = page;
  const qs = new URLSearchParams({
    page,
    limit: 15,
    search: document.getElementById('f-search').value,
    type: document.getElementById('f-type').value,
    category_id: document.getElementById('f-category').value,
    wallet_id: document.getElementById('f-wallet').value,
    startDate: document.getElementById('f-start').value,
    endDate: document.getElementById('f-end').value
  });

  const data = await apiFetch(`/transactions?${qs.toString()}`);
  const tbody = document.getElementById('tx-table-body');
  tbody.innerHTML = data.transactions.map(t => {
    const isInc = t.type === 'income';
    const isTrf = t.type === 'transfer';
    const sign = isInc ? '+' : isTrf ? '' : '-';
    const color = isInc ? 'var(--success)' : isTrf ? 'var(--info)' : 'var(--danger)';
    const catLabel = isTrf ? 'Chuyển khoản' : (t.category_name || 'Chưa phân loại');
    const icon = isTrf ? 'fa-right-left' : (t.category_icon || 'fa-tag');
    const bg = isTrf ? '#0ea5e9' : (t.category_color || '#64748b');
    const walletText = isTrf ? `${t.wallet_name} → ${t.to_wallet_name}` : t.wallet_name;

    return `
      <tr style="cursor:pointer;" onclick="viewTxDetail(${t.id})">
        <td>
          <div style="display:flex; align-items:center; gap:10px;">
            <span class="cat-icon" style="width:32px; height:32px; font-size:13px; background:${bg};"><i class="fa-solid ${icon}"></i></span>
            <span style="font-weight:600;">${escapeHtml(catLabel)}</span>
          </div>
        </td>
        <td>${escapeHtml(walletText)}</td>
        <td>${formatDateTime(t.transaction_date)}</td>
        <td style="color:var(--text-muted);">${escapeHtml(t.note || '—')}</td>
        <td style="text-align:right; font-weight:700; color:${color};">${sign}${formatMoney(t.amount)}</td>
        <td style="text-align:center;" onclick="event.stopPropagation()">
          <button class="btn btn-outline btn-sm" onclick="viewTxDetail(${t.id})"><i class="fa-solid fa-eye"></i></button>
        </td>
      </tr>
    `;
  }).join('') || '<tr><td colspan="6" style="text-align:center; color:var(--text-muted);">Không có giao dịch phù hợp.</td></tr>';

  const pg = data.pagination;
  document.getElementById('tx-pagination').innerHTML = `
    <div>Hiển thị trang ${pg.page} / ${Math.max(1, pg.totalPages)} (Tổng ${pg.total} giao dịch)</div>
    <div style="display:flex; gap:6px;">
      <button class="btn btn-outline btn-sm" ${pg.page <= 1 ? 'disabled' : ''} onclick="loadTransactions(${pg.page - 1})">Trước</button>
      <button class="btn btn-outline btn-sm" ${pg.page >= pg.totalPages ? 'disabled' : ''} onclick="loadTransactions(${pg.page + 1})">Sau</button>
    </div>
  `;
}

document.getElementById('tx-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const id = document.getElementById('tx-id').value;
  const type = document.getElementById('tx-type').value;
  const formData = new FormData();
  formData.append('type', type);
  formData.append('amount', document.getElementById('tx-amount').value);
  formData.append('wallet_id', document.getElementById('tx-wallet').value);
  if (type === 'transfer') {
    formData.append('to_wallet_id', document.getElementById('tx-towallet').value);
  } else {
    formData.append('category_id', document.getElementById('tx-category').value);
  }
  formData.append('transaction_date', document.getElementById('tx-date').value);
  formData.append('note', document.getElementById('tx-note').value);
  const fileInp = document.getElementById('tx-receipt');
  if (fileInp.files[0]) {
    formData.append('receipt', fileInp.files[0]);
  }

  try {
    const res = await apiFetch(id ? `/transactions/${id}` : '/transactions', {
      method: id ? 'PUT' : 'POST',
      body: formData
    });
    closeModal('tx-form-modal');
    showToast(res.message, 'success');

    if (res.budgetAlerts && res.budgetAlerts.length > 0) {
      document.getElementById('tx-budget-alert-area').innerHTML = res.budgetAlerts.map(b => `
        <div class="alert ${b.level === 'danger' ? 'alert-danger' : 'alert-warning'}">
          <i class="fa-solid fa-triangle-exclamation"></i>
          <div><strong>Cảnh báo ngân sách "${escapeHtml(b.budgetName)}":</strong> Đã sử dụng <strong>${b.ratio}%</strong> hạn mức (${formatMoney(b.spent)} / ${formatMoney(b.limit)}).</div>
        </div>
      `).join('');
    }

    await loadRefs();
    await loadTransactions(currentPage);
  } catch (err) {
    showToast(err.message, 'danger');
  }
});

async function viewTxDetail(id) {
  try {
    const { transaction: t } = await apiFetch(`/transactions/${id}`);
    const typeLabel = t.type === 'income' ? 'Khoản Thu' : t.type === 'expense' ? 'Khoản Chi' : 'Chuyển khoản';
    const walletLabel = t.type === 'transfer' ? `${t.wallet_name} → ${t.to_wallet_name}` : t.wallet_name;
    const receiptHtml = t.receipt_image
      ? `<div><strong>Hóa đơn đính kèm:</strong><br><img src="${UPLOADS_BASE}${t.receipt_image}" style="max-width:100%; border-radius:8px; margin-top:6px; border:1px solid var(--border);"></div>`
      : '';

    document.getElementById('tx-detail-body').innerHTML = `
      <div style="display:flex; justify-content:space-between;"><span>Loại giao dịch:</span><strong>${typeLabel}</strong></div>
      <div style="display:flex; justify-content:space-between;"><span>Số tiền:</span><strong style="font-size:18px;">${formatMoney(t.amount)}</strong></div>
      <div style="display:flex; justify-content:space-between;"><span>Danh mục:</span><strong>${escapeHtml(t.category_name || 'Chuyển khoản nội bộ')}</strong></div>
      <div style="display:flex; justify-content:space-between;"><span>Ví:</span><strong>${escapeHtml(walletLabel)}</strong></div>
      <div style="display:flex; justify-content:space-between;"><span>Ngày giờ:</span><strong>${formatDateTime(t.transaction_date)}</strong></div>
      <div><span>Ghi chú:</span><p style="background:#f8fafc; padding:10px; border-radius:8px; margin-top:4px;">${escapeHtml(t.note || 'Không có ghi chú')}</p></div>
      ${receiptHtml}
    `;

    document.getElementById('detail-edit-btn').onclick = () => {
      closeModal('tx-detail-modal');
      openEditTxModal(t);
    };
    document.getElementById('detail-delete-btn').onclick = () => deleteTx(t.id);
    openModal('tx-detail-modal');
  } catch (err) {
    showToast(err.message, 'danger');
  }
}

function openEditTxModal(t) {
  document.getElementById('tx-id').value = t.id;
  document.getElementById('tx-modal-title').textContent = 'Chỉnh sửa giao dịch';
  switchTxType(t.type);
  document.getElementById('tx-amount').value = t.amount;
  if (t.category_id) document.getElementById('tx-category').value = t.category_id;
  document.getElementById('tx-wallet').value = t.wallet_id;
  if (t.to_wallet_id) document.getElementById('tx-towallet').value = t.to_wallet_id;
  const d = new Date(t.transaction_date);
  d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
  document.getElementById('tx-date').value = d.toISOString().slice(0, 16);
  document.getElementById('tx-note').value = t.note || '';
  openModal('tx-form-modal');
}

async function deleteTx(id) {
  if (!confirm('Bạn có chắc chắn muốn xóa giao dịch này?')) return;
  try {
    const res = await apiFetch(`/transactions/${id}`, { method: 'DELETE' });
    closeModal('tx-detail-modal');
    showToast(res.message, 'success');
    await loadRefs();
    await loadTransactions(currentPage);
  } catch (err) {
    showToast(err.message, 'danger');
  }
}
</script>

<?php require_once __DIR__ . '/includes/app_shell_end.php'; ?>
