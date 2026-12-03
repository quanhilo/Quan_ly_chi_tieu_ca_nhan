<?php require_once __DIR__ . '/includes/config.php'; ?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Đăng nhập - Quản lý chi tiêu</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="assets/css/style.css">
  <script>window.FINTRACK_API_BASE = <?= json_encode(API_BASE_URL) ?>;</script>
</head>
<body style="display:flex; align-items:center; justify-content:center; padding:24px; background:linear-gradient(135deg,#eef2ff 0%,#f8fafc 100%);">
  <div class="card" style="width:100%; max-width:440px; padding:32px;">
    <div style="text-align:center; margin-bottom:24px;">
      <a href="index.php" style="font-size:24px; font-weight:800; color:var(--primary); text-decoration:none;">
        <i class="fa-solid fa-wallet"></i> Quản lý chi tiêu
      </a>
      <h2 style="margin-top:10px; font-size:20px;">Đăng nhập tài khoản</h2>
      <p style="font-size:13px; color:var(--text-muted);">Chào mừng bạn quay trở lại</p>
    </div>

    <div id="login-alert" style="display:none;"></div>

    <form id="login-form">
      <div class="form-group">
        <label class="form-label">Email</label>
        <input type="email" id="email" class="form-control" placeholder="name@example.com" required>
      </div>
      <div class="form-group">
        <label class="form-label">Mật khẩu</label>
        <input type="password" id="password" class="form-control" placeholder="••••••••" required>
      </div>
      <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:20px; font-size:13px;">
        <label style="display:flex; align-items:center; gap:6px; cursor:pointer;">
          <input type="checkbox" id="rememberMe" checked> Ghi nhớ đăng nhập
        </label>
        <a href="forgot-password.php">Quên mật khẩu?</a>
      </div>
      <button type="submit" class="btn btn-primary btn-block">
        <i class="fa-solid fa-right-to-bracket"></i> Đăng nhập
      </button>
    </form>

    <div style="margin-top:18px; padding-top:16px; border-top:1px solid var(--border); font-size:12px; color:var(--text-muted);">
      <div style="margin-bottom:8px; font-weight:600;">Tài khoản dùng thử nhanh:</div>
      <div style="display:flex; gap:8px;">
        <button type="button" class="btn btn-outline btn-sm" style="flex:1;" onclick="fillDemo('user@fintrack.vn','User@123')">User Demo</button>
        <button type="button" class="btn btn-outline btn-sm" style="flex:1;" onclick="fillDemo('admin@fintrack.vn','Admin@123')">Admin Demo</button>
      </div>
    </div>

    <div style="text-align:center; margin-top:20px; font-size:14px;">
      Chưa có tài khoản? <a href="register.php" style="font-weight:600;">Đăng ký ngay</a>
    </div>
  </div>

  <script src="assets/js/app.js"></script>
  <script>
    function fillDemo(e, p) {
      document.getElementById('email').value = e;
      document.getElementById('password').value = p;
    }

    document.getElementById('login-form').addEventListener('submit', async (e) => {
      e.preventDefault();
      const alertBox = document.getElementById('login-alert');
      alertBox.style.display = 'none';

      try {
        const data = await apiFetch('/auth/login', {
          method: 'POST',
          body: JSON.stringify({
            email: document.getElementById('email').value,
            password: document.getElementById('password').value,
            rememberMe: document.getElementById('rememberMe').checked
          })
        });
        saveSession(data.token, data.user, document.getElementById('rememberMe').checked);
        window.location.href = data.user.role === 'admin' ? 'admin.php' : 'dashboard.php';
      } catch (err) {
        alertBox.className = 'alert alert-danger';
        let extra = '';
        if (err.data && err.data.needsVerification && err.data.verificationToken) {
          extra = `<div style="margin-top:8px;"><button type="button" class="btn btn-sm btn-success" onclick="verifyNow('${err.data.verificationToken}')">Xác thực Email ngay</button></div>`;
        }
        alertBox.innerHTML = `<i class="fa-solid fa-circle-exclamation"></i><div>${escapeHtml(err.message)}${extra}</div>`;
        alertBox.style.display = 'flex';
      }
    });

    async function verifyNow(token) {
      try {
        const res = await apiFetch(`/auth/verify?token=${encodeURIComponent(token)}`);
        showToast(res.message, 'success');
        document.getElementById('login-alert').style.display = 'none';
      } catch (err) {
        showToast(err.message, 'danger');
      }
    }
  </script>
</body>
</html>
