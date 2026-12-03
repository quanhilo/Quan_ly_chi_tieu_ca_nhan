(function () {
  const editModal = document.getElementById('editModal');
  const editTxBtn = document.getElementById('editTxBtn');
  const closeEditModal = document.getElementById('closeEditModal');
  const deleteForm = document.getElementById('deleteTxForm');

  editTxBtn?.addEventListener('click', () => {
    if (editModal) editModal.hidden = false;
  });

  closeEditModal?.addEventListener('click', () => {
    if (editModal) editModal.hidden = true;
  });

  editModal?.addEventListener('click', (e) => {
    if (e.target === editModal) editModal.hidden = true;
  });

  deleteForm?.addEventListener('submit', (e) => {
    if (!confirm('Bạn có chắc muốn xóa giao dịch này và hoàn tác số dư ví?')) {
      e.preventDefault();
    }
  });
})();
