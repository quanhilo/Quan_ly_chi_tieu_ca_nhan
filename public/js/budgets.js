(function () {
  const budgetModal = document.getElementById('budgetModal');
  const budgetModalTitle = document.getElementById('budgetModalTitle');
  const openAddBudgetBtn = document.getElementById('openAddBudgetBtn');
  const closeBudgetModal = document.getElementById('closeBudgetModal');
  const budgetActionInput = document.getElementById('budgetActionInput');
  const editBudgetId = document.getElementById('editBudgetId');
  const budgetCatSelect = document.getElementById('budgetCategoryInput');
  const budgetLimitInput = document.getElementById('budgetLimitInput');
  const budgetPeriodSelect = document.getElementById('budgetPeriodInput');
  const filterForm = document.getElementById('budgetFilterForm');

  filterForm?.querySelectorAll('select').forEach((sel) => {
    sel.addEventListener('change', () => filterForm.submit());
  });

  openAddBudgetBtn?.addEventListener('click', () => {
    if (budgetModalTitle) budgetModalTitle.textContent = 'Thêm ngân sách';
    if (budgetActionInput) budgetActionInput.value = 'create';
    if (editBudgetId) editBudgetId.value = '';
    if (budgetCatSelect) {
      budgetCatSelect.disabled = false;
      budgetCatSelect.value = '';
    }
    if (budgetLimitInput) budgetLimitInput.value = '';
    if (budgetPeriodSelect) budgetPeriodSelect.value = 'Hàng tháng';
    if (budgetModal) budgetModal.hidden = false;
  });

  document.querySelectorAll('[data-edit-budget]').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (budgetModalTitle) budgetModalTitle.textContent = 'Chỉnh sửa ngân sách';
      if (budgetActionInput) budgetActionInput.value = 'update';
      if (editBudgetId) editBudgetId.value = btn.dataset.editBudget || '';
      if (budgetCatSelect) {
        budgetCatSelect.value = btn.dataset.cat || '';
        budgetCatSelect.disabled = true;
      }
      if (budgetLimitInput) budgetLimitInput.value = btn.dataset.limit || '';
      if (budgetPeriodSelect) budgetPeriodSelect.value = btn.dataset.period || 'Hàng tháng';
      if (budgetModal) budgetModal.hidden = false;
    });
  });

  closeBudgetModal?.addEventListener('click', () => {
    if (budgetModal) budgetModal.hidden = true;
  });

  budgetModal?.addEventListener('click', (e) => {
    if (e.target === budgetModal) budgetModal.hidden = true;
  });
})();
