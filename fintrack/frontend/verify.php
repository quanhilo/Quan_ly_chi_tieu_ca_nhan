<?php require_once __DIR__ . '/includes/config.php'; ?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Xác thực Email - Quản lý chi tiêu</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="assets/css/style.css">
  <script>window.FINTRACK_API_BASE = <?= json_encode(API_BASE_URL) ?>;</script>
</head>
<body style="display:flex; align-items:center; justify-content:center; padding:24px; background:linear-gradient(135deg,#eef2ff 0%,#f8fafc 100%);">
  <div class="card" style="width:100%; max-width:440px; padding:32px; text-align:center;">
    <div id="verify-status-icon" style="font-size:48px; color:var(--primary); margin-bottom:14px;">
      <i class="fa-solid fa-spinner fa-spin"></i>
    </div>
    <h2 id="verify-title" style="margin-bottom:8px;">Đang xác thực tài khoản...</h2>
    <p id="verify-msg" style="color:var(--text-muted); font-size:14px; margin-bottom:22px;">Vui lòng chờ trong giây lát.</p>
    <a href="login.php" id="verify-login-btn" class="btn btn-primary btn-block" style="display:none;">
      <i class="fa-solid fa-right-to-bracket"></i> Đến trang Đăng nhập
    </a>
  </div>

  <script src="assets/js/app.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', async () => {
      const params = new URLSearchParams(window.location.search);
      const token = params.get('token');
      const iconEl = document.getElementById('verify-status-icon');
      const titleEl = document.getElementById('verify-title');
      const msgEl = document.getElementById('verify-msg');
      const btnEl = document.getElementById('verify-login-btn');

      if (!token) {
        iconEl.innerHTML = '<i class="fa-solid fa-circle-xmark" style="color:var(--danger);"></i>';
        titleEl.textContent = 'Liên kết không hợp lệ';
        msgEl.textContent = 'Thiếu mã xác thực trong đường dẫn.';
        btnEl.style.display = 'inline-flex';
        return;
      }

      try {
        const res = await apiFetch(`/auth/verify?token=${encodeURIComponent(token)}`);
        iconEl.innerHTML = '<i class="fa-solid fa-circle-check" style="color:var(--success);"></i>';
        titleEl.textContent = 'Kích hoạt thành công!';
        msgEl.textContent = res.message;
        btnEl.style.display = 'inline-flex';
      } catch (err) {
        iconEl.innerHTML = '<i class="fa-solid fa-circle-xmark" style="color:var(--danger);"></i>';
        titleEl.textContent = 'Xác thực thất bại';
        msgEl.textContent = err.message;
        btnEl.style.display = 'inline-flex';
      }
    });
  </script>
</body>
</html>
