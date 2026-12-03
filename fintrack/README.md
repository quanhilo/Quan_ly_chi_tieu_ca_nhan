# Quản lý chi tiêu - Ứng dụng Quản lý Chi tiêu Cá nhân

Dự án gồm 3 phần đóng gói chung trong một thư mục để dễ dàng sao chép sang máy khác:

- `frontend/`: Giao diện PHP, HTML, CSS, JS (chạy qua Apache của XAMPP).
- `backend/`: API Node.js + Express + Nodemailer + ExcelJS.
- `database/`: File `schema.sql` MySQL.

## Hướng dẫn chạy khi chuyển sang máy mới

1. **Cài đặt môi trường:** Cài **XAMPP** (Apache + MySQL + PHP) và **Node.js**.
2. **Copy dự án:** Đặt toàn bộ thư mục `fintrack` vào `C:\xampp\htdocs
3. **Bật XAMPP:** Mở XAMPP Control Panel và bấm **Start** cả **Apache** và **MySQL**.
4. **Cấu hình Backend (`backend/.env`):**
   - Kiểm tra thông số MySQL (`DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_USER=root`, `DB_PASS=`).
   - Điền `SMTP_USER` và `SMTP_PASS` (Gmail App Password) nếu muốn gửi email xác thực & OTP thật.
5. **Cài đặt & Chạy Backend Node.js:**
   ```powershell
   cd C:\xampp\htdocs\->tìm đến thư mục backend trên máy và chạy
   npm install
   node server.js
   ```
   _(Lần đầu chạy `node server.js`, hệ thống tự động tạo database `expense_manager`, các bảng và dữ liệu mẫu.)_

## Tài khoản dùng thử mặc định

- **User:** `user@fintrack.vn` / `User@123`
- **Admin:** `admin@fintrack.vn` / `Admin@123`
