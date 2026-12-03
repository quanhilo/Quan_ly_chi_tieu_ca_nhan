<?php
declare(strict_types=1);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
$basePath = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$basePath = $basePath === '/' ? '' : rtrim($basePath, '/');
$relativeUri = ($basePath !== '' && str_starts_with($uri, $basePath))
    ? substr($uri, strlen($basePath))
    : $uri;
$route = '/' . trim($relativeUri, '/');
if (str_starts_with($route, '/index.php')) {
    $route = '/' . ltrim(substr($route, strlen('/index.php')), '/');
}

// ================= GIAO DIỆN TRANG CHỦ (HTML) =================
if ($method === 'GET' && !str_starts_with($route, '/api/')) {
    header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Quản lý chi tiêu cá nhân - Trang chủ</title>
  <link rel="stylesheet" href="css/home.css" />
</head>
<body class="home-body">
  <div class="page-container">
    <!-- Header điều hướng -->
    <header class="site-header">
      <a href="./" class="brand-logo">Quản lý chi tiêu<br />cá nhân</a>

      <nav class="main-nav" aria-label="Điều hướng trang chủ">
        <a href="#intro">Giới thiệu</a>
        <a href="#blog">Blog Kiến thức</a>
        <a href="#contact">Liên hệ</a>
      </nav>

      <div class="auth-buttons">
        <a href="login.php" class="btn-login">Đăng nhập</a>
        <a href="register.php" class="btn-register">Đăng ký</a>
      </div>
    </header>

    <hr class="section-line" />

    <!-- Hero Section -->
    <section class="hero-section" id="intro">
      <h1>Kiểm soát tài chính &nbsp;của bạn từ hôm nay</h1>
      <p class="hero-subtitle">Ghi chép thu chi, lập ngân sách thông minh và phân tích báo cáo chi tiết</p>

      <div class="hero-actions">
        <a href="index.html" class="btn-cta-cyan">
          <span>Trải nghiệm ngay</span>
          <span class="arrow-icon" aria-hidden="true">→</span>
        </a>
        <a href="#features" class="btn-cta-teal">Tìm hiểu thêm</a>
      </div>
    </section>

    <!-- Tính năng nổi bật -->
    <section class="features-section" id="features">
      <h2 class="features-heading">Tính năng nổi bật</h2>

      <div class="features-grid">
        <article class="feature-item">
          <div class="feature-circle" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#111827" stroke-width="2">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
              <polyline points="14 2 14 8 20 8" />
              <line x1="8" y1="13" x2="16" y2="13" />
              <line x1="8" y1="17" x2="14" y2="17" />
            </svg>
          </div>
          <h3>1. Ghi chép thu chi</h3>
          <p>Ghi chép thu chi lập<br />ngân sách đơn giản<br />và theo dõi mọi khoản chi.</p>
        </article>

        <article class="feature-item">
          <div class="feature-circle" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#111827" stroke-width="2">
              <circle cx="12" cy="12" r="9" />
              <path d="M12 3v9l6.5 3.8" />
            </svg>
          </div>
          <h3>2. Lập danh sách</h3>
          <p>Lập ngân sách chi tiêu hợp lý<br />ngăn chặn chi tiêu vượt mức</p>
        </article>

        <article class="feature-item">
          <div class="feature-circle" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#111827" stroke-width="2">
              <path d="M12 3l7 3v6c0 4.5-3 7.8-7 9-4-1.2-7-4.5-7-9V6l7-3z" />
            </svg>
          </div>
          <h3>3. Phân tích báo cáo</h3>
          <p>Phân tích báo cáo chi tiêu chi tiết<br />giúp bạn hiểu rõ tài chính của mình</p>
        </article>
      </div>
    </section>

    <!-- Bài viết & Mẹo nổi bật + Thông báo mới nhất -->
    <section class="content-split" id="blog">
      <div class="articles-col">
        <h2 class="block-heading">Bài viết &amp; Mẹo nổi bật</h2>

        <div class="articles-grid" id="articlesGrid">
          <article class="article-card" data-title="1. 5 Cách tiết kiệm hiệu quả" data-body="Ghi chép mọi khoản chi hằng ngày và tách riêng ví chi tiêu với ví tiết kiệm để kiểm soát dòng tiền.">
            <div class="thumb-placeholder" aria-hidden="true">
              <svg width="30" height="24" viewBox="0 0 28 22" fill="none" stroke="#111827" stroke-width="2">
                <rect x="2" y="2" width="24" height="18" rx="2" />
                <circle cx="9" cy="8" r="2" />
                <path d="M3 18l6-5 4 3.5 4.5-5L25 18" />
              </svg>
            </div>
            <h3>1. 5 Cách tiết kiệm<br />hiệu quả</h3>
            <span class="view-count">326 lượt xem</span>
          </article>

          <article class="article-card" data-title="2. Hiểu quy tắc 50/30/20" data-body="Phân bổ thu nhập theo tỷ lệ 50% nhu cầu thiết yếu, 30% mong muốn cá nhân và 20% tiết kiệm, trả nợ.">
            <div class="thumb-placeholder" aria-hidden="true">
              <svg width="30" height="24" viewBox="0 0 28 22" fill="none" stroke="#111827" stroke-width="2">
                <rect x="2" y="2" width="24" height="18" rx="2" />
                <circle cx="9" cy="8" r="2" />
                <path d="M3 18l6-5 4 3.5 4.5-5L25 18" />
              </svg>
            </div>
            <h3>2. Hiểu quy tắc<br />50/30/20</h3>
            <span class="view-count">284 lượt xem</span>
          </article>

          <article class="article-card" data-title="3. Mẹo mua sắm thông minh" data-body="Lập danh sách trước khi mua sắm và đặt hạn mức ngân sách cho danh mục Mua sắm để tránh bội chi.">
            <div class="thumb-placeholder" aria-hidden="true">
              <svg width="30" height="24" viewBox="0 0 28 22" fill="none" stroke="#111827" stroke-width="2">
                <rect x="2" y="2" width="24" height="18" rx="2" />
                <circle cx="9" cy="8" r="2" />
                <path d="M3 18l6-5 4 3.5 4.5-5L25 18" />
              </svg>
            </div>
            <h3>3. Mẹo mua sắm<br />thông minh</h3>
            <span class="view-count">241 lượt xem</span>
          </article>

          <article class="article-card" data-title="4. Bí quyết tích luỹ" data-body="Xây dựng quỹ dự phòng từ 3 đến 6 tháng chi phí sinh hoạt trước khi bắt đầu các mục tiêu dài hạn.">
            <div class="thumb-placeholder" aria-hidden="true">
              <svg width="30" height="24" viewBox="0 0 28 22" fill="none" stroke="#111827" stroke-width="2">
                <rect x="2" y="2" width="24" height="18" rx="2" />
                <circle cx="9" cy="8" r="2" />
                <path d="M3 18l6-5 4 3.5 4.5-5L25 18" />
              </svg>
            </div>
            <h3>4. Bí quyết<br />tích luỹ</h3>
            <span class="view-count">198 lượt xem</span>
          </article>

          <article class="article-card" data-title="5. Tránh bẫy nợ tín dụng" data-body="Thanh toán dư nợ thẻ tín dụng đúng hạn và theo dõi chi tiêu theo từng tuần bằng công cụ ngân sách.">
            <div class="thumb-placeholder" aria-hidden="true">
              <svg width="30" height="24" viewBox="0 0 28 22" fill="none" stroke="#111827" stroke-width="2">
                <rect x="2" y="2" width="24" height="18" rx="2" />
                <circle cx="9" cy="8" r="2" />
                <path d="M3 18l6-5 4 3.5 4.5-5L25 18" />
              </svg>
            </div>
            <h3>5. Tránh bẫy<br />nợ tín dụng</h3>
            <span class="view-count">175 lượt xem</span>
          </article>

          <article class="article-card" data-title="6. Tự do tài chính tuổi 30" data-body="Theo dõi tỷ lệ tiết kiệm hàng tháng, tối ưu chi phí cố định và duy trì kỷ luật tài chính đều đặn.">
            <div class="thumb-placeholder" aria-hidden="true">
              <svg width="30" height="24" viewBox="0 0 28 22" fill="none" stroke="#111827" stroke-width="2">
                <rect x="2" y="2" width="24" height="18" rx="2" />
                <circle cx="9" cy="8" r="2" />
                <path d="M3 18l6-5 4 3.5 4.5-5L25 18" />
              </svg>
            </div>
            <h3>6. Tự do tài<br />chính tuổi 30</h3>
            <span class="view-count">312 lượt xem</span>
          </article>
        </div>
      </div>

      <!-- Cột thông báo mới nhất -->
      <aside class="notice-card">
        <h2 class="notice-title">Thông báo mới nhất</h2>

        <ul class="notice-list" id="noticeList">
          <li>
            <span class="notice-arrow" aria-hidden="true">→</span>
            <span>Cập nhật tính năng xuất<br />Excel v2.0 (20/11/2026)</span>
          </li>
          <li>
            <span class="notice-arrow" aria-hidden="true">→</span>
            <span>Hệ thống bảo trì định kì<br />(10/07/2026)</span>
          </li>
          <li>
            <span class="notice-arrow" aria-hidden="true">→</span>
            <span>Bổ sung tính năng thêm<br />danh mục mới (05/06/2026)</span>
          </li>
          <li>
            <span class="notice-arrow" aria-hidden="true">→</span>
            <span>Khắc phục lỗi đồng bộ dữ<br />liệu ví (02/11/2026)</span>
          </li>
        </ul>
      </aside>
    </section>

    <hr class="section-line footer-line" />

    <!-- Footer -->
    <footer class="site-footer" id="contact">
      <div class="footer-left">
        <strong>Quản lý chi tiêu cá nhân</strong>
        <div class="footer-links-left">
          <a href="#intro">Điều khoản</a>
          <span>|</span>
          <a href="#intro">Bảo mật</a>
          <span>|</span>
          <a href="#features">Hỗ trợ</a>
          <span>|</span>
          <a href="#contact">Liên hệ</a>
        </div>
      </div>

      <div class="footer-right">
        <a href="#intro">Giới thiệu</a>
        <span>|</span>
        <a href="#features">Tính năng</a>
        <span>|</span>
        <a href="#blog">Blog</a>
        <span>|</span>
        <a href="#contact">Liên hệ</a>
      </div>
    </footer>
  </div>

  <!-- Modal xem nhanh bài viết -->
  <div class="modal-backdrop" id="articleModal" hidden>
    <div class="modal-card">
      <div class="modal-head">
        <h3 id="articleModalTitle">Bài viết</h3>
        <button type="button" class="modal-close" id="closeArticleModal" aria-label="Đóng">✕</button>
      </div>
      <p id="articleModalBody" class="modal-desc"></p>
    </div>
  </div>

  <script src="js/home.js"></script>
</body>
</html>
<?php
    exit;
}

// ================= API ROUTER (JSON) =================
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');

if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Utils/Response.php';
require_once __DIR__ . '/../src/Utils/JwtHelper.php';
require_once __DIR__ . '/../src/Common/AuthGuard.php';
require_once __DIR__ . '/../src/Common/OwnershipGuard.php';
require_once __DIR__ . '/../src/Common/StorageService.php';
require_once __DIR__ . '/../src/Common/MailService.php';
require_once __DIR__ . '/../Auth/userprofile.php';
require_once __DIR__ . '/../Auth/auth.php';
require_once __DIR__ . '/../src/wallet.php';
require_once __DIR__ . '/../src/category.php';
require_once __DIR__ . '/../src/budget.php';
require_once __DIR__ . '/../src/transaction.php';
require_once __DIR__ . '/../src/dashboard.php';
require_once __DIR__ . '/../src/export.php';
require_once __DIR__ . '/../src/nofication.php';
require_once __DIR__ . '/../Admin/admin.php';

$db = Database::getConnection();
$profileService     = new UserProfileService($db);
$authService        = new AuthService($db, $profileService);
$walletService      = new WalletService($db);
$categoryService    = new CategoryService($db);
$budgetService      = new BudgetService($db);
$transactionService = new TransactionService($db, $budgetService);
$reportService      = new DashboardReportService($db, $budgetService);
$exportService      = new ExportService($db);
$cmsService         = new CmsAndNotificationService($db);
$adminService       = new AdminService($db);

$rawBody = file_get_contents('php://input');
$input = json_decode($rawBody, true);
if (!is_array($input)) {
    $input = $_POST;
}

try {
    // ================= 1. PUBLIC CMS (SR-01) =================
    if ($method === 'GET' && $route === '/api/public/landing') {
        Response::json(200, true, 'OK', $cmsService->getLandingPageContent());
    }
    if ($method === 'GET' && preg_match('#^/api/public/articles/(\d+)$#', $route, $m)) {
        Response::json(200, true, 'OK', $cmsService->getArticleDetail((int)$m[1]));
    }

    // ================= 2. AUTH & PROFILE (SR-02 -> SR-08) =================
    if ($method === 'POST' && $route === '/api/auth/register') {
        $res = $authService->register($input);
        $adminService->writeLog($res['user_id'], 'USER_REGISTER', "User#{$res['user_id']}", 'Đăng ký tài khoản mới');
        Response::json(201, true, 'Đăng ký thành công. Vui lòng kiểm tra email để xác thực.', $res);
    }
    if ($method === 'POST' && $route === '/api/auth/resend-otp') {
        $authService->resendVerificationOtp($input['email'] ?? '');
        Response::json(200, true, 'Đã gửi lại mã xác thực.');
    }
    if ($method === 'POST' && $route === '/api/auth/verify-email') {
        $authService->verifyEmail($input['email'] ?? '', $input['otp'] ?? '');
        Response::json(200, true, 'Kích hoạt tài khoản thành công.');
    }
    if ($method === 'POST' && $route === '/api/auth/login') {
        $res = $authService->login($input['email'] ?? '', $input['password'] ?? '', (bool)($input['remember_me'] ?? false));
        $adminService->writeLog($res['user']['user_id'], 'USER_LOGIN', "User#{$res['user']['user_id']}", 'Đăng nhập hệ thống');
        Response::json(200, true, 'Đăng nhập thành công.', $res);
    }
    if ($method === 'POST' && $route === '/api/auth/google') {
        Response::json(200, true, 'Đăng nhập Google thành công.', $authService->loginWithGoogle($input['id_token'] ?? ''));
    }
    if ($method === 'POST' && $route === '/api/auth/forgot-password') {
        $authService->forgotPassword($input['email'] ?? '');
        Response::json(200, true, 'Đã gửi mã OTP khôi phục mật khẩu nếu email tồn tại.');
    }
    if ($method === 'POST' && $route === '/api/auth/reset-password') {
        $authService->resetPassword($input['email'] ?? '', $input['otp'] ?? '', $input['new_password'] ?? '');
        Response::json(200, true, 'Đặt lại mật khẩu thành công.');
    }
    if ($method === 'GET' && $route === '/api/profile') {
        $user = AuthGuard::authenticate($db);
        Response::json(200, true, 'OK', $profileService->getProfile((int)$user['user_id']));
    }
    if ($method === 'PUT' && $route === '/api/profile') {
        $user = AuthGuard::authenticate($db);
        Response::json(200, true, 'Cập nhật hồ sơ thành công.', $profileService->updateProfile((int)$user['user_id'], $input));
    }

    // ================= 3. WALLETS (SR-09) =================
    if ($route === '/api/wallets') {
        $user = AuthGuard::authenticate($db);
        AuthGuard::requireRole($user, 'User');
        if ($method === 'GET') {
            Response::json(200, true, 'OK', $walletService->getAll((int)$user['user_id']));
        }
        if ($method === 'POST') {
            Response::json(201, true, 'Tạo ví thành công.', $walletService->create((int)$user['user_id'], $input));
        }
    }
    if (preg_match('#^/api/wallets/(\d+)$#', $route, $m)) {
        $user = AuthGuard::authenticate($db);
        AuthGuard::requireRole($user, 'User');
        $wId = (int)$m[1];
        if ($method === 'PUT') {
            Response::json(200, true, 'Cập nhật ví thành công.', $walletService->update((int)$user['user_id'], $wId, $input));
        }
        if ($method === 'DELETE') {
            $mode = $_GET['mode'] ?? ($input['mode'] ?? 'DELETE');
            $msg = $walletService->deleteOrHide((int)$user['user_id'], $wId, $mode);
            Response::json(200, true, $msg);
        }
    }

    // ================= 4. CATEGORIES (SR-13) =================
    if ($route === '/api/categories') {
        $user = AuthGuard::authenticate($db);
        AuthGuard::requireRole($user, 'User');
        if ($method === 'GET') {
            Response::json(200, true, 'OK', $categoryService->getUserCategories(
                (int)$user['user_id'],
                $_GET['type'] ?? null,
                $_GET['search'] ?? ''
            ));
        }
        if ($method === 'POST') {
            Response::json(201, true, 'Thêm danh mục thành công.', $categoryService->create((int)$user['user_id'], $input));
        }
    }
    if (preg_match('#^/api/categories/(\d+)$#', $route, $m)) {
        $user = AuthGuard::authenticate($db);
        AuthGuard::requireRole($user, 'User');
        $cId = (int)$m[1];
        if ($method === 'PUT') {
            Response::json(200, true, 'Cập nhật danh mục thành công.', $categoryService->update((int)$user['user_id'], $cId, $input));
        }
        if ($method === 'DELETE') {
            $mode = $_GET['mode'] ?? ($input['mode'] ?? 'DELETE');
            $targetId = isset($_GET['target_category_id']) ? (int)$_GET['target_category_id'] : ($input['target_category_id'] ?? null);
            $msg = $categoryService->deleteOrMerge((int)$user['user_id'], $cId, $mode, $targetId ? (int)$targetId : null);
            Response::json(200, true, $msg);
        }
    }

    // ================= 5. TRANSACTIONS (SR-10, SR-12, SR-18) =================
    if ($route === '/api/transactions') {
        $user = AuthGuard::authenticate($db);
        AuthGuard::requireRole($user, 'User');
        if ($method === 'GET') {
            Response::json(200, true, 'OK', $transactionService->getHistory((int)$user['user_id'], $_GET));
        }
        if ($method === 'POST') {
            // Hỗ trợ cả JSON lẫn multipart/form-data (upload ảnh hóa đơn)
            $tx = $transactionService->create((int)$user['user_id'], $input, $_FILES['receipt'] ?? null);
            Response::json(201, true, 'Lưu giao dịch thành công.', $tx);
        }
    }
    if (preg_match('#^/api/transactions/(\d+)$#', $route, $m)) {
        $user = AuthGuard::authenticate($db);
        AuthGuard::requireRole($user, 'User');
        $txId = (int)$m[1];
        if ($method === 'GET') {
            Response::json(200, true, 'OK', $transactionService->getDetail((int)$user['user_id'], $txId));
        }
        // Dùng POST kèm _method=PUT nếu client gửi multipart/form-data cập nhật ảnh
        if ($method === 'PUT' || ($method === 'POST' && ($input['_method'] ?? '') === 'PUT')) {
            $tx = $transactionService->update((int)$user['user_id'], $txId, $input, $_FILES['receipt'] ?? null);
            Response::json(200, true, 'Cập nhật giao dịch thành công.', $tx);
        }
        if ($method === 'DELETE') {
            $transactionService->delete((int)$user['user_id'], $txId);
            Response::json(200, true, 'Đã xóa giao dịch và hoàn tác số dư ví.');
        }
    }

    // ================= 6. BUDGETS & NOTIFICATIONS (SR-14) =================
    if ($route === '/api/budgets') {
        $user = AuthGuard::authenticate($db);
        AuthGuard::requireRole($user, 'User');
        if ($method === 'GET') {
            Response::json(200, true, 'OK', $budgetService->getCurrentBudgets((int)$user['user_id']));
        }
        if ($method === 'POST') {
            Response::json(201, true, 'Thiết lập ngân sách thành công.', $budgetService->create((int)$user['user_id'], $input));
        }
    }
    if (preg_match('#^/api/budgets/(\d+)$#', $route, $m)) {
        $user = AuthGuard::authenticate($db);
        AuthGuard::requireRole($user, 'User');
        $bId = (int)$m[1];
        if ($method === 'PUT') {
            Response::json(200, true, 'Cập nhật ngân sách thành công.', $budgetService->update((int)$user['user_id'], $bId, $input));
        }
        if ($method === 'DELETE') {
            $budgetService->delete((int)$user['user_id'], $bId);
            Response::json(200, true, 'Đã xóa ngân sách.');
        }
    }
    if ($method === 'GET' && $route === '/api/notifications') {
        $user = AuthGuard::authenticate($db);
        Response::json(200, true, 'OK', $cmsService->getUserNotifications((int)$user['user_id']));
    }
    if ($method === 'PUT' && preg_match('#^/api/notifications/(\d+)/read$#', $route, $m)) {
        $user = AuthGuard::authenticate($db);
        $cmsService->markNotificationRead((int)$user['user_id'], (int)$m[1]);
        Response::json(200, true, 'Đã đánh dấu đã đọc.');
    }

    // ================= 7. DASHBOARD, REPORTS & EXPORT (SR-10, SR-11, SR-15) =================
    if ($method === 'GET' && $route === '/api/dashboard') {
        $user = AuthGuard::authenticate($db);
        AuthGuard::requireRole($user, 'User');
        $month = $_GET['month'] ?? date('Y-m');
        Response::json(200, true, 'OK', $reportService->getDashboard((int)$user['user_id'], $month));
    }
    if ($method === 'GET' && $route === '/api/reports/cashflow') {
        $user = AuthGuard::authenticate($db);
        AuthGuard::requireRole($user, 'User');
        $from = $_GET['date_from'] ?? date('Y-m-01');
        $to   = $_GET['date_to'] ?? date('Y-m-t');
        Response::json(200, true, 'OK', $reportService->getCashflowReport((int)$user['user_id'], $from, $to));
    }
    if ($method === 'GET' && $route === '/api/reports/breakdown') {
        $user = AuthGuard::authenticate($db);
        AuthGuard::requireRole($user, 'User');
        $from = $_GET['date_from'] ?? date('Y-m-01');
        $to   = $_GET['date_to'] ?? date('Y-m-t');
        $type = $_GET['type'] ?? 'Chi';
        Response::json(200, true, 'OK', $reportService->getExpenseBreakdown((int)$user['user_id'], $from, $to, $type));
    }
    if ($method === 'GET' && $route === '/api/reports/export') {
        $user = AuthGuard::authenticate($db);
        AuthGuard::requireRole($user, 'User');
        $from = $_GET['date_from'] ?? date('Y-m-01');
        $to   = $_GET['date_to'] ?? date('Y-m-t');
        $exportService->downloadTransactionsCsv((int)$user['user_id'], $from, $to);
    }

    // ================= 8. ADMIN PANEL (SR-19) =================
    if (str_starts_with($route, '/api/admin/')) {
        $admin = AuthGuard::authenticate($db);
        AuthGuard::requireRole($admin, 'Admin');
        $adminId = (int)$admin['user_id'];

        if ($method === 'GET' && $route === '/api/admin/dashboard') {
            Response::json(200, true, 'OK', $adminService->getAdminDashboard());
        }
        if ($method === 'GET' && $route === '/api/admin/users') {
            Response::json(200, true, 'OK', $adminService->getUsersList($_GET['search'] ?? '', $_GET['status'] ?? null));
        }
        if ($method === 'PUT' && preg_match('#^/api/admin/users/(\d+)/lock$#', $route, $m)) {
            $adminService->toggleUserLock($adminId, (int)$m[1], (bool)($input['lock'] ?? true));
            Response::json(200, true, 'Cập nhật trạng thái tài khoản thành công.');
        }
        if ($route === '/api/admin/master-categories') {
            if ($method === 'GET') {
                Response::json(200, true, 'OK', $adminService->getMasterCategories());
            }
            if ($method === 'POST') {
                $adminService->createMasterCategory($adminId, $input);
                Response::json(201, true, 'Đã thêm danh mục mặc định mới.');
            }
        }
        if ($method === 'PUT' && preg_match('#^/api/admin/master-categories/(\d+)$#', $route, $m)) {
            $adminService->updateMasterCategory($adminId, (int)$m[1], $input);
            Response::json(200, true, 'Đã cập nhật danh mục mặc định.');
        }
    }

    Response::json(404, false, 'Endpoint không tồn tại: ' . $route);

} catch (InvalidArgumentException | RuntimeException $e) {
    Response::json(400, false, $e->getMessage());
} catch (Throwable $e) {
    Response::json(500, false, 'Lỗi máy chủ: ' . $e->getMessage());
}