(function () {
  const monthSelect = document.getElementById('monthSelect');
  const txModal = document.getElementById('txModal');
  const closeTxModalBtn = document.getElementById('closeTxModal');
  const openTxBtns = document.querySelectorAll('[data-open-tx]');
  const txTypeSelect = document.getElementById('txType');
  const txCatWrap = document.getElementById('txCatWrap');
  const txSourceWrap = document.getElementById('txSourceWrap');
  const txTargetWrap = document.getElementById('txTargetWrap');
  const notifBtn = document.getElementById('notifBtn');

  monthSelect?.addEventListener('change', () => {
    window.location.href = `dashboard.php?month=${encodeURIComponent(monthSelect.value)}`;
  });

  openTxBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      if (txModal) txModal.hidden = false;
    });
  });

  closeTxModalBtn?.addEventListener('click', () => {
    if (txModal) txModal.hidden = true;
  });

  txModal?.addEventListener('click', (e) => {
    if (e.target === txModal) txModal.hidden = true;
  });

  function syncTxFields() {
    if (!txTypeSelect) return;
    const type = txTypeSelect.value;
    if (txCatWrap) txCatWrap.hidden = type === 'Chuyển khoản';
    if (txSourceWrap) txSourceWrap.hidden = type === 'Thu';
    if (txTargetWrap) txTargetWrap.hidden = type === 'Chi';

    const catSelect = document.getElementById('txCategory');
    if (catSelect) {
      Array.from(catSelect.options).forEach((opt) => {
        const optType = opt.dataset.type || '';
        opt.hidden = optType !== '' && optType !== type;
      });
      const firstVisible = Array.from(catSelect.options).find((o) => !o.hidden);
      if (firstVisible && catSelect.selectedOptions[0]?.hidden) {
        catSelect.value = firstVisible.value;
      }
    }
  }

  txTypeSelect?.addEventListener('change', syncTxFields);
  syncTxFields();

  notifBtn?.addEventListener('click', () => {
    const count = Number(notifBtn.dataset.unread || 0);
    alert(count > 0 ? `Bạn có ${count} thông báo mới.` : 'Hiện không có thông báo mới.');
  });

  // Vẽ biểu đồ cột 7 ngày gần nhất trên Canvas
  const canvas = document.getElementById('weeklyChart');
  if (canvas && canvas.getContext) {
    const ctx = canvas.getContext('2d');
    const data = Array.isArray(window.__WEEKLY_CHART__) ? window.__WEEKLY_CHART__ : [];
    const w = canvas.width;
    const h = canvas.height;
    ctx.clearRect(0, 0, w, h);

    const padLeft = 42;
    const padRight = 14;
    const padTop = 16;
    const padBottom = 28;
    const plotW = w - padLeft - padRight;
    const plotH = h - padTop - padBottom;

    // Đường lưới ngang
    ctx.strokeStyle = '#e5e7eb';
    ctx.lineWidth = 1;
    for (let i = 0; i <= 4; i++) {
      const y = padTop + (plotH / 4) * i;
      ctx.beginPath();
      ctx.moveTo(padLeft, y);
      ctx.lineTo(w - padRight, y);
      ctx.stroke();
    }

    if (!data.length) {
      ctx.fillStyle = '#6b7280';
      ctx.font = '12px Segoe UI, Arial, sans-serif';
      ctx.textAlign = 'center';
      ctx.fillText('Chưa có dữ liệu giao dịch trong 7 ngày qua', w / 2, h / 2);
      return;
    }

    const maxVal = Math.max(
      1,
      ...data.map((d) => Math.max(Number(d.income || 0), Number(d.expense || 0)))
    );

    const groupW = plotW / data.length;
    const barW = Math.min(18, Math.max(8, groupW * 0.28));

    data.forEach((d, idx) => {
      const cx = padLeft + groupW * idx + groupW / 2;
      const incH = (Number(d.income || 0) / maxVal) * plotH;
      const expH = (Number(d.expense || 0) / maxVal) * plotH;

      // Thu (đen)
      ctx.fillStyle = '#111827';
      ctx.fillRect(cx - barW - 2, padTop + plotH - incH, barW, incH);

      // Chi (xám)
      ctx.fillStyle = '#9ca3af';
      ctx.fillRect(cx + 2, padTop + plotH - expH, barW, expH);

      // Nhãn ngày
      ctx.fillStyle = '#4b5563';
      ctx.font = '11px Segoe UI, Arial, sans-serif';
      ctx.textAlign = 'center';
      ctx.fillText(String(d.day || '').slice(5), cx, h - 8);
    });
  }
})();
