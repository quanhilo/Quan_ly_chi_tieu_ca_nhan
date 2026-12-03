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

$emailInput = '';
$feedback = '';
$isSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailInput = trim((string)($_POST['email'] ?? ''));

    try {
        if ($emailInput === '' || !filter_var($emailInput, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Vui lòng nhập địa chỉ email hợp lệ.');
        }

        $db = Database::getConnection();
        $profileService = new UserProfileService($db);
        $authService    = new AuthService($db, $profileService);

        $authService->forgotPassword($emailInput);
        $_SESSION['reset_email'] = $emailInput;

        header('Location: reset-password.php?email=' . urlencode($emailInput));
        exit;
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
  <title>Quên mật khẩu - Quản lý chi tiêu cá nhân</title>
  <link rel="stylesheet" href="css/forgot-password.css" />
</head>
<body class="forgot-body">
  <div class="auth-page">
    <!-- Thanh điều hướng phía trên -->
    <header class="top-nav-pill">
      <a href="index.php" class="btn-back-home">Quay lại trang chủ</a>
    </header>

    <!-- Thẻ quên mật khẩu ở giữa -->
    <main class="forgot-card-wrap">
      <section class="forgot-card" aria-labelledby="forgotHeading">
        <h1 id="forgotHeading">Quên mật khẩu?</h1>

        <p class="forgot-desc">
          Nhập email của bạn đã đăng kí tài khoản. Chúng<br />
          tôi sẽ gửi liên kết hoặc mã OTP để khôi phục<br />
          mật khẩu
        </p>

        <form id="forgotForm" method="POST" action="forgot-password.php" novalidate>
          <div class="form-field">
            <label for="forgotEmail">Email</label>
            <input
              type="email"
              id="forgotEmail"
              name="email"
              autocomplete="email"
              value="<?= htmlspecialchars($emailInput, ENT_QUOTES, 'UTF-8') ?>"
              required
            />
          </div>

          <p class="form-feedback<?= $isSuccess ? ' success' : '' ?>" id="forgotFeedback" role="alert" aria-live="polite">
            <?= htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8') ?>
          </p>

          <button type="submit" class="btn-send-otp">Gửi mã OTP/ Liên kết</button>
        </form>

        <a href="login.php" class="back-login-link">Quay lại Đăng nhập</a>
      </section>
    </main>
  </div>

  <script src="js/forgot-password.js"></script>
</body>
</html>
