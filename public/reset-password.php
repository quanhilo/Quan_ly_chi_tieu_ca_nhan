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

$email = trim((string)($_GET['email'] ?? $_POST['email'] ?? $_SESSION['reset_email'] ?? ''));
$feedback = '';
$isSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $otp = trim((string)($_POST['otp'] ?? ''));
    $newPassword = (string)($_POST['newPassword'] ?? '');
    $confirmNewPassword = (string)($_POST['confirmNewPassword'] ?? '');

    try {
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Thiếu email khôi phục. Vui lòng thực hiện lại từ trang Quên mật khẩu.');
        }
        if ($otp === '') {
            throw new InvalidArgumentException('Vui lòng nhập mã xác thực OTP.');
        }
        if (strlen($newPassword) < 6) {
            throw new InvalidArgumentException('Mật khẩu mới phải có ít nhất 6 ký tự.');
        }
        if ($newPassword !== $confirmNewPassword) {
            throw new InvalidArgumentException('Mật khẩu nhập lại không khớp.');
        }

        $db = Database::getConnection();
        $profileService = new UserProfileService($db);
        $authService    = new AuthService($db, $profileService);

        $authService->resetPassword($email, $otp, $newPassword);
        unset($_SESSION['reset_email']);

        $feedback = 'Đặt lại mật khẩu thành công! Bạn có thể quay lại đăng nhập.';
        $isSuccess = true;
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
  <title>Đặt lại mật khẩu - Quản lý chi tiêu cá nhân</title>
  <link rel="stylesheet" href="css/reset-password.css" />
</head>
<body class="reset-body">
  <div class="auth-page">
    <!-- Thanh điều hướng phía trên -->
    <header class="top-nav-pill">
      <a href="index.php" class="btn-back-home">Quay lại trang chủ</a>
    </header>

    <!-- Thẻ đặt lại mật khẩu ở giữa -->
    <main class="reset-card-wrap">
      <section class="reset-card" aria-labelledby="resetHeading">
        <h1 id="resetHeading">Đặt lại mật khẩu</h1>

        <p class="reset-desc">
          Nhập mã OTP đã được gửi đến email của bạn<br />
          và thiết lập mật khẩu mới
        </p>

        <form id="resetForm" method="POST" action="reset-password.php" novalidate>
          <input type="hidden" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" />

          <div class="form-field">
            <label for="otpInput">Mã xác thực OTP</label>
            <input type="text" id="otpInput" name="otp" inputmode="numeric" maxlength="8" required />
          </div>

          <div class="form-field">
            <label for="newPasswordInput">Mật khẩu mới</label>
            <input
              type="password"
              id="newPasswordInput"
              name="newPassword"
              autocomplete="new-password"
              required
            />
          </div>

          <div class="form-field">
            <label for="confirmNewPasswordInput">Nhập lại mật khẩu mới</label>
            <input
              type="password"
              id="confirmNewPasswordInput"
              name="confirmNewPassword"
              autocomplete="new-password"
              required
            />
          </div>

          <p class="form-feedback<?= $isSuccess ? ' success' : '' ?>" id="resetFeedback" role="alert" aria-live="polite">
            <?= htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8') ?>
          </p>

          <button type="submit" class="btn-confirm-reset">Xác nhận đặt lại mật khẩu</button>
        </form>

        <a href="login.php" class="back-login-link">Quay lại Đăng nhập</a>
      </section>
    </main>
  </div>

  <script src="js/reset-password.js"></script>
</body>
</html>
