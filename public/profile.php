<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../Auth/userprofile.php';

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit;
}

$sessionUser = $_SESSION['user'] ?? null;
$userId = is_array($sessionUser) ? (int)($sessionUser['user_id'] ?? 0) : 0;

if ($userId <= 0 && PHP_SAPI !== 'cli') {
    header('Location: login.php');
    exit;
}

$fullName = '';
$phone = '';
$gender = '';
$feedback = '';
$isSuccess = false;

if ($userId > 0) {
    try {
        $db = Database::getConnection();
        $profileService = new UserProfileService($db);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $fullName = trim((string)($_POST['fullname'] ?? ''));
            $phone    = trim((string)($_POST['phone'] ?? ''));
            $gender   = trim((string)($_POST['gender'] ?? ''));

            $updated = $profileService->updateProfile($userId, [
                'full_name' => $fullName,
                'phone'     => $phone,
                'gender'    => $gender,
                'currency'  => $sessionUser['currency'] ?? 'VND',
            ]);

            $_SESSION['user'] = array_merge($sessionUser, $updated);
            $feedback = 'Cập nhật hồ sơ thành công!';
            $isSuccess = true;
        } else {
            $profile = $profileService->getProfile($userId);
            $fullName = (string)($profile['full_name'] ?? '');
            $phone    = (string)($profile['phone'] ?? '');
            $gender   = (string)($profile['gender'] ?? '');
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
  <title>Hồ sơ cá nhân - Quản lý chi tiêu cá nhân</title>
  <link rel="stylesheet" href="css/profile.css" />
</head>
<body class="profile-body">
  <div class="auth-page">
    <!-- Thanh điều hướng phía trên -->
    <header class="top-nav-pill">
      <a href="profile.php?logout=1" class="btn-top-gray" id="logoutTopBtn">Đăng xuất</a>
      <a href="index.php" class="btn-top-gray">Quay lại trang chủ</a>
    </header>

    <!-- Thẻ hoàn thiện hồ sơ ở giữa -->
    <main class="profile-card-wrap">
      <section class="profile-card" aria-labelledby="profileHeading">
        <h1 id="profileHeading">Hoàn thiện hồ sơ</h1>
        <p class="card-subtitle">
          Vui lòng cung cấp thêm thông tin để thiết lập tài<br />
          khoản của bạn
        </p>

        <form id="profileForm" method="POST" action="profile.php" novalidate>
          <div class="form-field">
            <label for="fullNameInput">Họ và tên</label>
            <input
              type="text"
              id="fullNameInput"
              name="fullname"
              autocomplete="name"
              value="<?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>"
              required
            />
          </div>

          <div class="form-field">
            <label for="phoneInput">Số điện thoại</label>
            <input
              type="tel"
              id="phoneInput"
              name="phone"
              autocomplete="tel"
              value="<?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?>"
              required
            />
          </div>

          <div class="form-field">
            <label for="genderInput">Giới tính</label>
            <input
              type="text"
              id="genderInput"
              name="gender"
              list="genderOptions"
              autocomplete="sex"
              value="<?= htmlspecialchars($gender, ENT_QUOTES, 'UTF-8') ?>"
              required
            />
            <datalist id="genderOptions">
              <option value="Nam"></option>
              <option value="Nữ"></option>
              <option value="Khác"></option>
            </datalist>
          </div>

          <p class="form-feedback<?= $isSuccess ? ' success' : '' ?>" id="profileFeedback" role="alert" aria-live="polite">
            <?= htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8') ?>
          </p>

          <button type="submit" class="btn-complete-cyan">Hoàn tất &amp; Bắt đầu</button>
        </form>
      </section>
    </main>
  </div>

  <script src="js/profile.js"></script>
</body>
</html>
