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

$email = trim((string)($_GET['email'] ?? $_POST['email'] ?? $_SESSION['pending_verify_email'] ?? ''));
$statusMessage = '';
$isError = false;
$secondsLeft = 60;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Không xác định được email cần gửi lại mã xác thực.');
        }

        $db = Database::getConnection();
        $profileService = new UserProfileService($db);
        $authService    = new AuthService($db, $profileService);

        $authService->resendVerificationOtp($email);
        $_SESSION['pending_verify_email'] = $email;
        $statusMessage = 'Đã gửi lại mã OTP xác thực (kiểm tra logs/mail.log trên XAMPP).';
        $isError = false;
        $secondsLeft = 60;
    } catch (Throwable $e) {
        $statusMessage = $e->getMessage();
        $isError = true;
        $secondsLeft = 0;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Xác thực - Quản lý chi tiêu cá nhân</title>
  <link rel="stylesheet" href="css/verify.css" />
</head>
<body class="verify-body">
  <div class="auth-page">
    <!-- Thanh điều hướng phía trên -->
    <header class="top-nav-pill">
      <a href="index.php" class="btn-back-home">Quay lại trang chủ</a>

      <p class="switch-auth-text">
        Đã xác thực tài khoản? <a href="login.php" class="switch-auth-link">Đăng nhập ngay</a>
      </p>
    </header>

    <!-- Thẻ xác thực ở giữa -->
    <main class="verify-card-wrap">
      <section class="verify-card" aria-labelledby="verifyHeading">
        <div class="badge-icon" aria-hidden="true">
          <svg width="34" height="34" viewBox="0 0 36 36" fill="none" stroke="#111827" stroke-width="2">
            <path
              d="M18 3.5l3.2 2.4 4-.5 1.3 3.8 3.6 1.8-.9 3.9 2.2 3.3-2.9 2.8.1 4-3.8 1.3-1.8 3.6-3.9-.9-3.3 2.2-2.8-2.9-4 .1-1.3-3.8-3.6-1.8.9-3.9-2.2-3.3 2.9-2.8-.1-4 3.8-1.3 1.8-3.6 3.9.9L18 3.5z"
            />
            <polyline points="13.5 18.5 16.5 21.5 23 15" stroke-width="2.2" />
          </svg>
        </div>

        <h1 id="verifyHeading">Xác thực tài khoản của bạn</h1>

        <p class="verify-desc">
          Chúng tôi đã gửi 1 email xác nhận đến địa chỉ email<br />
          bạn vừa đăng kí. Vui lòng kiểm tra hộp thư đến và<br />
          nhấp vào liên kết xác minh để kích hoạt tài khoản
        </p>

        <p class="verify-cooldown" id="cooldownText">
          Nếu vẫn chưa nhận được gmail, bạn có thể yêu cầu<br />
          gửi lại mã sau <span id="secondsLeft"><?= $secondsLeft ?></span>s
        </p>

        <p class="verify-status<?= $isError ? ' error' : '' ?>" id="verifyStatus" role="status" aria-live="polite">
          <?= htmlspecialchars($statusMessage, ENT_QUOTES, 'UTF-8') ?>
        </p>

        <form method="POST" action="verify.php<?= $email !== '' ? '?email=' . urlencode($email) : '' ?>" style="width:100%;">
          <input type="hidden" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" />
          <button type="submit" class="btn-resend-green" id="resendBtn" <?= $secondsLeft > 0 ? 'disabled' : '' ?>>
            Gửi lại email xác thực
          </button>
        </form>

        <a href="login.php" class="back-login-link">Quay lại trang Đăng nhập</a>
      </section>
    </main>
  </div>

  <script src="js/verify.js"></script>
</body>
</html>
