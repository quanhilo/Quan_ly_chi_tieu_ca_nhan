(function () {
  const loginForm = document.getElementById('loginForm');
  const forgotForm = document.getElementById('forgotForm');
  const resetForm = document.getElementById('resetForm');
  const rememberBtn = document.getElementById('rememberBtn');
  const rememberInput = document.getElementById('rememberMeInput');
  const feedbackEl = document.getElementById('loginFeedback');
  const forgotFeedbackEl = document.getElementById('forgotFeedback');
  const resetFeedbackEl = document.getElementById('resetFeedback');
  const googleBtn = document.getElementById('googleLoginBtn');

  function setFeedback(el, message, isSuccess = false) {
    if (!el) return;
    el.textContent = message;
    el.classList.toggle('success', isSuccess);
  }

  rememberBtn?.addEventListener('click', () => {
    const pressed = rememberBtn.getAttribute('aria-pressed') === 'true';
    const next = !pressed;
    rememberBtn.setAttribute('aria-pressed', next ? 'true' : 'false');
    if (rememberInput) {
      rememberInput.value = next ? '1' : '0';
    }
  });

  loginForm?.addEventListener('submit', (e) => {
    const email = document.getElementById('loginEmail')?.value.trim() || '';
    const password = document.getElementById('loginPassword')?.value || '';

    if (!email) {
      e.preventDefault();
      setFeedback(feedbackEl, 'Vui lòng nhập email.');
      return;
    }
    if (!password) {
      e.preventDefault();
      setFeedback(feedbackEl, 'Vui lòng nhập mật khẩu.');
    }
  });

  forgotForm?.addEventListener('submit', (e) => {
    const email = document.getElementById('forgotEmail')?.value.trim() || '';
    if (!email) {
      e.preventDefault();
      setFeedback(forgotFeedbackEl, 'Vui lòng nhập email đã đăng ký.');
    }
  });

  resetForm?.addEventListener('submit', (e) => {
    const otp = document.getElementById('resetOtp')?.value.trim() || '';
    const newPass = document.getElementById('resetNewPassword')?.value || '';
    if (!otp) {
      e.preventDefault();
      setFeedback(resetFeedbackEl, 'Vui lòng nhập mã OTP.');
      return;
    }
    if (newPass.length < 6) {
      e.preventDefault();
      setFeedback(resetFeedbackEl, 'Mật khẩu mới phải có ít nhất 6 ký tự.');
    }
  });

  googleBtn?.addEventListener('click', () => {
    setFeedback(feedbackEl, 'Đăng nhập Google cần cấu hình GOOGLE_CLIENT_ID và Google Identity Services.');
  });
})();
