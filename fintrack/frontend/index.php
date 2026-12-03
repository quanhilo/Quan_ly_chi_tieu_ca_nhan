<?php require_once __DIR__ . '/includes/config.php'; ?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Quản lý chi tiêu cá nhân</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="assets/css/style.css">
  <script>
    window.FINTRACK_API_BASE = <?= json_encode(API_BASE_URL) ?>;
  </script>
  <style>
    .landing-nav {
      background: #fff; border-bottom: 1px solid var(--border);
      position: sticky; top: 0; z-index: 50;
    }
    .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
    .nav-inner { display: flex; align-items: center; justify-content: space-between; height: 68px; gap: 16px; }
    .nav-links { display: flex; align-items: center; gap: 24px; font-weight: 500; font-size: 14px; }
    .nav-links a { color: var(--text-muted); }
    .nav-links a:hover { color: var(--primary); text-decoration: none; }
    .hero {
      background: linear-gradient(135deg, #312e81 0%, #4f46e5 55%, #0ea5e9 100%);
      color: #fff; padding: 72px 0;
    }
    .hero h1 { font-size: clamp(28px, 4vw, 44px); font-weight: 800; line-height: 1.2; margin-bottom: 16px; }
    .hero p { font-size: 17px; opacity: 0.92; max-width: 640px; margin-bottom: 28px; }
    .section { padding: 56px 0; }
    .section-title { font-size: 26px; font-weight: 800; margin-bottom: 8px; }
    .section-sub { color: var(--text-muted); margin-bottom: 32px; }
    @media (max-width: 768px) { .nav-links { display: none; } }
  </style>
</head>
<body>
  <header class="landing-nav">
    <div class="container nav-inner">
      <a href="index.php" style="display:flex; align-items:center; gap:10px; font-size:20px; font-weight:800; color:var(--text); text-decoration:none;">
        <i class="fa-solid fa-wallet" style="color:var(--primary);"></i> Quản lý chi tiêu
      </a>
      <nav class="nav-links">
        <a href="#features">Tính năng</a>
        <a href="#articles">Kiến thức tài chính</a>
        <a href="#announcements">Thông báo</a>
        <a href="#contact">Liên hệ</a>
      </nav>
      <div id="nav-auth-actions" style="display:flex; align-items:center; gap:10px;">
        <a href="login.php" class="btn btn-outline btn-sm">Đăng nhập</a>
        <a href="register.php" class="btn btn-primary btn-sm">Đăng ký</a>
      </div>
    </div>
  </header>

  <section class="hero">
    <div class="container">
      <span class="badge" style="background:rgba(255,255,255,0.18); color:#fff; margin-bottom:14px;">
        <i class="fa-solid fa-sparkles"></i> Giải pháp quản lý tài chính cá nhân toàn diện
      </span>
      <h1>Kiểm soát dòng tiền mỗi ngày,<br>chạm tới tự do tài chính</h1>
      <p>Ghi chép thu chi tức thời theo từng ví, thiết lập hạn mức ngân sách thông minh với cảnh báo 3 cấp độ và trực quan hóa báo cáo Cash Flow chỉ trong vài giây.</p>
      <div id="hero-cta-actions" style="display:flex; gap:12px; flex-wrap:wrap;">
        <a href="register.php" class="btn btn-success" style="padding:12px 24px; font-size:15px;">
          <i class="fa-solid fa-rocket"></i> Bắt đầu miễn phí
        </a>
        <a href="login.php" class="btn btn-outline" style="background:rgba(255,255,255,0.12); color:#fff; border-color:rgba(255,255,255,0.35); padding:12px 24px; font-size:15px;">
          <i class="fa-solid fa-right-to-bracket"></i> Đăng nhập ngay
        </a>
      </div>
    </div>
  </section>

  <!-- Core Features (SR-1.1) -->
  <section id="features" class="section">
    <div class="container">
      <h2 class="section-title">Nghiệp vụ cốt lõi</h2>
      <p class="section-sub">Thiết kế tối ưu cho học sinh, sinh viên và người đi làm muốn làm chủ chi tiêu cá nhân.</p>
      <div class="grid grid-3">
        <div class="card">
          <div class="stat-icon" style="background:var(--primary-light); color:var(--primary); margin-bottom:14px;">
            <i class="fa-solid fa-money-bill-transfer"></i>
          </div>
          <h3 style="margin-bottom:8px;">Ghi chép Thu - Chi & Đa Ví</h3>
          <p style="color:var(--text-muted); font-size:14px;">Quản lý đồng thời Tiền mặt, Thẻ ngân hàng, Ví điện tử. Tự động cộng/trừ số dư và hỗ trợ chuyển khoản nội bộ.</p>
        </div>
        <div class="card">
          <div class="stat-icon" style="background:var(--warning-light); color:var(--warning); margin-bottom:14px;">
            <i class="fa-solid fa-bullseye"></i>
          </div>
          <h3 style="margin-bottom:8px;">Lập Ngân sách & Cảnh báo</h3>
          <p style="color:var(--text-muted); font-size:14px;">Thanh tiến trình trực quan theo ngưỡng Xanh (&lt;70%), Vàng (70–90%), Đỏ (&ge;90%) và cảnh báo tức thời khi sắp vượt hạn mức.</p>
        </div>
        <div class="card">
          <div class="stat-icon" style="background:var(--success-light); color:var(--success); margin-bottom:14px;">
            <i class="fa-solid fa-chart-pie"></i>
          </div>
          <h3 style="margin-bottom:8px;">Báo cáo & Xuất Excel/CSV</h3>
          <p style="color:var(--text-muted); font-size:14px;">Biểu đồ Cash Flow Thu - Chi, biểu đồ cơ cấu danh mục và xuất dữ liệu chi tiết ra định dạng .xlsx hoặc .csv.</p>
        </div>
      </div>
    </div>
  </section>

  <!-- Dynamic Featured Articles (SR-1.1: max 6) -->
  <section id="articles" class="section" style="background:#fff; border-top:1px solid var(--border); border-bottom:1px solid var(--border);">
    <div class="container">
      <h2 class="section-title">Kiến thức & Mẹo tài chính nổi bật</h2>
      <p class="section-sub">Tổng hợp các bài viết hữu ích được quan tâm nhiều nhất.</p>
      <div id="articles-grid" class="grid grid-3">
        <div style="color:var(--text-muted);">Đang tải bài viết...</div>
      </div>
    </div>
  </section>

  <!-- Announcements & Contact -->
  <section id="announcements" class="section">
    <div class="container">
      <div class="grid grid-2">
        <div class="card">
          <div class="card-header">
            <h3 class="card-title"><i class="fa-solid fa-bullhorn" style="color:var(--primary);"></i> Thông báo cập nhật mới nhất</h3>
          </div>
          <div id="announcements-list" style="display:flex; flex-direction:column; gap:12px;">
            <div style="color:var(--text-muted);">Đang tải thông báo...</div>
          </div>
        </div>
        <div class="card" id="contact">
          <div class="card-header">
            <h3 class="card-title"><i class="fa-solid fa-headset" style="color:var(--success);"></i> Liên hệ & Hỗ trợ</h3>
          </div>
          <p style="color:var(--text-muted); font-size:14px; margin-bottom:14px;">
            Nếu bạn cần hỗ trợ kỹ thuật, khôi phục tài khoản bị khóa hoặc đóng góp ý kiến phát triển hệ thống, vui lòng liên hệ:
          </p>
          <ul style="list-style:none; display:flex; flex-direction:column; gap:10px; font-size:14px;">
            <li><i class="fa-solid fa-envelope" style="color:var(--primary); width:20px;"></i> Email: support@quanlychitieu.vn</li>
            <li><i class="fa-solid fa-phone" style="color:var(--primary); width:20px;"></i> Hotline: 1900 6868</li>
            <li><i class="fa-solid fa-shield-halved" style="color:var(--primary); width:20px;"></i> Dữ liệu tài chính cá nhân được cô lập &amp; bảo mật tuyệt đối.</li>
          </ul>
        </div>
      </div>
    </div>
  </section>

  <footer style="background:#0f172a; color:#94a3b8; padding:24px 0; text-align:center; font-size:13px;">
    <div class="container">&copy; 2026 Quản lý chi tiêu - Hệ thống Quản lý Chi tiêu Cá nhân.</div>
  </footer>

  <!-- Article Reader Modal -->
  <div class="modal-backdrop" id="article-modal">
    <div class="modal">
      <div class="modal-header">
        <span class="badge badge-primary" id="modal-art-tag"></span>
        <button class="modal-close" onclick="closeModal('article-modal')">&times;</button>
      </div>
      <h2 id="modal-art-title" style="font-size:20px; margin-bottom:12px;"></h2>
      <p id="modal-art-content" style="color:var(--text); font-size:15px; line-height:1.7;"></p>
    </div>
  </div>

  <script src="assets/js/app.js"></script>
  <script>
    // SR-1.2: Session check & Role-based quick access
    document.addEventListener('DOMContentLoaded', async () => {
      const token = getToken();
      const user = getUser();
      if (token && user) {
        const isAdmin = user.role === 'admin';
        const dashUrl = isAdmin ? 'admin.php' : 'dashboard.php';
        const dashLabel = isAdmin ? 'Dashboard Quản trị' : 'Dashboard Cá nhân';
        document.getElementById('nav-auth-actions').innerHTML = `
          <a href="${dashUrl}" class="btn btn-primary btn-sm"><i class="fa-solid fa-gauge"></i> ${dashLabel}</a>
          ${!isAdmin ? '<a href="transactions.php?add=1" class="btn btn-success btn-sm"><i class="fa-solid fa-plus"></i> Ghi chép</a>' : ''}
        `;
        document.getElementById('hero-cta-actions').innerHTML = `
          <a href="${dashUrl}" class="btn btn-success" style="padding:12px 24px; font-size:15px;">
            <i class="fa-solid fa-gauge-high"></i> Truy cập ${dashLabel}
          </a>
          ${!isAdmin ? '<a href="transactions.php" class="btn btn-outline" style="background:rgba(255,255,255,0.12); color:#fff; border-color:rgba(255,255,255,0.35); padding:12px 24px; font-size:15px;"><i class="fa-solid fa-plus"></i> Ghi chép giao dịch</a>' : ''}
        `;
      }

      // SR-1.1: Fetch dynamic articles & announcements
      try {
        const data = await apiFetch('/public/home');
        const artGrid = document.getElementById('articles-grid');
        if (data.articles.length === 0) {
          artGrid.innerHTML = '<div style="color:var(--text-muted);">Chưa có bài viết nào.</div>';
        } else {
          artGrid.innerHTML = data.articles.map(a => `
            <div class="card" style="display:flex; flex-direction:column; justify-content:space-between;">
              <div>
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                  <span class="badge badge-primary">${escapeHtml(a.category_tag)}</span>
                  <span style="font-size:12px; color:var(--text-muted);"><i class="fa-regular fa-eye"></i> ${a.views}</span>
                </div>
                <h3 style="font-size:16px; margin-bottom:8px;">${escapeHtml(a.title)}</h3>
                <p style="font-size:13px; color:var(--text-muted); margin-bottom:14px;">${escapeHtml(a.summary)}</p>
              </div>
              <button class="btn btn-outline btn-sm" onclick="readArticle(${a.id})">Đọc tiếp <i class="fa-solid fa-arrow-right"></i></button>
            </div>
          `).join('');
        }

        const annList = document.getElementById('announcements-list');
        annList.innerHTML = data.announcements.map(n => `
          <div style="padding:12px; background:#f8fafc; border-radius:8px; border-left:3px solid var(--primary);">
            <div style="font-weight:700; font-size:14px;">${escapeHtml(n.title)}</div>
            <div style="font-size:13px; color:var(--text-muted); margin-top:4px;">${escapeHtml(n.content)}</div>
          </div>
        `).join('');
      } catch (e) {
        document.getElementById('articles-grid').innerHTML = '<div class="alert alert-warning">Không thể kết nối máy chủ API (Node.js). Hãy đảm bảo backend đang chạy trên cổng 3000.</div>';
      }
    });

    async function readArticle(id) {
      try {
        const data = await apiFetch(`/public/articles/${id}`);
        document.getElementById('modal-art-tag').textContent = data.article.category_tag;
        document.getElementById('modal-art-title').textContent = data.article.title;
        document.getElementById('modal-art-content').textContent = data.article.content;
        openModal('article-modal');
      } catch (e) {
        showToast(e.message, 'danger');
      }
    }
  </script>
</body>
</html>
