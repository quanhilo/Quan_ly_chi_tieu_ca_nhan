<?php
$pageTitle = 'Báo cáo & Thống kê Tài chính';
$activeNav = 'reports';
require_once __DIR__ . '/includes/app_shell_start.php';
?>

<!-- Filter & Export Bar (SR-5.4, SR-5.6) -->
<div class="card" style="margin-bottom:20px;">
  <div style="display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:12px;">
    <div style="display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end;">
      <div>
        <label class="form-label">Khoảng thời gian</label>
        <select id="r-range" class="form-control" onchange="onRangeChange()">
          <option value="this_month">Tháng này</option>
          <option value="this_week">Tuần này</option>
          <option value="last_month">Tháng trước</option>
          <option value="this_year">Năm nay</option>
          <option value="custom">Tùy chỉnh...</option>
        </select>
      </div>
      <div id="custom-dates" style="display:none; gap:8px;">
        <div>
          <label class="form-label">Từ ngày</label>
          <input type="date" id="r-start" class="form-control">
        </div>
        <div>
          <label class="form-label">Đến ngày</label>
          <input type="date" id="r-end" class="form-control">
        </div>
      </div>
      <div>
        <label class="form-label">Phân tích cơ cấu</label>
        <select id="r-breakdown-type" class="form-control" onchange="loadReports()">
          <option value="expense">Khoản Chi</option>
          <option value="income">Khoản Thu</option>
        </select>
      </div>
      <button class="btn btn-primary" onclick="loadReports()"><i class="fa-solid fa-rotate"></i> Cập nhật</button>
    </div>

    <div style="display:flex; gap:8px;">
      <button class="btn btn-success btn-sm" onclick="exportData('xlsx')"><i class="fa-solid fa-file-excel"></i> Xuất Excel (.xlsx)</button>
      <button class="btn btn-outline btn-sm" onclick="exportData('csv')"><i class="fa-solid fa-file-csv"></i> Xuất CSV</button>
    </div>
  </div>
</div>

<!-- Summary Cards -->
<div class="grid grid-3" style="margin-bottom:20px;">
  <div class="card stat-card">
    <div>
      <div class="stat-label">Tổng Thu</div>
      <div class="stat-value" style="color:var(--success);" id="rep-income">0 ₫</div>
    </div>
    <div class="stat-icon" style="background:var(--success-light); color:var(--success);"><i class="fa-solid fa-arrow-up"></i></div>
  </div>
  <div class="card stat-card">
    <div>
      <div class="stat-label">Tổng Chi</div>
      <div class="stat-value" style="color:var(--danger);" id="rep-expense">0 ₫</div>
    </div>
    <div class="stat-icon" style="background:var(--danger-light); color:var(--danger);"><i class="fa-solid fa-arrow-down"></i></div>
  </div>
  <div class="card stat-card">
    <div>
      <div class="stat-label">Số dư ròng (Tiết kiệm / Thâm hụt)</div>
      <div class="stat-value" id="rep-net">0 ₫</div>
    </div>
    <div class="stat-icon" style="background:var(--info-light); color:var(--info);"><i class="fa-solid fa-piggy-bank"></i></div>
  </div>
</div>

<!-- Charts (SR-5.4 & SR-5.5) -->
<div class="grid grid-2" style="margin-bottom:20px;">
  <div class="card">
    <div class="card-header"><h3 class="card-title">Biểu đồ Tổng quan Thu - Chi (Cash Flow)</h3></div>
    <canvas id="cashflowChart" height="170"></canvas>
  </div>
  <div class="card">
    <div class="card-header"><h3 class="card-title">Cơ cấu Danh mục (%)</h3></div>
    <div style="max-width:300px; margin:0 auto;">
      <canvas id="structureChart"></canvas>
    </div>
  </div>
</div>

<!-- Category Breakdown List (SR-5.5: clickable to filter transactions) -->
<div class="card">
  <div class="card-header">
    <h3 class="card-title">Chi tiết theo danh mục (Bấm vào danh mục để xem hóa đơn)</h3>
  </div>
  <div id="breakdown-list" style="display:flex; flex-direction:column; gap:10px;"></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
let cashflowChartInstance = null;
let structureChartInstance = null;

document.addEventListener('DOMContentLoaded', () => {
  if (!requireAuth('user')) return;
  loadReports();
});

function onRangeChange() {
  const val = document.getElementById('r-range').value;
  document.getElementById('custom-dates').style.display = val === 'custom' ? 'flex' : 'none';
  if (val !== 'custom') loadReports();
}

function getQueryString() {
  return new URLSearchParams({
    range: document.getElementById('r-range').value,
    startDate: document.getElementById('r-start').value,
    endDate: document.getElementById('r-end').value,
    breakdownType: document.getElementById('r-breakdown-type').value
  }).toString();
}

async function loadReports() {
  try {
    const data = await apiFetch(`/reports/summary?${getQueryString()}`);

    document.getElementById('rep-income').textContent = formatMoney(data.totalIncome);
    document.getElementById('rep-expense').textContent = formatMoney(data.totalExpense);
    const netEl = document.getElementById('rep-net');
    netEl.textContent = formatMoney(data.netBalance);
    netEl.style.color = data.netBalance >= 0 ? 'var(--success)' : 'var(--danger)';

    // Cash Flow Bar Chart
    if (cashflowChartInstance) cashflowChartInstance.destroy();
    const cfLabels = data.cashFlow.map(r => r.period_label);
    cashflowChartInstance = new Chart(document.getElementById('cashflowChart').getContext('2d'), {
      type: 'bar',
      data: {
        labels: cfLabels.length ? cfLabels : ['Không có dữ liệu'],
        datasets: [
          { label: 'Tổng Thu', data: cfLabels.length ? data.cashFlow.map(r => r.income) : [0], backgroundColor: '#10b981', borderRadius: 4 },
          { label: 'Tổng Chi', data: cfLabels.length ? data.cashFlow.map(r => r.expense) : [0], backgroundColor: '#ef4444', borderRadius: 4 }
        ]
      },
      options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });

    // Structure Doughnut Chart
    if (structureChartInstance) structureChartInstance.destroy();
    const bd = data.breakdown;
    structureChartInstance = new Chart(document.getElementById('structureChart').getContext('2d'), {
      type: 'doughnut',
      data: {
        labels: bd.length ? bd.map(b => b.name) : ['Chưa có dữ liệu'],
        datasets: [{
          data: bd.length ? bd.map(b => b.total) : [1],
          backgroundColor: bd.length ? bd.map(b => b.color) : ['#e2e8f0']
        }]
      },
      options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });

    // Breakdown clickable list (SR-5.5)
    const listEl = document.getElementById('breakdown-list');
    listEl.innerHTML = bd.map(b => `
      <a href="transactions.php?category_id=${b.category_id}" style="display:flex; align-items:center; justify-content:space-between; padding:12px 14px; background:#f8fafc; border-radius:10px; color:var(--text); text-decoration:none; border:1px solid var(--border);">
        <div style="display:flex; align-items:center; gap:12px;">
          <div class="cat-icon" style="background:${escapeHtml(b.color)};"><i class="fa-solid ${escapeHtml(b.icon)}"></i></div>
          <div>
            <div style="font-weight:700;">${escapeHtml(b.name)}</div>
            <div style="font-size:12px; color:var(--text-muted);">Chiếm ${b.percentage}% tổng số</div>
          </div>
        </div>
        <div style="font-weight:800;">${formatMoney(b.total)} <i class="fa-solid fa-chevron-right" style="font-size:12px; color:var(--text-muted); margin-left:6px;"></i></div>
      </a>
    `).join('') || '<div style="color:var(--text-muted); text-align:center;">Không có dữ liệu trong khoảng thời gian này.</div>';
  } catch (err) {
    showToast(err.message, 'danger');
  }
}

// SR-5.6: Export Excel / CSV
function exportData(format) {
  const token = getToken();
  const qs = new URLSearchParams({
    range: document.getElementById('r-range').value,
    startDate: document.getElementById('r-start').value,
    endDate: document.getElementById('r-end').value,
    format,
    token
  });
  window.location.href = `${API_BASE}/reports/export?${qs.toString()}`;
}
</script>

<?php require_once __DIR__ . '/includes/app_shell_end.php'; ?>
