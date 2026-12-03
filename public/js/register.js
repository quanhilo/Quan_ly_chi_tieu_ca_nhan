(function () {
  const registerForm = document.getElementById('registerForm');
  const verifyForm = document.getElementById('verifyForm');
  const feedbackEl = document.getElementById('registerFeedback');
  const verifyFeedbackEl = document.getElementById('verifyFeedback');
  const googleBtn = document.getElementById('googleRegisterBtn');

  function setFeedback(el, message, isSuccess = false) {
    if (!el) return;
    el.textContent = message;
    el.classList.toggle('success', isSuccess);
  }

  // Kiểm tra dữ liệu phía trình duyệt trước khi submit thẳng lên PHP
  registerForm?.addEventListener('submit', (e) => {
    const email = document.getElementById('regEmail')?.value.trim() || '';
    const password = document.getElementById('regPassword')?.value || '';
    const confirmPassword = document.getElementById('regConfirmPassword')?.value || '';

    if (!email) {
      e.preventDefault();
      setFeedback(feedbackEl, 'Vui lòng nhập email.');
      return;
    }
    if (password.length < 6) {
      e.preventDefault();
      setFeedback(feedbackEl, 'Mật khẩu phải có ít nhất 6 ký tự.');
      return;
    }
    if (password !== confirmPassword) {
      e.preventDefault();
      setFeedback(feedbackEl, 'Mật khẩu nhập lại không khớp.');
    }
  });

  verifyForm?.addEventListener('submit', (e) => {
    const submitter = e.submitter;
    if (submitter && submitter.value === 'resend') {
      return;
    }
    const otp = document.getElementById('verifyOtp')?.value.trim() || '';
    if (!otp) {
      e.preventDefault();
      setFeedback(verifyFeedbackEl, 'Vui lòng nhập mã OTP.');
    }
  });

  googleBtn?.addEventListener('click', () => {
    setFeedback(feedbackEl, 'Đăng ký Google cần cấu hình GOOGLE_CLIENT_ID và Google Identity Services.');
  });
})();
