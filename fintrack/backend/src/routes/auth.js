const express = require('express');
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const jwt = require('jsonwebtoken');
const pool = require('../config/db');
const { authenticate } = require('../middleware/auth');
const { sendVerificationEmail, sendOtpEmail } = require('../config/mailer');

const router = express.Router();

const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

// SR-2.1: Register new account + clone master_categories + create default wallet
router.post('/register', async (req, res) => {
  const conn = await pool.getConnection();
  try {
    const {
      email,
      password,
      confirmPassword,
      full_name = '',
      phone = '',
      gender = '',
      currency = 'VND'
    } = req.body;

    if (!email || !EMAIL_REGEX.test(email)) {
      return res.status(400).json({ message: 'Địa chỉ email không hợp lệ.', field: 'email' });
    }
    if (!password || password.length < 6) {
      return res.status(400).json({ message: 'Mật khẩu phải có ít nhất 6 ký tự.', field: 'password' });
    }
    if (password !== confirmPassword) {
      return res.status(400).json({ message: 'Mật khẩu xác nhận không trùng khớp.', field: 'confirmPassword' });
    }

    const [existing] = await conn.query('SELECT id FROM users WHERE email = ?', [email.trim().toLowerCase()]);
    if (existing.length > 0) {
      return res.status(409).json({ message: 'Email này đã được sử dụng', field: 'email' });
    }

    const passwordHash = await bcrypt.hash(password, 10);
    const verificationToken = crypto.randomBytes(24).toString('hex');

    await conn.beginTransaction();

    const [result] = await conn.query(
      `INSERT INTO users (email, password_hash, full_name, phone, gender, currency, role, is_verified, is_active, verification_token)
       VALUES (?, ?, ?, ?, ?, ?, 'user', 0, 1, ?)`,
      [email.trim().toLowerCase(), passwordHash, full_name.trim(), phone.trim(), gender, currency, verificationToken]
    );
    const userId = result.insertId;

    // Clone active master_categories to user's personal categories (SR-4.5)
    await conn.query(
      `INSERT INTO categories (user_id, name, type, icon, color, is_active)
       SELECT ?, name, type, icon, color, 1 FROM master_categories WHERE is_active = 1`,
      [userId]
    );

    // Create default starter wallet
    await conn.query(
      `INSERT INTO wallets (user_id, name, type, icon, color, initial_balance, balance)
       VALUES (?, 'Tiền mặt', 'cash', 'fa-wallet', '#10b981', 0, 0)`,
      [userId]
    );

    await conn.commit();

    res.status(201).json({
      message: 'Đăng ký thành công! Vui lòng xác thực email để kích hoạt tài khoản.',
      userId,
      verificationToken
    });
  } catch (err) {
    await conn.rollback();
    console.error('Register error:', err);
    res.status(500).json({ message: 'Lỗi hệ thống khi đăng ký tài khoản.' });
  } finally {
    conn.release();
  }
});

// SR-2.1: Complete profile after initial registration & send verification email
router.post('/complete-profile', async (req, res) => {
  try {
    const { userId, full_name, phone, gender, currency } = req.body;
    if (!userId || !full_name || !phone || !gender || !currency) {
      return res.status(400).json({ message: 'Vui lòng điền đầy đủ thông tin hồ sơ.' });
    }
    await pool.query(
      'UPDATE users SET full_name = ?, phone = ?, gender = ?, currency = ? WHERE id = ?',
      [full_name.trim(), phone.trim(), gender, currency, userId]
    );

    const [rows] = await pool.query('SELECT email, verification_token FROM users WHERE id = ?', [userId]);
    let mailResult = { sent: false, fallback: true };
    if (rows.length > 0 && rows[0].verification_token) {
      const baseUrl = (process.env.FRONTEND_URL || 'http://localhost/fintrack').replace(/\/$/, '');
      const verificationLink = `${baseUrl}/verify.php?token=${encodeURIComponent(rows[0].verification_token)}`;
      mailResult = await sendVerificationEmail(rows[0].email, verificationLink);
    }

    res.json({
      message: mailResult.sent
        ? 'Đã cập nhật hồ sơ và gửi email xác thực đến hộp thư của bạn.'
        : 'Đã cập nhật hồ sơ. (Chưa cấu hình SMTP trong .env nên hiển thị xác thực nhanh).',
      emailSent: mailResult.sent,
      fallback: mailResult.fallback,
      ...(mailResult.fallback && rows[0] ? { verificationToken: rows[0].verification_token } : {})
    });
  } catch (err) {
    console.error('Complete profile error:', err);
    res.status(500).json({ message: 'Lỗi cập nhật hồ sơ hoặc gửi email xác thực.' });
  }
});

// SR-2.1: Verify email via token
router.get('/verify', async (req, res) => {
  try {
    const { token } = req.query;
    if (!token) {
      return res.status(400).json({ message: 'Thiếu mã xác thực.' });
    }
    const [rows] = await pool.query('SELECT id, is_verified FROM users WHERE verification_token = ?', [token]);
    if (rows.length === 0) {
      return res.status(400).json({ message: 'Liên kết xác thực không hợp lệ hoặc đã được sử dụng.' });
    }
    await pool.query('UPDATE users SET is_verified = 1, verification_token = NULL WHERE id = ?', [rows[0].id]);
    res.json({ message: 'Xác thực email thành công! Tài khoản đã được kích hoạt.' });
  } catch (err) {
    res.status(500).json({ message: 'Lỗi xác thực tài khoản.' });
  }
});

// SR-2.2, SR-2.3, SR-2.4: Login
router.post('/login', async (req, res) => {
  try {
    const { email, password, rememberMe = false } = req.body;
    if (!email || !password) {
      return res.status(400).json({ message: 'Vui lòng nhập đầy đủ Email và Mật khẩu.' });
    }

    const [rows] = await pool.query('SELECT * FROM users WHERE email = ?', [email.trim().toLowerCase()]);
    if (rows.length === 0) {
      return res.status(401).json({ message: 'Email hoặc mật khẩu không chính xác' });
    }

    const user = rows[0];
    const isMatch = await bcrypt.compare(password, user.password_hash);
    if (!isMatch) {
      return res.status(401).json({ message: 'Email hoặc mật khẩu không chính xác' });
    }

    if (!user.is_active) {
      return res.status(403).json({ message: 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.' });
    }

    if (!user.is_verified) {
      return res.status(403).json({
        message: 'Tài khoản chưa được xác thực email. Vui lòng kiểm tra email hoặc bấm xác thực.',
        needsVerification: true,
        verificationToken: user.verification_token
      });
    }

    const expiresIn = rememberMe ? '30d' : '1d';
    const token = jwt.sign(
      { id: user.id, role: user.role, token_version: user.token_version },
      process.env.JWT_SECRET,
      { expiresIn }
    );

    res.json({
      message: 'Đăng nhập thành công.',
      token,
      user: {
        id: user.id,
        email: user.email,
        full_name: user.full_name,
        phone: user.phone,
        gender: user.gender,
        currency: user.currency,
        role: user.role
      }
    });
  } catch (err) {
    console.error('Login error:', err);
    res.status(500).json({ message: 'Lỗi đăng nhập hệ thống.' });
  }
});

// SR-2.5: Forgot password -> generate 6-digit OTP
router.post('/forgot-password', async (req, res) => {
  try {
    const { email } = req.body;
    if (!email || !EMAIL_REGEX.test(email)) {
      return res.status(400).json({ message: 'Vui lòng nhập địa chỉ email hợp lệ.' });
    }

    const [rows] = await pool.query('SELECT id FROM users WHERE email = ?', [email.trim().toLowerCase()]);
    if (rows.length === 0) {
      return res.status(404).json({ message: 'Không tìm thấy tài khoản nào sử dụng email này.' });
    }

    const otp = String(Math.floor(100000 + Math.random() * 900000));
    const expires = new Date(Date.now() + 15 * 60 * 1000); // 15 minutes

    await pool.query('UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?', [
      otp,
      expires,
      rows[0].id
    ]);

    const mailResult = await sendOtpEmail(email.trim().toLowerCase(), otp);

    res.json({
      message: mailResult.sent
        ? 'Mã OTP khôi phục mật khẩu đã được gửi tới email của bạn (hiệu lực 15 phút).'
        : 'Mã OTP đã được tạo. (Chưa cấu hình SMTP trong .env nên hiển thị mã demo).',
      emailSent: mailResult.sent,
      fallback: mailResult.fallback,
      ...(mailResult.fallback ? { demoOtp: otp } : {})
    });
  } catch (err) {
    res.status(500).json({ message: 'Lỗi xử lý yêu cầu quên mật khẩu.' });
  }
});

// SR-2.5: Reset password -> invalidates all old sessions
router.post('/reset-password', async (req, res) => {
  try {
    const { email, otp, newPassword, confirmPassword } = req.body;
    if (!email || !otp || !newPassword || !confirmPassword) {
      return res.status(400).json({ message: 'Vui lòng nhập đầy đủ thông tin.' });
    }
    if (newPassword.length < 6) {
      return res.status(400).json({ message: 'Mật khẩu mới phải có ít nhất 6 ký tự.' });
    }
    if (newPassword !== confirmPassword) {
      return res.status(400).json({ message: 'Mật khẩu xác nhận không trùng khớp.' });
    }

    const [rows] = await pool.query(
      'SELECT id, reset_token, reset_expires FROM users WHERE email = ?',
      [email.trim().toLowerCase()]
    );
    if (rows.length === 0 || rows[0].reset_token !== otp.trim()) {
      return res.status(400).json({ message: 'Mã OTP không chính xác.' });
    }
    if (new Date(rows[0].reset_expires) < new Date()) {
      return res.status(400).json({ message: 'Mã OTP đã hết hạn. Vui lòng yêu cầu mã mới.' });
    }

    const passwordHash = await bcrypt.hash(newPassword, 10);
    await pool.query(
      'UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires = NULL, token_version = token_version + 1 WHERE id = ?',
      [passwordHash, rows[0].id]
    );

    res.json({ message: 'Đổi mật khẩu thành công! Tất cả phiên đăng nhập cũ đã bị hủy. Vui lòng đăng nhập lại.' });
  } catch (err) {
    res.status(500).json({ message: 'Lỗi đặt lại mật khẩu.' });
  }
});

// Get current user info
router.get('/me', authenticate, (req, res) => {
  res.json({ user: req.user });
});

// Update profile
router.put('/profile', authenticate, async (req, res) => {
  try {
    const { full_name, phone, gender, currency } = req.body;
    await pool.query(
      'UPDATE users SET full_name = ?, phone = ?, gender = ?, currency = ? WHERE id = ?',
      [full_name || '', phone || '', gender || '', currency || 'VND', req.user.id]
    );
    res.json({ message: 'Cập nhật hồ sơ thành công.' });
  } catch (err) {
    res.status(500).json({ message: 'Lỗi cập nhật hồ sơ.' });
  }
});

module.exports = router;
