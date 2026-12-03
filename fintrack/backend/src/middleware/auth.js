const jwt = require('jsonwebtoken');
const pool = require('../config/db');

async function authenticate(req, res, next) {
  try {
    let token = null;
    const authHeader = req.headers.authorization;
    if (authHeader && authHeader.startsWith('Bearer ')) {
      token = authHeader.slice(7);
    } else if (req.query.token) {
      token = req.query.token;
    }

    if (!token) {
      return res.status(401).json({ message: 'Vui lòng đăng nhập để tiếp tục.' });
    }

    const decoded = jwt.verify(token, process.env.JWT_SECRET);
    const [rows] = await pool.query(
      'SELECT id, email, full_name, phone, gender, currency, role, is_verified, is_active, token_version FROM users WHERE id = ?',
      [decoded.id]
    );

    if (rows.length === 0) {
      return res.status(401).json({ message: 'Phiên đăng nhập không hợp lệ.' });
    }

    const user = rows[0];
    if (!user.is_active) {
      return res.status(403).json({ message: 'Tài khoản của bạn đã bị khóa bởi quản trị viên.' });
    }

    if (user.token_version !== decoded.token_version) {
      return res.status(401).json({ message: 'Phiên đăng nhập đã hết hạn do mật khẩu vừa được thay đổi. Vui lòng đăng nhập lại.' });
    }

    req.user = user;
    next();
  } catch (err) {
    return res.status(401).json({ message: 'Phiên đăng nhập không hợp lệ hoặc đã hết hạn.' });
  }
}

function requireUser(req, res, next) {
  if (req.user.role !== 'user') {
    return res.status(403).json({
      message: 'Truy cập bị từ chối: Quản trị viên không được phép truy cập dữ liệu tài chính cá nhân của người dùng.'
    });
  }
  next();
}

function requireAdmin(req, res, next) {
  if (req.user.role !== 'admin') {
    return res.status(403).json({ message: 'Truy cập bị từ chối: Chỉ dành cho Quản trị viên hệ thống.' });
  }
  next();
}

module.exports = { authenticate, requireUser, requireAdmin };
