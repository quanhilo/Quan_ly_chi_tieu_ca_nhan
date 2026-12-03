(function () {
  const form = document.getElementById('profileForm');
  const feedbackEl = document.getElementById('profileFeedback');
  const logoutBtn = document.getElementById('logoutTopBtn');

  function setError(msg) {
    if (!feedbackEl) return;
    feedbackEl.textContent = msg;
    feedbackEl.classList.remove('success');
  }

  form?.addEventListener('submit', (e) => {
    const fullName = document.getElementById('fullNameInput')?.value.trim() || '';
    const phone = document.getElementById('phoneInput')?.value.trim() || '';
    const gender = document.getElementById('genderInput')?.value.trim() || '';

    if (!fullName) {
      e.preventDefault();
      setError('Họ và tên không được để trống.');
      return;
    }
    if (phone && !/^0\d{9}$/.test(phone)) {
      e.preventDefault();
      setError('Số điện thoại phải gồm đúng 10 chữ số và bắt đầu bằng số 0.');
      return;
    }
    if (gender && !['Nam', 'Nữ', 'Khác'].includes(gender)) {
      e.preventDefault();
      setError('Giới tính phải là Nam, Nữ hoặc Khác.');
    }
  });

  logoutBtn?.addEventListener('click', () => {
    localStorage.removeItem('pf_token');
    localStorage.removeItem('pf_user');
  });
})();
