<?php
$pageTitle = 'Tổng quan Tài chính';
$activeNav = 'dashboard';
require_once __DIR__ . '/includes/app_shell_start.php';
?>

<div id="budget-alerts-container"></div>

<div class="grid grid-4" style="margin-bottom:24px;">
  <div class="card stat-card">
    <div>
      <div class="stat-label">Tổng tài sản (Các ví)</div>
      <div class="stat-value" id="stat-total-balance">0 ₫</div>
    </div>
    <div class="stat-icon" style="background:var(--primary-light); color:var(--primary);"><i class="fa-solid fa-vault"></i></div>
  </div>
  <div class="card stat-card">
    <div>
      <div class="stat-label">Tổng Thu (Tháng này)</div>
      <div class="stat-value" style="color:var(--success);" id="stat-income">0 ₫</div>
    </div>
    <div class="stat-icon" style="background:var(--success-light); color:var(--success);"><i class="fa-solid fa-arrow-trend-up"></i></div>
  </div>
  <div class="card stat-card">
    <div>
      <div class="stat-label">Tổng Chi (Tháng này)</div>
      <div class="stat-value" style="color:var(--danger);" id="stat-expense">0 ₫</div>
    </div>
    <div class="stat-icon" style="background:var(--danger-light); color:var(--danger);"><i class="fa-solid fa-arrow-trend-down"></i></div>
  </div>
  <div class="card stat-card">
    <div>
      <div class="stat-label">Số dư ròng (Tháng này)</div>
      <div class="stat-value" id="stat-net">0 ₫</div>
    </div>
    <div class="stat-icon" style="background:var(--info-light); color:var(--info);"><i class="fa-solid fa-scale-balanced"></i></div>
  </div>
</div>

<div class="grid grid-2" style="margin-bottom:24px;">
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Dòng tiền tháng này</h3>
      <a href="reports.php" class="btn btn-outline btn-sm">Xem báo cáo chi tiết</a>
    </div>
    <canvas id="dashCashflowChart" height="140"></canvas>
  </div>
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Ví của tôi</h3>
      <a href="wallets.php" class="btn btn-outline btn-sm">Quản lý Ví</a>
    </div>
    <div id="dash-wallets-list" style="display:flex; flex-direction:column; gap:10px;"></div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h3 class="card-title">Giao dịch gần đây</h3>
    <div style="display:flex; gap:8px;">
      <a href="transactions.php?add=1" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Thêm giao dịch</a>
      <a href="transactions.php" class="btn btn-outline btn-sm">Xem tất cả</a>
    </div>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Danh mục</th>
          <th>Ví</th>
          <th>Thời gian</th>
          <th>Ghi chú</th>
          <th style="text-align:right;">Số tiền</th>
        </tr>
      </thead>
      <tbody id="dash-recent-tx"></tbody>
    </table>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
  const user = requireAuth('user');
  if (!user) return;

  document.getElementById('topbar-actions').innerHTML = `
    <a href="transactions.php?add=1" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Ghi chép giao dịch</a>
  `;

  try {
    const [walletsData, summaryData, budgetsData, txData] = await Promise.all([
      apiFetch('/wallets'),
      apiFetch('/reports/summary?range=this_month'),
      apiFetch('/budgets'),
      apiFetch('/transactions?limit=6')
    ]);

    // Stats
    document.getElementById('stat-total-balance').textContent = formatMoney(walletsData.totalBalance);
    document.getElementById('stat-income').textContent = formatMoney(summaryData.totalIncome);
    document.getElementById('stat-expense').textContent = formatMoney(summaryData.totalExpense);
    const netEl = document.getElementById('stat-net');
    netEl.textContent = formatMoney(summaryData.netBalance);
    netEl.style.color = summaryData.netBalance >= 0 ? 'var(--success)' : 'var(--danger)';

    // SR-5.3: Budget Alert Banners
    const alerts = (budgetsData.budgets || []).filter(b => b.ratio >= 70);
    if (alerts.length > 0) {
      document.getElementById('budget-alerts-container').innerHTML = alerts.map(b => {
        const isDanger = b.ratio >= 90;
        return `
          <div class="alert ${isDanger ? 'alert-danger' : 'alert-warning'}">
            <i class="fa-solid fa-triangle-exclamation" style="margin-top:2px;"></i>
            <div>
              <strong>Cảnh báo ngân sách "${escapeHtml(b.name)}":</strong>
              Đã chi <strong>${formatMoney(b.spent)}</strong> / ${formatMoney(b.limit || b.amount_limit)} (<strong>${b.ratio}%</strong>).
              ${isDanger ? 'Đã chạm ngưỡng nguy hiểm/vượt mức!' : 'Sắp chạm ngưỡng hạn mức.'}
              <a href="budgets.php" style="margin-left:8px; font-weight:700;">Kiểm tra ngay &rarr;</a>
            </div>
          </div>
        `;
      }).join('');
    }

    // Wallets list
    const wList = document.getElementById('dash-wallets-list');
    wList.innerHTML = walletsData.wallets.map(w => `
      <div style="display:flex; align-items:center; justify-content:space-between; padding:10px 12px; background:#f8fafc; border-radius:10px;">
        <div style="display:flex; align-items:center; gap:10px;">
          <div class="cat-icon" style="background:${escapeHtml(w.color)};"><i class="fa-solid ${escapeHtml(w.icon)}"></i></div>
          <div>
            <div style="font-weight:600; font-size:14px;">${escapeHtml(w.name)}</div>
            <div style="font-size:12px; color:var(--text-muted);">${escapeHtml(w.type.toUpperCase())}</div>
          </div>
        </div>
        <div style="font-weight:700;">${formatMoney(w.balance)}</div>
      </div>
    `).join('') || '<div style="color:var(--text-muted);">Chưa có ví nào.</div>';

    // Cashflow Chart
    const ctx = document.getElementById('dashCashflowChart').getContext('2d');
    const labels = summaryData.cashFlow.map(r => r.period_label);
    new Chart(ctx, {
      type: 'bar',
      data: {
        labels: labels.length ? labels : ['Tháng này'],
        datasets: [
          { label: 'Thu nhập', data: labels.length ? summaryData.cashFlow.map(r => r.income) : [0], backgroundColor: '#10b981', borderRadius: 4 },
          { label: 'Chi tiêu', data: labels.length ? summaryData.cashFlow.map(r => r.expense) : [0], backgroundColor: '#ef4444', borderRadius: 4 }
        ]
      },
      options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });

    // Recent transactions
    const tbody = document.getElementById('dash-recent-tx');
    tbody.innerHTML = txData.transactions.map(t => {
      const isInc = t.type === 'income';
      const isTrf = t.type === 'transfer';
      const sign = isInc ? '+' : isTrf ? '' : '-';
      const color = isInc ? 'var(--success)' : isTrf ? 'var(--info)' : 'var(--danger)';
      const catLabel = isTrf ? 'Chuyển khoản nội bộ' : (t.category_name || 'Chưa phân loại');
      const icon = isTrf ? 'fa-right-left' : (t.category_icon || 'fa-tag');
      const bg = isTrf ? '#0ea5e9' : (t.category_color || '#64748b');
      const walletText = isTrf ? `${t.wallet_name} → ${t.to_wallet_name}` : t.wallet_name;
      return `
        <tr>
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
        </tr>
      `;
    }).join('') || '<tr><td colspan="5" style="text-align:center; color:var(--text-muted);">Chưa có giao dịch nào.</td></tr>';
  } catch (err) {
    showToast(err.message, 'danger');
  }
});
</script>

<?php require_once __DIR__ . '/includes/app_shell_end.php'; ?>
