<?php require_once __DIR__ . '/includes/config.php'; ?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Quên mật khẩu - Quản lý chi tiêu</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="assets/css/style.css">
  <script>window.FINTRACK_API_BASE = <?= json_encode(API_BASE_URL) ?>;</script>
</head>
<body style="display:flex; align-items:center; justify-content:center; padding:24px; background:linear-gradient(135deg,#eef2ff 0%,#f8fafc 100%);">
  <div class="card" style="width:100%; max-width:440px; padding:32px;">
    <div style="text-align:center; margin-bottom:22px;">
      <a href="index.php" style="font-size:24px; font-weight:800; color:var(--primary); text-decoration:none;">
        <i class="fa-solid fa-wallet"></i> Quản lý chi tiêu
      </a>
      <h2 style="margin-top:10px; font-size:20px;">Khôi phục mật khẩu</h2>
    </div>

    <div id="fp-alert" style="display:none;"></div>

    <form id="fp-step1">
      <div class="form-group">
        <label class="form-label">Email đã đăng ký</label>
        <input type="email" id="fp-email" class="form-control" placeholder="name@example.com" required>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Gửi mã OTP khôi phục</button>
    </form>

    <form id="fp-step2" style="display:none;">
      <div class="form-group">
        <label class="form-label">Mã OTP (6 chữ số)</label>
        <input type="text" id="fp-otp" class="form-control" placeholder="Nhập mã OTP" required>
      </div>
      <div class="form-group">
        <label class="form-label">Mật khẩu mới</label>
        <input type="password" id="fp-newpass" class="form-control" placeholder="Ít nhất 6 ký tự" required>
      </div>
      <div class="form-group">
        <label class="form-label">Xác nhận mật khẩu mới</label>
        <input type="password" id="fp-confirmpass" class="form-control" placeholder="Nhập lại mật khẩu mới" required>
      </div>
      <button type="submit" class="btn btn-success btn-block">Đặt lại mật khẩu</button>
    </form>

    <div style="text-align:center; margin-top:20px; font-size:14px;">
      <a href="login.php">Quay lại Đăng nhập</a>
    </div>
  </div>

  <script src="assets/js/app.js"></script>
  <script>
    let targetEmail = '';
    const alertBox = document.getElementById('fp-alert');

    document.getElementById('fp-step1').addEventListener('submit', async (e) => {
      e.preventDefault();
      targetEmail = document.getElementById('fp-email').value.trim();
      try {
        const res = await apiFetch('/auth/forgot-password', {
          method: 'POST',
          body: JSON.stringify({ email: targetEmail })
        });
        alertBox.className = 'alert alert-info';
        const demoInfo = res.demoOtp ? `<br><strong>Mã OTP (demo): ${escapeHtml(res.demoOtp)}</strong>` : '';
        alertBox.innerHTML = `<i class="fa-solid fa-envelope"></i><div>${escapeHtml(res.message)}${demoInfo}</div>`;
        alertBox.style.display = 'flex';
        document.getElementById('fp-step1').style.display = 'none';
        document.getElementById('fp-step2').style.display = 'block';
      } catch (err) {
        alertBox.className = 'alert alert-danger';
        alertBox.textContent = err.message;
        alertBox.style.display = 'flex';
      }
    });

    document.getElementById('fp-step2').addEventListener('submit', async (e) => {
      e.preventDefault();
      try {
        const res = await apiFetch('/auth/reset-password', {
          method: 'POST',
          body: JSON.stringify({
            email: targetEmail,
            otp: document.getElementById('fp-otp').value.trim(),
            newPassword: document.getElementById('fp-newpass').value,
            confirmPassword: document.getElementById('fp-confirmpass').value
          })
        });
        showToast(res.message, 'success');
        clearSession();
        setTimeout(() => { window.location.href = 'login.php'; }, 1500);
      } catch (err) {
        alertBox.className = 'alert alert-danger';
        alertBox.textContent = err.message;
        alertBox.style.display = 'flex';
      }
    });
  </script>
</body>
</html>
