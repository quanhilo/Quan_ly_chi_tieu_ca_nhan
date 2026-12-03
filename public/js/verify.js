(function () {
  const secondsLeftEl = document.getElementById('secondsLeft');
  const resendBtn = document.getElementById('resendBtn');
  const cooldownText = document.getElementById('cooldownText');

  if (!secondsLeftEl || !resendBtn) return;

  let secondsLeft = Number(secondsLeftEl.textContent || 60);
  if (Number.isNaN(secondsLeft) || secondsLeft <= 0) {
    resendBtn.disabled = false;
    return;
  }

  const timer = setInterval(() => {
    secondsLeft -= 1;
    secondsLeftEl.textContent = String(Math.max(0, secondsLeft));
    if (secondsLeft <= 0) {
      clearInterval(timer);
      resendBtn.disabled = false;
      if (cooldownText) {
        cooldownText.textContent = 'Bạn có thể yêu cầu gửi lại email xác thực ngay bây giờ.';
      }
    }
  }, 1000);
})();
