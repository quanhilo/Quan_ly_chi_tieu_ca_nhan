<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Utils/JwtHelper.php';
require_once __DIR__ . '/../src/Common/MailService.php';
require_once __DIR__ . '/../Auth/userprofile.php';
require_once __DIR__ . '/../Auth/auth.php';
require_once __DIR__ . '/../Admin/admin.php';

$view = $_GET['view'] ?? 'login'; // 'login' | 'forgot' | 'reset'
$emailInput = '';
$resetEmail = '';
$rememberMe = false;
$feedback = '';
$isSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';

    try {
        $db = Database::getConnection();
        $profileService = new UserProfileService($db);
        $authService    = new AuthService($db, $profileService);
        $adminService   = new AdminService($db);

        if ($action === 'login') {
            $view = 'login';
            $emailInput = trim((string)($_POST['email'] ?? ''));
            $password   = (string)($_POST['password'] ?? '');
            $rememberMe = ($_POST['remember_me'] ?? '0') === '1';

            if ($emailInput === '' || $password === '') {
                throw new InvalidArgumentException('Vui lòng nhập đầy đủ email và mật khẩu.');
            }

            $res = $authService->login($emailInput, $password, $rememberMe);
            $adminService->writeLog($res['user']['user_id'], 'USER_LOGIN', "User#{$res['user']['user_id']}", 'Đăng nhập hệ thống');

            $_SESSION['access_token'] = $res['access_token'];
            $_SESSION['user'] = $res['user'];

            $targetPage = 'index.php';
            if (($res['user']['role'] ?? '') === 'Admin' && file_exists(__DIR__ . '/admin.php')) {
                $targetPage = 'admin.php';
            } elseif (file_exists(__DIR__ . '/dashboard.php')) {
                $targetPage = 'dashboard.php';
            }

            // Lưu token/user cho các trang có dùng JS API rồi chuyển hướng
            $tokenJson = json_encode($res['access_token'], JSON_THROW_ON_ERROR);
            $userJson  = json_encode($res['user'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $targetJson = json_encode($targetPage, JSON_THROW_ON_ERROR);
            echo "<script>
                localStorage.setItem('pf_token', {$tokenJson});
                localStorage.setItem('pf_user', {$userJson});
                window.location.href = {$targetJson};
            </script>";
            exit;
        } elseif ($action === 'forgot') {
            $view = 'reset';
            $resetEmail = trim((string)($_POST['email'] ?? ''));
            if ($resetEmail === '' || !filter_var($resetEmail, FILTER_VALIDATE_EMAIL)) {
                $view = 'forgot';
                throw new InvalidArgumentException('Vui lòng nhập địa chỉ email hợp lệ.');
            }

            $authService->forgotPassword($resetEmail);
            $feedback = 'Nếu email tồn tại, mã OTP đã được gửi (xem logs/mail.log trên XAMPP).';
            $isSuccess = true;
        } elseif ($action === 'reset') {
            $view = 'reset';
            $resetEmail = trim((string)($_POST['email'] ?? ''));
            $otp        = trim((string)($_POST['otp'] ?? ''));
            $newPass    = (string)($_POST['new_password'] ?? '');

            $authService->resetPassword($resetEmail, $otp, $newPass);
            $view = 'login';
            $emailInput = $resetEmail;
            $feedback = 'Đặt lại mật khẩu thành công! Vui lòng đăng nhập.';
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
  <title>Đăng nhập - Quản lý chi tiêu cá nhân</title>
  <link rel="stylesheet" href="css/login.css" />
</head>
<body class="login-body">
  <div class="auth-page">
    <!-- Thanh điều hướng phía trên -->
    <header class="top-nav-pill">
      <a href="index.php" class="btn-back-home">Quay lại trang chủ</a>

      <p class="switch-auth-text">
        Chưa có tài khoản? <a href="register.php" class="switch-auth-link">Đăng ký ngay</a>
      </p>
    </header>

    <!-- Thẻ form đăng nhập -->
    <main class="login-card-wrap">
      <section class="login-card" aria-labelledby="loginHeading">
        <?php if ($view === 'forgot'): ?>
          <h1 id="loginHeading">Quên mật khẩu</h1>
          <p class="card-subtitle">Nhập email đã đăng ký để nhận mã OTP</p>

          <form id="forgotForm" method="POST" action="login.php?view=forgot" novalidate>
            <input type="hidden" name="action" value="forgot" />

            <div class="form-field">
              <label for="forgotEmail">Email</label>
              <input
                type="email"
                id="forgotEmail"
                name="email"
                autocomplete="email"
                value="<?= htmlspecialchars($resetEmail, ENT_QUOTES, 'UTF-8') ?>"
                required
              />
            </div>

            <p class="form-feedback<?= $isSuccess ? ' success' : '' ?>" id="forgotFeedback" role="alert" aria-live="polite">
              <?= htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8') ?>
            </p>

            <button type="submit" class="btn-submit-cyan">Gửi mã OTP</button>
          </form>

          <a href="login.php" class="btn-back-login">← Quay lại đăng nhập</a>

        <?php elseif ($view === 'reset'): ?>
          <h1 id="loginHeading">Đặt lại mật khẩu</h1>
          <p class="card-subtitle">Nhập mã OTP và mật khẩu mới</p>

          <form id="resetForm" method="POST" action="login.php?view=reset" novalidate>
            <input type="hidden" name="action" value="reset" />

            <div class="form-field">
              <label for="resetEmail">Email</label>
              <input
                type="email"
                id="resetEmail"
                name="email"
                value="<?= htmlspecialchars($resetEmail, ENT_QUOTES, 'UTF-8') ?>"
                readonly
              />
            </div>

            <div class="form-field">
              <label for="resetOtp">Mã OTP (6 số)</label>
              <input type="text" id="resetOtp" name="otp" inputmode="numeric" maxlength="6" required />
            </div>

            <div class="form-field">
              <label for="resetNewPassword">Mật khẩu mới</label>
              <input type="password" id="resetNewPassword" name="new_password" autocomplete="new-password" required />
            </div>

            <p class="form-feedback<?= $isSuccess ? ' success' : '' ?>" id="resetFeedback" role="alert" aria-live="polite">
              <?= htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8') ?>
            </p>

            <button type="submit" class="btn-submit-cyan">Xác nhận</button>
          </form>

          <a href="login.php" class="btn-back-login">← Quay lại đăng nhập</a>

        <?php else: ?>
          <h1 id="loginHeading">Đăng nhập</h1>
          <p class="card-subtitle">Chào mừng bạn quay trở lại! Vui lòng đăng nhập</p>

          <form id="loginForm" method="POST" action="login.php" novalidate>
            <input type="hidden" name="action" value="login" />
            <input type="hidden" name="remember_me" id="rememberMeInput" value="<?= $rememberMe ? '1' : '0' ?>" />

            <div class="form-field">
              <label for="loginEmail">Email</label>
              <input
                type="email"
                id="loginEmail"
                name="email"
                autocomplete="email"
                value="<?= htmlspecialchars($emailInput, ENT_QUOTES, 'UTF-8') ?>"
                required
              />
            </div>

            <div class="form-field">
              <label for="loginPassword">Mật khẩu</label>
              <input type="password" id="loginPassword" name="password" autocomplete="current-password" required />
            </div>

            <div class="form-options-row">
              <button
                type="button"
                class="remember-btn"
                id="rememberBtn"
                aria-pressed="<?= $rememberMe ? 'true' : 'false' ?>"
              >
                <span class="remember-circle" id="rememberCircle" aria-hidden="true"></span>
                <span>Ghi nhớ đăng nhập</span>
              </button>

              <a href="login.php?view=forgot" class="forgot-link" id="forgotPasswordLink">Quên mật khẩu?</a>
            </div>

            <p class="form-feedback<?= $isSuccess ? ' success' : '' ?>" id="loginFeedback" role="alert" aria-live="polite">
              <?= htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8') ?>
            </p>

            <button type="submit" class="btn-submit-cyan">Đăng nhập</button>
          </form>

          <div class="social-divider">Hoặc đăng kí bằng</div>

          <button type="button" class="btn-google-icon" id="googleLoginBtn" aria-label="Đăng nhập bằng Google">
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
        <?php endif; ?>
      </section>
    </main>
  </div>

  <script src="js/login.js"></script>
</body>
</html>
