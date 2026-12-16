const express = require('express');
const pool = require('../config/db');
const { authenticate, requireAdmin } = require('../middleware/auth');

const router = express.Router();
router.use(authenticate, requireAdmin);

// SR-2.3: Platform statistics (no access to any user's financial data)
router.get('/stats', async (req, res) => {
  try {
    const [userStats] = await pool.query(`
      SELECT
        COUNT(*) AS totalUsers,
        SUM(CASE WHEN role = 'user' AND is_active = 1 THEN 1 ELSE 0 END) AS activeUsers,
        SUM(CASE WHEN role = 'user' AND is_active = 0 THEN 1 ELSE 0 END) AS lockedUsers,
        SUM(CASE WHEN role = 'user' AND is_verified = 1 THEN 1 ELSE 0 END) AS verifiedUsers
      FROM users
    `);
    const [catStats] = await pool.query(
      'SELECT COUNT(*) AS totalMasterCategories FROM master_categories WHERE is_active = 1'
    );
    res.json({
      stats: {
        ...userStats[0],
        totalMasterCategories: catStats[0].totalMasterCategories
      }
    });
  } catch (err) {
    res.status(500).json({ message: 'Không thể tải thống kê hệ thống.' });
  }
});

// SR-2.3: List users (metadata only, no financial data)
router.get('/users', async (req, res) => {
  try {
    const { search } = req.query;
    let sql = `
      SELECT id, email, full_name, phone, gender, currency, role, is_verified, is_active, created_at
      FROM users
      WHERE role = 'user'
    `;
    const params = [];
    if (search && search.trim()) {
      sql += ' AND (email LIKE ? OR full_name LIKE ?)';
      const kw = `%${search.trim()}%`;
      params.push(kw, kw);
    }
    sql += ' ORDER BY created_at DESC';
    const [users] = await pool.query(sql, params);
    res.json({ users });
  } catch (err) {
    res.status(500).json({ message: 'Lỗi tải danh sách tài khoản.' });
  }
});

// SR-2.3: Lock / Unlock user account
router.patch('/users/:id/toggle-active', async (req, res) => {
  try {
    const [rows] = await pool.query('SELECT id, role, is_active FROM users WHERE id = ?', [req.params.id]);
    if (rows.length === 0) {
      return res.status(404).json({ message: 'Không tìm thấy người dùng.' });
    }
    if (rows[0].role === 'admin') {
      return res.status(400).json({ message: 'Không thể khóa tài khoản Quản trị viên.' });
    }
    const nextStatus = rows[0].is_active ? 0 : 1;
    await pool.query('UPDATE users SET is_active = ? WHERE id = ?', [nextStatus, req.params.id]);
    res.json({
      message: nextStatus ? 'Đã kích hoạt lại tài khoản.' : 'Đã khóa tài khoản người dùng.',
      is_active: nextStatus
    });
  } catch (err) {
    res.status(500).json({ message: 'Lỗi cập nhật trạng thái tài khoản.' });
  }
});

// SR-4.5: Master Categories CRUD (affects ONLY future registered users)
router.get('/master-categories', async (req, res) => {
  try {
    const [categories] = await pool.query('SELECT * FROM master_categories ORDER BY type ASC, is_active DESC, name ASC');
    res.json({ categories });
  } catch (err) {
    res.status(500).json({ message: 'Lỗi tải bộ danh mục mặc định.' });
  }
});

router.post('/master-categories', async (req, res) => {
  try {
    const { name, type, icon = 'fa-tag', color = '#4f46e5' } = req.body;
    if (!name || !name.trim() || !['income', 'expense'].includes(type)) {
      return res.status(400).json({ message: 'Thông tin danh mục mặc định không hợp lệ.' });
    }
    const [dup] = await pool.query('SELECT id FROM master_categories WHERE type = ? AND name = ?', [type, name.trim()]);
    if (dup.length > 0) {
      return res.status(409).json({ message: 'Danh mục mặc định này đã tồn tại.' });
    }
    const [resInsert] = await pool.query(
      'INSERT INTO master_categories (name, type, icon, color, is_active) VALUES (?, ?, ?, ?, 1)',
      [name.trim(), type, icon, color]
    );
    res.status(201).json({ message: 'Đã thêm danh mục mặc định mới (chỉ áp dụng cho người dùng đăng ký mới).', id: resInsert.insertId });
  } catch (err) {
    res.status(500).json({ message: 'Lỗi thêm danh mục mặc định.' });
  }
});

router.put('/master-categories/:id', async (req, res) => {
  try {
    const { name, icon, color, is_active } = req.body;
    await pool.query(
      'UPDATE master_categories SET name = COALESCE(?, name), icon = COALESCE(?, icon), color = COALESCE(?, color), is_active = COALESCE(?, is_active) WHERE id = ?',
      [name ? name.trim() : null, icon || null, color || null, is_active !== undefined ? (is_active ? 1 : 0) : null, req.params.id]
    );
    res.json({ message: 'Đã cập nhật danh mục mặc định.' });
  } catch (err) {
    res.status(500).json({ message: 'Lỗi cập nhật danh mục mặc định.' });
  }
});

router.delete('/master-categories/:id', async (req, res) => {
  try {
    await pool.query('UPDATE master_categories SET is_active = 0 WHERE id = ?', [req.params.id]);
    res.json({ message: 'Đã vô hiệu hóa danh mục khỏi kho mặc định (người dùng cũ không bị ảnh hưởng).' });
  } catch (err) {
    res.status(500).json({ message: 'Lỗi vô hiệu hóa danh mục mặc định.' });
  }
});

module.exports = router;
// Cap nhat chuc nang admin