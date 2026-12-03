(function () {
  const form = document.getElementById('forgotForm');
  const emailInput = document.getElementById('forgotEmail');
  const feedbackEl = document.getElementById('forgotFeedback');

  form?.addEventListener('submit', (e) => {
    const email = emailInput?.value.trim() || '';
    if (!email) {
      e.preventDefault();
      feedbackEl.textContent = 'Vui lòng nhập địa chỉ email.';
      feedbackEl.classList.remove('success');
    }
  });
})();
