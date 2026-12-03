<?php
$pageTitle = 'Quản lý Ví & Nguồn tiền';
$activeNav = 'wallets';
require_once __DIR__ . '/includes/app_shell_start.php';
?>

<div class="card" style="margin-bottom:20px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
  <div>
    <div style="font-size:13px; color:var(--text-muted);">Tổng số dư khả dụng</div>
    <div style="font-size:26px; font-weight:800; color:var(--primary);" id="wallets-total-balance">0 ₫</div>
  </div>
  <div style="display:flex; gap:10px;">
    <a href="transactions.php?add=1" class="btn btn-outline"><i class="fa-solid fa-right-left"></i> Chuyển tiền nội bộ</a>
    <button class="btn btn-primary" onclick="openWalletModal()"><i class="fa-solid fa-plus"></i> Tạo Ví mới</button>
  </div>
</div>

<div id="wallets-grid" class="grid grid-3"></div>

<!-- Add / Edit Wallet Modal -->
<div class="modal-backdrop" id="wallet-modal">
  <div class="modal">
    <div class="modal-header">
      <h3 class="card-title" id="wallet-modal-title">Tạo Ví mới</h3>
      <button class="modal-close" onclick="closeModal('wallet-modal')">&times;</button>
    </div>
    <form id="wallet-form">
      <input type="hidden" id="w-id">
      <div class="form-group">
        <label class="form-label">Tên Ví <span style="color:var(--danger);">*</span></label>
        <input type="text" id="w-name" class="form-control" placeholder="VD: Tiền mặt, Thẻ VCB, Momo..." required>
      </div>
      <div class="grid grid-2">
        <div class="form-group">
          <label class="form-label">Loại Ví</label>
          <select id="w-type" class="form-control">
            <option value="cash">Tiền mặt</option>
            <option value="bank">Tài khoản Ngân hàng</option>
            <option value="ewallet">Ví điện tử</option>
            <option value="credit">Thẻ tín dụng</option>
            <option value="other">Khác</option>
          </select>
        </div>
        <div class="form-group" id="w-init-group">
          <label class="form-label">Số dư ban đầu</label>
          <input type="number" id="w-balance" class="form-control" value="0" step="any">
        </div>
      </div>
      <div class="grid grid-2">
        <div class="form-group">
          <label class="form-label">Biểu tượng</label>
          <select id="w-icon" class="form-control">
            <option value="fa-wallet">Ví (Wallet)</option>
            <option value="fa-money-bill">Tiền mặt</option>
            <option value="fa-building-columns">Ngân hàng</option>
            <option value="fa-credit-card">Thẻ tín dụng</option>
            <option value="fa-mobile-screen">Ví điện tử</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Màu sắc</label>
          <input type="color" id="w-color" class="form-control" value="#10b981" style="height:42px; padding:4px;">
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Lưu thông tin Ví</button>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  if (!requireAuth('user')) return;
  loadWallets();
});

async function loadWallets() {
  const data = await apiFetch('/wallets?includeArchived=true');
  document.getElementById('wallets-total-balance').textContent = formatMoney(data.totalBalance);

  const grid = document.getElementById('wallets-grid');
  grid.innerHTML = data.wallets.map(w => `
    <div class="card" style="${w.is_archived ? 'opacity:0.65; background:#f1f5f9;' : ''}">
      <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:14px;">
        <div style="display:flex; align-items:center; gap:12px;">
          <div class="cat-icon" style="background:${escapeHtml(w.color)}; width:44px; height:44px; font-size:18px;">
            <i class="fa-solid ${escapeHtml(w.icon)}"></i>
          </div>
          <div>
            <div style="font-weight:700; font-size:16px;">${escapeHtml(w.name)}</div>
            <div style="font-size:12px; color:var(--text-muted);">${escapeHtml(w.type.toUpperCase())} ${w.is_archived ? '(Đã ẩn)' : ''}</div>
          </div>
        </div>
      </div>
      <div style="font-size:22px; font-weight:800; margin-bottom:16px;">${formatMoney(w.balance)}</div>
      <div style="display:flex; gap:8px;">
        <button class="btn btn-outline btn-sm" style="flex:1;" onclick='editWallet(${JSON.stringify(w)})'><i class="fa-solid fa-pen"></i> Sửa</button>
        ${w.is_archived
          ? `<button class="btn btn-success btn-sm" onclick="toggleArchive(${w.id}, false)">Hiện lại</button>`
          : `<button class="btn btn-danger btn-sm" onclick="deleteWallet(${w.id})"><i class="fa-solid fa-trash"></i> Xóa</button>`
        }
      </div>
    </div>
  `).join('');
}

function openWalletModal() {
  document.getElementById('w-id').value = '';
  document.getElementById('wallet-modal-title').textContent = 'Tạo Ví mới';
  document.getElementById('w-name').value = '';
  document.getElementById('w-type').value = 'cash';
  document.getElementById('w-balance').value = '0';
  document.getElementById('w-init-group').style.display = 'block';
  openModal('wallet-modal');
}

function editWallet(w) {
  document.getElementById('w-id').value = w.id;
  document.getElementById('wallet-modal-title').textContent = 'Chỉnh sửa thông tin Ví';
  document.getElementById('w-name').value = w.name;
  document.getElementById('w-type').value = w.type;
  document.getElementById('w-icon').value = w.icon;
  document.getElementById('w-color').value = w.color;
  document.getElementById('w-init-group').style.display = 'none';
  openModal('wallet-modal');
}

document.getElementById('wallet-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const id = document.getElementById('w-id').value;
  const payload = {
    name: document.getElementById('w-name').value,
    type: document.getElementById('w-type').value,
    icon: document.getElementById('w-icon').value,
    color: document.getElementById('w-color').value
  };
  if (!id) payload.initial_balance = document.getElementById('w-balance').value;

  try {
    const res = await apiFetch(id ? `/wallets/${id}` : '/wallets', {
      method: id ? 'PUT' : 'POST',
      body: JSON.stringify(payload)
    });
    closeModal('wallet-modal');
    showToast(res.message, 'success');
    loadWallets();
  } catch (err) {
    showToast(err.message, 'danger');
  }
});

async function deleteWallet(id) {
  if (!confirm('Bạn có muốn xóa ví này?')) return;
  try {
    const res = await apiFetch(`/wallets/${id}`, { method: 'DELETE' });
    showToast(res.message, 'success');
    loadWallets();
  } catch (err) {
    if (err.data && err.data.hasTransactions) {
      if (confirm(err.message + '\n\nBạn có muốn Ẩn/Lưu trữ ví này ngay bây giờ không?')) {
        await toggleArchive(id, true);
      }
    } else {
      showToast(err.message, 'danger');
    }
  }
}

async function toggleArchive(id, archive) {
  try {
    await apiFetch(`/wallets/${id}`, {
      method: 'PUT',
      body: JSON.stringify({ is_archived: archive })
    });
    showToast(archive ? 'Đã ẩn/lưu trữ ví.' : 'Đã hiện lại ví.', 'success');
    loadWallets();
  } catch (err) {
    showToast(err.message, 'danger');
  }
}
</script>

<?php require_once __DIR__ . '/includes/app_shell_end.php'; ?>
