(function () {
  const barsContainer = document.getElementById('barsContainer');
  const customDateBox = document.getElementById('customDateBox');
  const series = Array.isArray(window.__REPORT_SERIES__) ? window.__REPORT_SERIES__ : [];

  if (barsContainer) {
    if (!series.length) {
      barsContainer.innerHTML =
        '<div style="width:100%;text-align:center;color:#4b5563;font-size:13px;align-self:center;">Chưa có dữ liệu thu chi trong khoảng thời gian này.</div>';
    } else {
      const maxVal = Math.max(
        1,
        ...series.map((s) => Math.max(Number(s.income || 0), Number(s.expense || 0)))
      );

      barsContainer.innerHTML = series
        .map((s) => {
          const incPct = Math.round((Number(s.income || 0) / maxVal) * 100);
          const expPct = Math.round((Number(s.expense || 0) / maxVal) * 100);
          return `
            <div class="bar-group" title="${s.label} | Thu: ${Number(s.income || 0).toLocaleString('vi-VN')}đ | Chi: ${Number(s.expense || 0).toLocaleString('vi-VN')}đ">
              <div class="bar-pair">
                <div class="bar bar-income" style="height:${incPct}%"></div>
                <div class="bar bar-expense" style="height:${expPct}%"></div>
              </div>
              <span class="bar-x-label">${s.label}</span>
            </div>
          `;
        })
        .join('');
    }
  }

  customDateBox?.addEventListener('click', () => {
    const currentFrom = customDateBox.dataset.from || '';
    const currentTo = customDateBox.dataset.to || '';
    const from = prompt('Nhập ngày bắt đầu (YYYY-MM-DD):', currentFrom);
    if (!from) return;
    const to = prompt('Nhập ngày kết thúc (YYYY-MM-DD):', currentTo);
    if (!to) return;
    window.location.href = `reports.php?period=custom&date_from=${encodeURIComponent(from)}&date_to=${encodeURIComponent(to)}`;
  });
})();
