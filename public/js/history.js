(function () {
  const filterForm = document.getElementById('historyFilterForm');
  const toggleAdvancedBtn = document.getElementById('toggleAdvancedBtn');
  const advancedPanel = document.getElementById('advancedPanel');
  const openAddTxBtn = document.getElementById('openAddTxBtn');
  const closeModalBtn = document.getElementById('closeModalBtn');
  const addTxModal = document.getElementById('addTxModal');
  const newTypeSelect = document.getElementById('newType');
  const newCatWrap = document.getElementById('newCatWrap');
  const newSourceWrap = document.getElementById('newSourceWrap');
  const newTargetWrap = document.getElementById('newTargetWrap');

  toggleAdvancedBtn?.addEventListener('click', () => {
    if (advancedPanel) advancedPanel.hidden = !advancedPanel.hidden;
  });

  filterForm?.querySelectorAll('select').forEach((sel) => {
    sel.addEventListener('change', () => filterForm.submit());
  });

  openAddTxBtn?.addEventListener('click', () => {
    if (addTxModal) addTxModal.hidden = false;
  });

  closeModalBtn?.addEventListener('click', () => {
    if (addTxModal) addTxModal.hidden = true;
  });

  addTxModal?.addEventListener('click', (e) => {
    if (e.target === addTxModal) addTxModal.hidden = true;
  });

  function syncModalFields() {
    if (!newTypeSelect) return;
    const type = newTypeSelect.value;
    if (newCatWrap) newCatWrap.hidden = type === 'Chuyển khoản';
    if (newSourceWrap) newSourceWrap.hidden = type === 'Thu';
    if (newTargetWrap) newTargetWrap.hidden = type === 'Chi';

    const catSelect = document.getElementById('newCategory');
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

  newTypeSelect?.addEventListener('change', syncModalFields);
  syncModalFields();
})();
