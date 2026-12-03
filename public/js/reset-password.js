(function () {
  const form = document.getElementById('resetForm');
  const feedbackEl = document.getElementById('resetFeedback');

  function setError(msg) {
    if (!feedbackEl) return;
    feedbackEl.textContent = msg;
    feedbackEl.classList.remove('success');
  }

  form?.addEventListener('submit', (e) => {
    const otp = document.getElementById('otpInput')?.value.trim() || '';
    const newPass = document.getElementById('newPasswordInput')?.value || '';
    const confirmPass = document.getElementById('confirmNewPasswordInput')?.value || '';

    if (!otp) {
      e.preventDefault();
      setError('Vui lòng nhập mã xác thực OTP.');
      return;
    }
    if (newPass.length < 6) {
      e.preventDefault();
      setError('Mật khẩu mới phải có ít nhất 6 ký tự.');
      return;
    }
    if (newPass !== confirmPass) {
      e.preventDefault();
      setError('Mật khẩu nhập lại không khớp.');
    }
  });
})();
