-- 1. Tạo cơ sở dữ liệu
CREATE DATABASE IF NOT EXISTS personal_finance
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE personal_finance;

-- 2. Bảng Người dùng (Users)
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NULL,
    gender ENUM('Nam', 'Nữ', 'Khác') NULL,
    currency VARCHAR(10) NOT NULL DEFAULT 'VND',
    role ENUM('User', 'Admin') NOT NULL DEFAULT 'User',
    status ENUM('Pending_Verification', 'Active', 'Locked') NOT NULL DEFAULT 'Pending_Verification',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. Bảng Ví / Nguồn tiền (Wallets)
CREATE TABLE wallets (
    wallet_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    icon VARCHAR(100) NULL,
    initial_balance DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    current_balance DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    is_hidden TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_wallets_user FOREIGN KEY (user_id)
        REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Bảng Danh mục Thu - Chi (Categories)
CREATE TABLE categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL COMMENT 'NULL = Danh mục mặc định hệ thống do Admin tạo',
    name VARCHAR(100) NOT NULL,
    type ENUM('Thu', 'Chi') NOT NULL,
    icon VARCHAR(100) NULL,
    color VARCHAR(20) NULL,
    is_hidden TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_categories_user FOREIGN KEY (user_id)
        REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT uq_user_category UNIQUE (user_id, name, type)
) ENGINE=InnoDB;

-- 5. Bảng Giao dịch (Transactions)
CREATE TABLE transactions (
    transaction_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('Thu', 'Chi', 'Chuyển khoản') NOT NULL,
    amount DECIMAL(15, 2) NOT NULL,
    transaction_date DATETIME NOT NULL,
    category_id INT NULL,
    source_wallet_id INT NULL,
    target_wallet_id INT NULL,
    note TEXT NULL,
    image_url VARCHAR(500) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_transactions_user FOREIGN KEY (user_id)
        REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_transactions_category FOREIGN KEY (category_id)
        REFERENCES categories(category_id) ON DELETE RESTRICT,
    CONSTRAINT fk_transactions_source_wallet FOREIGN KEY (source_wallet_id)
        REFERENCES wallets(wallet_id) ON DELETE RESTRICT,
    CONSTRAINT fk_transactions_target_wallet FOREIGN KEY (target_wallet_id)
        REFERENCES wallets(wallet_id) ON DELETE RESTRICT,
    CONSTRAINT chk_transaction_amount CHECK (amount > 0),
    CONSTRAINT chk_transaction_logic CHECK (
        (type = 'Thu' AND target_wallet_id IS NOT NULL AND source_wallet_id IS NULL AND category_id IS NOT NULL)
        OR
        (type = 'Chi' AND source_wallet_id IS NOT NULL AND target_wallet_id IS NULL AND category_id IS NOT NULL)
        OR
        (type = 'Chuyển khoản' AND source_wallet_id IS NOT NULL AND target_wallet_id IS NOT NULL AND source_wallet_id <> target_wallet_id AND category_id IS NULL)
    )
) ENGINE=InnoDB;

-- 6. Bảng Ngân sách (Budgets)
CREATE TABLE budgets (
    budget_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    category_id INT NULL COMMENT 'NULL = Áp dụng cho Tất cả khoản chi',
    amount_limit DECIMAL(15, 2) NOT NULL,
    period ENUM('Hàng tuần', 'Hàng tháng') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_budgets_user FOREIGN KEY (user_id)
        REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_budgets_category FOREIGN KEY (category_id)
        REFERENCES categories(category_id) ON DELETE CASCADE,
    CONSTRAINT chk_budget_limit CHECK (amount_limit > 0)
) ENGINE=InnoDB;

-- 7. Bảng Nhật ký hệ thống (Audit_Logs)
CREATE TABLE audit_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(100) NOT NULL,
    target_entity VARCHAR(100) NULL,
    details TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_logs_user FOREIGN KEY (user_id)
        REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 8. Chỉ mục (Index) tăng tốc độ truy vấn báo cáo và lọc dữ liệu
CREATE INDEX idx_transactions_user_date ON transactions(user_id, transaction_date);
CREATE INDEX idx_audit_logs_created_at ON audit_logs(created_at);

-- 9. Dữ liệu mẫu: Danh mục mặc định của hệ thống (user_id = NULL)
INSERT INTO categories (user_id, name, type, icon, color) VALUES
(NULL, 'Ăn uống', 'Chi', 'utensils', '#FF6B6B'),
(NULL, 'Di chuyển', 'Chi', 'car', '#4ECDC4'),
(NULL, 'Mua sắm', 'Chi', 'shopping-bag', '#FFD166'),
(NULL, 'Hóa đơn & Tiện ích', 'Chi', 'receipt', '#118AB2'),
(NULL, 'Lương', 'Thu', 'wallet', '#06D6A0'),
(NULL, 'Thưởng & Phụ cấp', 'Thu', 'gift', '#8338EC');
USE personal_finance;

-- 1. Nâng cấp bảng users: hỗ trợ Google OAuth & hủy toàn bộ phiên cũ qua token_version
ALTER TABLE users
    MODIFY COLUMN password_hash VARCHAR(255) NULL COMMENT 'NULL nếu đăng ký qua Google OAuth',
    ADD COLUMN google_id VARCHAR(255) NULL UNIQUE AFTER email,
    ADD COLUMN token_version INT NOT NULL DEFAULT 1 COMMENT 'Tăng +1 khi đổi mật khẩu để vô hiệu hóa mọi token cũ' AFTER status;

-- 2. Bảng lưu mã OTP / Token xác thực email & quên mật khẩu (hỗ trợ giới hạn gửi lại 60s)
CREATE TABLE user_tokens (
    token_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('VERIFY_EMAIL', 'RESET_PASSWORD') NOT NULL,
    token_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_tokens_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. Bảng Thông báo người dùng (Cảnh báo ngân sách 80% / 100%)
CREATE TABLE notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('BUDGET_WARNING', 'BUDGET_EXCEEDED', 'SYSTEM') NOT NULL DEFAULT 'SYSTEM',
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Bảng Bài viết / Mẹo tài chính (CMS Trang chủ)
CREATE TABLE articles (
    article_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL UNIQUE,
    summary TEXT NULL,
    content LONGTEXT NOT NULL,
    thumbnail_url VARCHAR(500) NULL,
    views INT NOT NULL DEFAULT 0,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 5. Bảng Thông báo cập nhật hệ thống công khai (CMS Trang chủ)
CREATE TABLE system_announcements (
    announcement_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
USE personal_finance;

-- ============================================================================
-- 1. Dữ liệu bảng Người dùng (users)
-- Bao gồm đầy đủ các vai trò (Admin, User), trạng thái (Active, Pending, Locked)
-- và hình thức đăng nhập (Mật khẩu truyền thống & Google OAuth)
-- ============================================================================
INSERT INTO users (user_id, email, google_id, password_hash, full_name, phone, gender, currency, role, status, token_version, created_at) VALUES
(1, 'admin@personalfinance.vn', NULL, '$2b$12$KIX9v8Q1z7L0mN2pQ4rS6uVwXyZ1234567890abcdefghijklmnop', 'Quản Trị Viên Hệ Thống', '0901000001', 'Nam', 'VND', 'Admin', 'Active', 1, '2026-10-01 08:00:00'),
(2, 'minh.nguyen@gmail.com', NULL, '$2b$12$ABCdef1234567890GhIjKlMnOpQrStUvWxYz9876543210zyxwvut', 'Nguyễn Hoàng Minh', '0912345678', 'Nam', 'VND', 'User', 'Active', 2, '2026-10-15 09:30:00'),
(3, 'lan.tran.oauth@gmail.com', 'google_oauth2_108492019482716', NULL, 'Trần Ngọc Lan', '0987654321', 'Nữ', 'VND', 'User', 'Active', 1, '2026-11-01 14:15:00'),
(4, 'hung.pham.new@gmail.com', NULL, '$2b$12$QWErty9876543210AsDfGhJkLzXcVbNm1234567890poiuytrewq', 'Phạm Quốc Hùng', '0933445566', 'Nam', 'VND', 'User', 'Pending_Verification', 1, '2026-12-01 09:45:00'),
(5, 'spam.account@gmail.com', NULL, '$2b$12$ZXCvbn1122334455QwErTyUiOpAsDfGhJkLzXcVbNm6677889900', 'Tài Khoản Vi Phạm', NULL, 'Khác', 'VND', 'User', 'Locked', 3, '2026-10-20 11:00:00');

-- ============================================================================
-- 2. Dữ liệu bảng Ví / Nguồn tiền (wallets)
-- Số dư hiện tại (current_balance) khớp chính xác với số dư ban đầu + các giao dịch bên dưới
-- ============================================================================
INSERT INTO wallets (wallet_id, user_id, name, icon, initial_balance, current_balance, is_hidden, created_at) VALUES
-- Ví của Admin (user_id = 1)
(1, 1, 'Ví Admin Test', 'wallet', 5000000.00, 5000000.00, 0, '2026-10-01 08:05:00'),

-- Ví của Nguyễn Hoàng Minh (user_id = 2)
(2, 2, 'Tiền mặt', 'banknote', 2000000.00, 3680000.00, 0, '2026-10-15 09:35:00'),
(3, 2, 'Vietcombank', 'landmark', 15000000.00, 25150000.00, 0, '2026-10-15 09:36:00'),
(4, 2, 'Ví MoMo', 'smartphone', 1500000.00, 2400000.00, 0, '2026-10-15 09:37:00'),
(5, 2, 'Quỹ tiết kiệm mua xe', 'piggy-bank', 50000000.00, 60000000.00, 1, '2026-10-20 10:00:00'),

-- Ví của Trần Ngọc Lan (user_id = 3)
(6, 3, 'Techcombank', 'landmark', 10000000.00, 20600000.00, 0, '2026-11-01 14:20:00'),
(7, 3, 'Tiền mặt', 'banknote', 1000000.00, 700000.00, 0, '2026-11-01 14:21:00');

-- ============================================================================
-- 3. Dữ liệu bổ sung bảng Danh mục Thu - Chi (categories)
-- (ID 1 -> 6 đã là danh mục mặc định hệ thống với user_id = NULL)
-- ============================================================================
INSERT INTO categories (category_id, user_id, name, type, icon, color, is_hidden, created_at) VALUES
(7, 2, 'Cà phê & Trà sữa', 'Chi', 'coffee', '#A47148', 0, '2026-10-16 08:00:00'),
(8, 2, 'Freelance Lập trình', 'Thu', 'laptop', '#00B4D8', 0, '2026-10-16 08:05:00'),
(9, 2, 'Danh mục cũ đã ẩn', 'Chi', 'archive', '#8D99AE', 1, '2026-10-18 12:00:00'),
(10, 3, 'Mỹ phẩm & Làm đẹp', 'Chi', 'sparkles', '#FF70A6', 0, '2026-11-02 09:00:00');

-- ============================================================================
-- 4. Dữ liệu bảng Giao dịch (transactions)
-- Tuân thủ nghiêm ngặt ràng buộc chk_transaction_logic:
-- - 'Thu': target_wallet_id NOT NULL, source_wallet_id NULL, category_id NOT NULL
-- - 'Chi': source_wallet_id NOT NULL, target_wallet_id NULL, category_id NOT NULL
-- - 'Chuyển khoản': cả 2 ví NOT NULL & khác nhau, category_id NULL
-- ============================================================================
INSERT INTO transactions (transaction_id, user_id, type, amount, transaction_date, category_id, source_wallet_id, target_wallet_id, note, image_url, created_at) VALUES
-- Giao dịch của Nguyễn Hoàng Minh (user_id = 2)
(1, 2, 'Thu', 25000000.00, '2026-11-05 09:00:00', 5, NULL, 3, 'Nhận lương tháng 11/2026', NULL, '2026-11-05 09:01:00'),
(2, 2, 'Thu', 3000000.00, '2026-11-10 15:30:00', 6, NULL, 3, 'Thưởng hoàn thành dự án Q4', NULL, '2026-11-10 15:32:00'),
(3, 2, 'Chuyển khoản', 3000000.00, '2026-11-11 10:15:00', NULL, 3, 2, 'Rút tiền mặt từ ATM Vietcombank', NULL, '2026-11-11 10:16:00'),
(4, 2, 'Chuyển khoản', 2000000.00, '2026-11-12 08:45:00', NULL, 3, 4, 'Nạp tiền vào ví MoMo để thanh toán QR', NULL, '2026-11-12 08:45:30'),
(5, 2, 'Chuyển khoản', 10000000.00, '2026-11-12 09:00:00', NULL, 3, 5, 'Trích 40% lương vào quỹ tiết kiệm mua xe', NULL, '2026-11-12 09:01:00'),
(6, 2, 'Chi', 1200000.00, '2026-11-15 19:30:00', 1, 2, NULL, 'Ăn tối liên hoan cùng gia đình', 'https://cdn.personalfinance.vn/receipts/tx_006.jpg', '2026-11-15 19:45:00'),
(7, 2, 'Chi', 450000.00, '2026-11-18 08:15:00', 2, 4, NULL, 'Đổ xăng và đặt Grab đi họp', NULL, '2026-11-18 08:20:00'),
(8, 2, 'Chi', 2500000.00, '2026-11-20 20:10:00', 3, 3, NULL, 'Mua áo khoác mùa đông', 'https://cdn.personalfinance.vn/receipts/tx_008.jpg', '2026-11-20 20:15:00'),
(9, 2, 'Chi', 1850000.00, '2026-11-25 14:00:00', 4, 3, NULL, 'Thanh toán tiền điện, nước và Internet tháng 11', NULL, '2026-11-25 14:05:00'),
(10, 2, 'Chi', 650000.00, '2026-11-28 16:20:00', 7, 4, NULL, 'Cà phê làm việc cuối tuần tại Highlands', NULL, '2026-11-28 16:25:00'),
(11, 2, 'Thu', 1500000.00, '2026-12-01 08:30:00', 8, NULL, 3, 'Khách thanh toán thiết kế Landing Page', NULL, '2026-12-01 08:35:00'),
(12, 2, 'Chi', 120000.00, '2026-12-01 09:15:00', 1, 2, NULL, 'Bún bò Huế ăn sáng', NULL, '2026-12-01 09:20:00'),

-- Giao dịch của Trần Ngọc Lan (user_id = 3)
(13, 3, 'Thu', 18000000.00, '2026-11-05 10:00:00', 5, NULL, 6, 'Lương công ty tháng 11', NULL, '2026-11-05 10:05:00'),
(14, 3, 'Chi', 4200000.00, '2026-11-22 18:30:00', 1, 6, NULL, 'Đi siêu thị mua thực phẩm & ăn nhà hàng (đạt 84% ngân sách)', 'https://cdn.personalfinance.vn/receipts/tx_014.jpg', '2026-11-22 18:40:00'),
(15, 3, 'Chi', 3200000.00, '2026-11-27 21:00:00', 3, 6, NULL, 'Săn sale Black Friday (vượt ngân sách Mua sắm)', NULL, '2026-11-27 21:05:00'),
(16, 3, 'Chi', 300000.00, '2026-12-01 08:00:00', 2, 7, NULL, 'Gửi xe tháng và đổ xăng', NULL, '2026-12-01 08:05:00');

-- ============================================================================
-- 5. Dữ liệu bảng Ngân sách (budgets)
-- ============================================================================
INSERT INTO budgets (budget_id, user_id, category_id, amount_limit, period, created_at) VALUES
(1, 2, NULL, 12000000.00, 'Hàng tháng', '2026-11-01 07:00:00'), -- Tổng chi tiêu tháng của Minh
(2, 2, 1, 3000000.00, 'Hàng tháng', '2026-11-01 07:05:00'),    -- Ngân sách Ăn uống của Minh
(3, 2, 7, 250000.00, 'Hàng tuần', '2026-11-01 07:10:00'),      -- Ngân sách Cà phê tuần của Minh
(4, 3, 1, 5000000.00, 'Hàng tháng', '2026-11-01 14:30:00'),    -- Ngân sách Ăn uống của Lan (đã chi 4.2M = 84%)
(5, 3, 3, 3000000.00, 'Hàng tháng', '2026-11-01 14:35:00');    -- Ngân sách Mua sắm của Lan (đã chi 3.2M > 100%)

-- ============================================================================
-- 6. Dữ liệu bảng Nhật ký hệ thống (audit_logs)
-- ============================================================================
INSERT INTO audit_logs (log_id, user_id, action, target_entity, details, created_at) VALUES
(1, 1, 'CREATE_SYSTEM_CATEGORY', 'categories', 'Admin khởi tạo bộ 6 danh mục thu chi mặc định', '2026-10-01 08:10:00'),
(2, 2, 'CHANGE_PASSWORD', 'users', 'Người dùng đổi mật khẩu, tăng token_version lên 2', '2026-10-28 22:15:00'),
(3, 1, 'LOCK_USER_ACCOUNT', 'users', 'Khóa tài khoản user_id=5 (spam.account@gmail.com) do vi phạm điều khoản', '2026-11-10 11:20:00'),
(4, 3, 'LOGIN_GOOGLE_OAUTH', 'users', 'Đăng nhập thành công qua Google OAuth2', '2026-12-01 07:55:00'),
(5, 2, 'EXPORT_REPORT_CSV', 'transactions', 'Xuất báo cáo giao dịch tháng 11/2026', '2026-12-01 09:25:00');

-- ============================================================================
-- 7. Dữ liệu bảng Mã OTP / Token xác thực (user_tokens)
-- ============================================================================
INSERT INTO user_tokens (token_id, user_id, type, token_hash, expires_at, created_at) VALUES
(1, 4, 'VERIFY_EMAIL', 'sha256_9f86d081884c7d659a2feaa0c55ad015a3bf4f1b2b0b822cd15d6c15b0f00a08', '2026-12-01 10:00:00', '2026-12-01 09:45:00'),
(2, 2, 'RESET_PASSWORD', 'sha256_5e884898da28047151d0e56f8dc6292773603d0d6aabbdd62a11ef721d1542d8', '2026-10-28 22:25:00', '2026-10-28 22:10:00');

-- ============================================================================
-- 8. Dữ liệu bảng Thông báo người dùng (notifications)
-- ============================================================================
INSERT INTO notifications (notification_id, user_id, title, message, type, is_read, created_at) VALUES
(1, 2, 'Chào mừng đến với Personal Finance!', 'Hãy tạo ví đầu tiên và thiết lập ngân sách để bắt đầu quản lý tài chính hiệu quả.', 'SYSTEM', 1, '2026-10-15 09:30:05'),
(2, 3, 'Cảnh báo sắp chạm ngưỡng ngân sách', 'Danh mục "Ăn uống" của bạn đã sử dụng 84% ngân sách tháng (4.200.000 / 5.000.000 VND).', 'BUDGET_WARNING', 1, '2026-11-22 18:40:05'),
(3, 3, 'Vượt mức ngân sách chi tiêu!', 'Danh mục "Mua sắm" đã vượt 100% hạn mức tháng (3.200.000 / 3.000.000 VND).', 'BUDGET_EXCEEDED', 0, '2026-11-27 21:05:05'),
(4, 2, 'Báo cáo tài chính tháng 11 đã sẵn sàng', 'Tổng thu tháng trước của bạn là 28.000.000 VND và tổng chi là 6.650.000 VND.', 'SYSTEM', 0, '2026-12-01 07:00:00');

-- ============================================================================
-- 9. Dữ liệu bảng Bài viết / Mẹo tài chính (articles)
-- ============================================================================
INSERT INTO articles (article_id, title, slug, summary, content, thumbnail_url, views, is_published, created_at) VALUES
(1, 'Quy tắc 50/30/20 trong quản lý tài chính cá nhân', 'quy-tac-50-30-20-quan-ly-tai-chinh', 'Phương pháp phân bổ thu nhập kinh điển giúp bạn cân bằng giữa nhu cầu thiết yếu, sở thích cá nhân và tiết kiệm.', '<h3>1. 50% cho nhu cầu thiết yếu</h3><p>Bao gồm tiền thuê nhà, ăn uống cơ bản, hóa đơn điện nước và di chuyển hàng ngày.</p><h3>2. 30% cho mong muốn cá nhân</h3><p>Dành cho giải trí, mua sắm, cà phê hoặc du lịch.</p><h3>3. 20% cho tiết kiệm và đầu tư</h3><p>Xây dựng quỹ khẩn cấp từ 3–6 tháng chi tiêu trước khi đầu tư sinh lời.</p>', 'https://cdn.personalfinance.vn/articles/50-30-20.jpg', 1245, 1, '2026-10-05 10:00:00'),
(2, 'Cách xây dựng quỹ dự phòng khẩn cấp từ con số 0', 'cach-xay-dung-quy-du-phong-khan-cap', 'Hướng dẫn từng bước tích lũy quỹ an toàn tài chính để ứng phó với các rủi ro bất ngờ.', '<p>Quỹ dự phòng khẩn cấp nên được tách riêng khỏi ví chi tiêu hàng ngày (bạn có thể sử dụng tính năng <strong>Ẩn ví</strong> trên hệ thống để tránh tiêu nhầm).</p>', 'https://cdn.personalfinance.vn/articles/emergency-fund.jpg', 892, 1, '2026-10-20 14:30:00'),
(3, 'Bản nháp: Xu hướng đầu tư cá nhân năm 2027', 'xu-huong-dau-tu-ca-nhan-2027', 'Tổng hợp các kênh tích sản an toàn cho người mới bắt đầu.', '<p>Nội dung đang được biên tập viên hoàn thiện...</p>', NULL, 0, 0, '2026-11-30 16:00:00');

-- ============================================================================
-- 10. Dữ liệu bảng Thông báo cập nhật hệ thống công khai (system_announcements)
-- ============================================================================
INSERT INTO system_announcements (announcement_id, title, content, is_active, created_at) VALUES
(1, 'Ra mắt tính năng Đăng nhập nhanh bằng Google & Cảnh báo ngân sách tự động', 'Hệ thống đã hỗ trợ liên kết tài khoản Google OAuth2 và tự động gửi thông báo khi chi tiêu chạm mốc 80% hoặc vượt 100% ngân sách.', 1, '2026-11-01 08:00:00'),
(2, 'Thông báo bảo trì định kỳ máy chủ (Đã hoàn tất)', 'Hệ thống nâng cấp cơ sở dữ liệu từ 01:00 đến 02:00 sáng ngày 15/11/2026.', 0, '2026-11-14 18:00:00');