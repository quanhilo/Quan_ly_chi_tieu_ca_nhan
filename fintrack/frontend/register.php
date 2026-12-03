<?php require_once __DIR__ . '/includes/config.php'; ?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Đăng ký tài khoản - Quản lý chi tiêu</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="assets/css/style.css">
  <script>window.FINTRACK_API_BASE = <?= json_encode(API_BASE_URL) ?>;</script>
</head>
<body style="display:flex; align-items:center; justify-content:center; padding:24px; background:linear-gradient(135deg,#eef2ff 0%,#f8fafc 100%);">
  <div class="card" style="width:100%; max-width:480px; padding:32px;">
    <div style="text-align:center; margin-bottom:22px;">
      <a href="index.php" style="font-size:24px; font-weight:800; color:var(--primary); text-decoration:none;">
        <i class="fa-solid fa-wallet"></i> Quản lý chi tiêu
      </a>
      <h2 style="margin-top:10px; font-size:20px;">Đăng ký tài khoản mới</h2>
      <p style="font-size:13px; color:var(--text-muted);" id="step-subtitle">Bước 1/3: Thông tin đăng nhập</p>
    </div>

    <div id="reg-alert" style="display:none;"></div>

    <!-- Step 1: Credentials -->
    <form id="step1-form" novalidate>
      <div class="form-group">
        <label class="form-label">Email <span style="color:var(--danger);">*</span></label>
        <input type="email" id="reg-email" class="form-control" placeholder="name@example.com">
        <div class="field-error" id="err-email"></div>
      </div>
      <div class="form-group">
        <label class="form-label">Mật khẩu <span style="color:var(--danger);">*</span></label>
        <input type="password" id="reg-password" class="form-control" placeholder="Ít nhất 6 ký tự">
        <div class="field-error" id="err-password"></div>
      </div>
      <div class="form-group">
        <label class="form-label">Nhập lại mật khẩu <span style="color:var(--danger);">*</span></label>
        <input type="password" id="reg-confirm" class="form-control" placeholder="Nhập lại mật khẩu">
        <div class="field-error" id="err-confirm"></div>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Tiếp tục <i class="fa-solid fa-arrow-right"></i></button>
    </form>

    <!-- Step 2: Profile & Currency -->
    <form id="step2-form" style="display:none;" novalidate>
      <div class="form-group">
        <label class="form-label">Họ và tên đầy đủ <span style="color:var(--danger);">*</span></label>
        <input type="text" id="prof-name" class="form-control" placeholder="Nguyễn Văn A">
        <div class="field-error" id="err-name"></div>
      </div>
      <div class="form-group">
        <label class="form-label">Số điện thoại <span style="color:var(--danger);">*</span></label>
        <input type="text" id="prof-phone" class="form-control" placeholder="0912345678">
        <div class="field-error" id="err-phone"></div>
      </div>
      <div class="grid grid-2">
        <div class="form-group">
          <label class="form-label">Giới tính <span style="color:var(--danger);">*</span></label>
          <select id="prof-gender" class="form-control">
            <option value="">-- Chọn --</option>
            <option value="male">Nam</option>
            <option value="female">Nữ</option>
            <option value="other">Khác</option>
          </select>
          <div class="field-error" id="err-gender"></div>
        </div>
        <div class="form-group">
          <label class="form-label">Tiền tệ mặc định <span style="color:var(--danger);">*</span></label>
          <select id="prof-currency" class="form-control">
            <option value="VND">VND (₫)</option>
            <option value="USD">USD ($)</option>
            <option value="EUR">EUR (€)</option>
          </select>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Hoàn tất &amp; Gửi email xác thực</button>
    </form>

    <!-- Step 3: Email Verification -->
    <div id="step3-box" style="display:none; text-align:center;">
      <div style="font-size:48px; color:var(--primary); margin-bottom:12px;"><i class="fa-solid fa-envelope-open-text"></i></div>
      <h3 style="margin-bottom:8px;">Kiểm tra hộp thư của bạn</h3>
      <p id="step3-msg" style="font-size:14px; color:var(--text-muted); margin-bottom:18px;">
        Hệ thống đã gửi một liên kết xác minh đến email của bạn. Vui lòng mở email và bấm vào liên kết để kích hoạt tài khoản.
      </p>
      <button id="verify-btn" class="btn btn-success btn-block" style="display:none;" onclick="verifyAccount()">
        <i class="fa-solid fa-circle-check"></i> Xác minh nhanh (Chưa cấu hình SMTP)
      </button>
      <a href="login.php" class="btn btn-outline btn-block" style="margin-top:10px;">Đến trang Đăng nhập</a>
    </div>

    <div style="text-align:center; margin-top:20px; font-size:14px;">
      Đã có tài khoản? <a href="login.php" style="font-weight:600;">Đăng nhập</a>
    </div>
  </div>

  <script src="assets/js/app.js"></script>
  <script>
    let createdUserId = null;
    let verificationToken = null;

    function setFieldError(inputId, errId, msg) {
      const inp = document.getElementById(inputId);
      const err = document.getElementById(errId);
      if (msg) {
        inp.classList.add('is-invalid');
        err.textContent = msg;
        err.classList.add('show');
      } else {
        inp.classList.remove('is-invalid');
        err.classList.remove('show');
      }
    }

    document.getElementById('step1-form').addEventListener('submit', async (e) => {
      e.preventDefault();
      const email = document.getElementById('reg-email').value.trim();
      const password = document.getElementById('reg-password').value;
      const confirm = document.getElementById('reg-confirm').value;

      setFieldError('reg-email', 'err-email', '');
      setFieldError('reg-password', 'err-password', '');
      setFieldError('reg-confirm', 'err-confirm', '');

      let valid = true;
      if (!email) { setFieldError('reg-email', 'err-email', 'Vui lòng nhập Email.'); valid = false; }
      else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { setFieldError('reg-email', 'err-email', 'Email không đúng định dạng.'); valid = false; }
      if (!password) { setFieldError('reg-password', 'err-password', 'Vui lòng nhập Mật khẩu.'); valid = false; }
      else if (password.length < 6) { setFieldError('reg-password', 'err-password', 'Mật khẩu tối thiểu 6 ký tự.'); valid = false; }
      if (!confirm) { setFieldError('reg-confirm', 'err-confirm', 'Vui lòng nhập lại mật khẩu.'); valid = false; }
      else if (password !== confirm) { setFieldError('reg-confirm', 'err-confirm', 'Hai mật khẩu không trùng khớp.'); valid = false; }

      if (!valid) return;

      try {
        const res = await apiFetch('/auth/register', {
          method: 'POST',
          body: JSON.stringify({ email, password, confirmPassword: confirm })
        });
        createdUserId = res.userId;
        verificationToken = res.verificationToken;
        document.getElementById('step1-form').style.display = 'none';
        document.getElementById('step2-form').style.display = 'block';
        document.getElementById('step-subtitle').textContent = 'Bước 2/3: Hoàn thiện hồ sơ & tiền tệ ban đầu';
      } catch (err) {
        if (err.data && err.data.field === 'email') {
          setFieldError('reg-email', 'err-email', err.message);
        } else {
          showToast(err.message, 'danger');
        }
      }
    });

    document.getElementById('step2-form').addEventListener('submit', async (e) => {
      e.preventDefault();
      const full_name = document.getElementById('prof-name').value.trim();
      const phone = document.getElementById('prof-phone').value.trim();
      const gender = document.getElementById('prof-gender').value;
      const currency = document.getElementById('prof-currency').value;

      setFieldError('prof-name', 'err-name', !full_name ? 'Vui lòng nhập họ tên.' : '');
      setFieldError('prof-phone', 'err-phone', !phone ? 'Vui lòng nhập số điện thoại.' : '');
      setFieldError('prof-gender', 'err-gender', !gender ? 'Vui lòng chọn giới tính.' : '');
      if (!full_name || !phone || !gender) return;

      try {
        const res = await apiFetch('/auth/complete-profile', {
          method: 'POST',
          body: JSON.stringify({ userId: createdUserId, full_name, phone, gender, currency })
        });
        document.getElementById('step2-form').style.display = 'none';
        document.getElementById('step3-box').style.display = 'block';
        document.getElementById('step-subtitle').textContent = 'Bước 3/3: Xác thực tài khoản';
        document.getElementById('step3-msg').textContent = res.message;
        if (res.fallback && res.verificationToken) {
          verificationToken = res.verificationToken;
          document.getElementById('verify-btn').style.display = 'inline-flex';
        }
      } catch (err) {
        showToast(err.message, 'danger');
      }
    });

    async function verifyAccount() {
      try {
        const res = await apiFetch(`/auth/verify?token=${encodeURIComponent(verificationToken)}`);
        showToast(res.message, 'success');
        setTimeout(() => { window.location.href = 'login.php'; }, 1200);
      } catch (err) {
        showToast(err.message, 'danger');
      }
    }
  </script>
</body>
</html>
