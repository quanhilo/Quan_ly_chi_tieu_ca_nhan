<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Utils/JwtHelper.php';
require_once __DIR__ . '/../src/Common/MailService.php';
require_once __DIR__ . '/../Auth/userprofile.php';
require_once __DIR__ . '/../Auth/auth.php';
require_once __DIR__ . '/../Admin/admin.php';

$step = 'register';
$registeredEmail = '';
$emailInput = '';
$feedback = '';
$isSuccess = false;
$verified = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'register';

    try {
        $db = Database::getConnection();
        $profileService = new UserProfileService($db);
        $authService    = new AuthService($db, $profileService);
        $adminService   = new AdminService($db);

        if ($action === 'register') {
            $emailInput = trim((string)($_POST['email'] ?? ''));
            $password   = (string)($_POST['password'] ?? '');
            $confirm    = (string)($_POST['confirmPassword'] ?? '');

            if ($emailInput === '' || !filter_var($emailInput, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('Địa chỉ email không hợp lệ.');
            }
            if (strlen($password) < 6) {
                throw new InvalidArgumentException('Mật khẩu phải có ít nhất 6 ký tự.');
            }
            if ($password !== $confirm) {
                throw new InvalidArgumentException('Mật khẩu nhập lại không khớp.');
            }

            $fullName = explode('@', $emailInput)[0] ?: 'Người dùng';
            $res = $authService->register([
                'email'     => $emailInput,
                'password'  => $password,
                'full_name' => $fullName,
            ]);
            $adminService->writeLog($res['user_id'], 'USER_REGISTER', "User#{$res['user_id']}", 'Đăng ký tài khoản mới');

            $step = 'verify';
            $registeredEmail = $res['email'];
            $feedback = 'Đăng ký thành công! Nhập mã OTP (xem trong logs/mail.log trên XAMPP).';
            $isSuccess = true;
        } elseif ($action === 'verify') {
            $step = 'verify';
            $registeredEmail = trim((string)($_POST['email'] ?? ''));
            $otp = trim((string)($_POST['otp'] ?? ''));

            $authService->verifyEmail($registeredEmail, $otp);
            $feedback = 'Kích hoạt tài khoản thành công! Bạn có thể đăng nhập ngay.';
            $isSuccess = true;
            $verified = true;
        } elseif ($action === 'resend') {
            $step = 'verify';
            $registeredEmail = trim((string)($_POST['email'] ?? ''));

            $authService->resendVerificationOtp($registeredEmail);
            $feedback = 'Đã gửi lại mã OTP mới (kiểm tra logs/mail.log).';
            $isSuccess = true;
        }
    } catch (Throwable $e) {
        $feedback = $e->getMessage();
        $isSuccess = false;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Đăng kí - Quản lý chi tiêu cá nhân</title>
  <link rel="stylesheet" href="css/register.css" />
</head>
<body class="register-body">
  <div class="auth-page">
    <!-- Thanh điều hướng phía trên -->
    <header class="top-nav-pill">
      <a href="index.php" class="btn-back-home">Quay lại trang chủ</a>

      <p class="switch-auth-text">
        Đã có tài khoản? <a href="login.php" class="switch-auth-link">Đăng nhập ngay</a>
      </p>
    </header>

    <!-- Thẻ form đăng ký -->
    <main class="register-card-wrap">
      <section class="register-card" aria-labelledby="registerHeading">
        <h1 id="registerHeading">Đăng ký</h1>
        <p class="card-subtitle">Tạo tài khoản mới để quản lí tài chính của bạn</p>

        <?php if ($step === 'register'): ?>
          <form id="registerForm" method="POST" action="register.php" novalidate>
            <input type="hidden" name="action" value="register" />

            <div class="form-field">
              <label for="regEmail">Email</label>
              <input
                type="email"
                id="regEmail"
                name="email"
                autocomplete="email"
                value="<?= htmlspecialchars($emailInput, ENT_QUOTES, 'UTF-8') ?>"
                required
              />
            </div>

            <div class="form-field">
              <label for="regPassword">Mật khẩu</label>
              <input type="password" id="regPassword" name="password" autocomplete="new-password" required />
            </div>

            <div class="form-field">
              <label for="regConfirmPassword">Nhập lại mật khẩu</label>
              <input
                type="password"
                id="regConfirmPassword"
                name="confirmPassword"
                autocomplete="new-password"
                required
              />
            </div>

            <p class="form-feedback<?= $isSuccess ? ' success' : '' ?>" id="registerFeedback" role="alert" aria-live="polite">
              <?= htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8') ?>
            </p>

            <button type="submit" class="btn-submit-cyan">Đăng ký</button>
          </form>

          <div class="social-divider">Hoặc đăng kí bằng</div>

          <button type="button" class="btn-google-icon" id="googleRegisterBtn" aria-label="Đăng ký bằng Google">
            <svg width="34" height="34" viewBox="0 0 36 36" aria-hidden="true">
              <circle cx="18" cy="18" r="17" fill="#0b0c0e" />
              <text
                x="18"
                y="24.5"
                text-anchor="middle"
                fill="#ffffff"
                font-family="Arial, sans-serif"
                font-size="20"
                font-weight="700"
              >G</text>
            </svg>
          </button>
        <?php else: ?>
          <form id="verifyForm" method="POST" action="register.php" novalidate>
            <input type="hidden" name="email" value="<?= htmlspecialchars($registeredEmail, ENT_QUOTES, 'UTF-8') ?>" />

            <?php if (!$verified): ?>
              <div class="form-field">
                <label for="verifyOtp">Mã OTP xác thực email (6 số)</label>
                <input type="text" id="verifyOtp" name="otp" inputmode="numeric" maxlength="6" required />
              </div>
            <?php endif; ?>

            <p class="form-feedback<?= $isSuccess ? ' success' : '' ?>" id="verifyFeedback" role="alert" aria-live="polite">
              <?= htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8') ?>
            </p>

            <?php if ($verified): ?>
              <a href="login.php" class="btn-submit-cyan" style="text-decoration:none;display:inline-flex;align-items:center;justify-content:center;width:100%;">
                Đi tới trang đăng nhập
              </a>
            <?php else: ?>
              <button type="submit" name="action" value="verify" class="btn-submit-cyan">Xác thực</button>
              <button type="submit" name="action" value="resend" class="btn-resend-otp" formnovalidate>Gửi lại mã OTP</button>
            <?php endif; ?>
          </form>
        <?php endif; ?>
      </section>
    </main>
  </div>

  <script src="js/register.js"></script>
</body>
</html>
