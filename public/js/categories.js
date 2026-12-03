(function () {
  const catModal = document.getElementById('catModal');
  const catModalTitle = document.getElementById('catModalTitle');
  const openAddCatBtn = document.getElementById('openAddCatBtn');
  const closeCatModal = document.getElementById('closeCatModal');
  const catActionInput = document.getElementById('catActionInput');
  const editCatId = document.getElementById('editCatId');
  const catNameInput = document.getElementById('catNameInput');
  const catTypeSelect = document.getElementById('catTypeSelect');
  const catColorSelect = document.getElementById('catColorSelect');
  const searchInput = document.getElementById('catSearchInput');

  openAddCatBtn?.addEventListener('click', () => {
    if (catModalTitle) catModalTitle.textContent = 'Thêm danh mục mới';
    if (catActionInput) catActionInput.value = 'create';
    if (editCatId) editCatId.value = '';
    if (catNameInput) catNameInput.value = '';
    if (catTypeSelect) {
      catTypeSelect.disabled = false;
      catTypeSelect.value = catTypeSelect.dataset.default || 'Chi';
    }
    if (catModal) catModal.hidden = false;
  });

  document.querySelectorAll('[data-edit-cat]').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (catModalTitle) catModalTitle.textContent = 'Chỉnh sửa danh mục';
      if (catActionInput) catActionInput.value = 'update';
      if (editCatId) editCatId.value = btn.dataset.editCat || '';
      if (catNameInput) catNameInput.value = btn.dataset.name || '';
      if (catTypeSelect) {
        catTypeSelect.value = btn.dataset.type || 'Chi';
        catTypeSelect.disabled = true;
      }
      if (catColorSelect && btn.dataset.color) {
        catColorSelect.value = btn.dataset.color;
      }
      if (catModal) catModal.hidden = false;
    });
  });

  closeCatModal?.addEventListener('click', () => {
    if (catModal) catModal.hidden = true;
  });

  catModal?.addEventListener('click', (e) => {
    if (e.target === catModal) catModal.hidden = true;
  });

  searchInput?.addEventListener('input', () => {
    const kw = searchInput.value.trim().toLowerCase();
    document.querySelectorAll('.cat-card').forEach((card) => {
      const name = (card.dataset.name || '').toLowerCase();
      card.hidden = kw !== '' && !name.includes(kw);
    });
  });
})();
