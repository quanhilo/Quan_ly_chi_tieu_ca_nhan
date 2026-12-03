(function () {
  const walletModal = document.getElementById('walletModal');
  const walletModalTitle = document.getElementById('walletModalTitle');
  const walletActionInput = document.getElementById('walletActionInput');
  const editWalletId = document.getElementById('editWalletId');
  const walletNameInput = document.getElementById('walletNameInput');
  const walletBalanceLabel = document.getElementById('walletBalanceLabel');
  const walletBalanceInput = document.getElementById('walletBalanceInput');
  const openAddWalletBtn = document.getElementById('openAddWalletBtn');
  const closeWalletModal = document.getElementById('closeWalletModal');

  const transferModal = document.getElementById('transferModal');
  const openTransferBtn = document.getElementById('openTransferBtn');
  const closeTransferModal = document.getElementById('closeTransferModal');

  openAddWalletBtn?.addEventListener('click', () => {
    if (walletModalTitle) walletModalTitle.textContent = 'Thêm ví mới';
    if (walletActionInput) walletActionInput.value = 'create';
    if (editWalletId) editWalletId.value = '';
    if (walletNameInput) walletNameInput.value = '';
    if (walletBalanceLabel) walletBalanceLabel.textContent = 'Số dư ban đầu (đ)';
    if (walletBalanceInput) walletBalanceInput.value = '0';
    if (walletModal) walletModal.hidden = false;
  });

  document.querySelectorAll('[data-edit-wallet]').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (walletModalTitle) walletModalTitle.textContent = 'Chỉnh sửa ví';
      if (walletActionInput) walletActionInput.value = 'update';
      if (editWalletId) editWalletId.value = btn.dataset.editWallet || '';
      if (walletNameInput) walletNameInput.value = btn.dataset.name || '';
      if (walletBalanceLabel) walletBalanceLabel.textContent = 'Số dư hiện tại (đ)';
      if (walletBalanceInput) walletBalanceInput.value = btn.dataset.balance || '0';
      if (walletModal) walletModal.hidden = false;
    });
  });

  closeWalletModal?.addEventListener('click', () => {
    if (walletModal) walletModal.hidden = true;
  });

  walletModal?.addEventListener('click', (e) => {
    if (e.target === walletModal) walletModal.hidden = true;
  });

  openTransferBtn?.addEventListener('click', () => {
    if (transferModal) transferModal.hidden = false;
  });

  closeTransferModal?.addEventListener('click', () => {
    if (transferModal) transferModal.hidden = true;
  });

  transferModal?.addEventListener('click', (e) => {
    if (e.target === transferModal) transferModal.hidden = true;
  });
})();
