const express = require('express');
const pool = require('../config/db');
const { authenticate, requireUser } = require('../middleware/auth');

const router = express.Router();
router.use(authenticate, requireUser);

function getPeriodRange(period) {
  const now = new Date();
  let start, end;
  if (period === 'weekly') {
    const day = now.getDay();
    const diff = now.getDate() - day + (day === 0 ? -6 : 1);
    start = new Date(now.getFullYear(), now.getMonth(), diff, 0, 0, 0);
    end = new Date(start.getTime() + 7 * 24 * 60 * 60 * 1000 - 1);
  } else {
    start = new Date(now.getFullYear(), now.getMonth(), 1, 0, 0, 0);
    end = new Date(now.getFullYear(), now.getMonth() + 1, 0, 23, 59, 59);
  }
  return { start, end };
}

// SR-5.1: List budgets with spent, limit, ratio, statusColor (green <70%, warning 70-<90%, danger >=90%)
router.get('/', async (req, res) => {
  try {
    const [budgets] = await pool.query(
      `SELECT b.*, c.name AS category_name, c.icon AS category_icon, c.color AS category_color
       FROM budgets b
       LEFT JOIN categories c ON b.category_id = c.id
       WHERE b.user_id = ?
       ORDER BY b.created_at DESC`,
      [req.user.id]
    );

    const enriched = [];
    for (const b of budgets) {
      const { start, end } = getPeriodRange(b.period);
      let sql = `SELECT COALESCE(SUM(amount), 0) AS spent FROM transactions WHERE user_id = ? AND type = 'expense' AND transaction_date BETWEEN ? AND ?`;
      const params = [req.user.id, start, end];
      if (b.category_id) {
        sql += ' AND category_id = ?';
        params.push(b.category_id);
      }
      const [sumRows] = await pool.query(sql, params);
      const spent = Number(sumRows[0].spent);
      const limit = Number(b.amount_limit);
      const ratio = limit > 0 ? Math.round((spent / limit) * 1000) / 10 : 0;

      let status = 'safe'; // green < 70%
      if (ratio >= 90) status = 'danger'; // red >= 90%
      else if (ratio >= 70) status = 'warning'; // yellow/orange 70% <= ratio < 90%

      enriched.push({
        ...b,
        spent,
        ratio,
        status,
        period_start: start,
        period_end: end
      });
    }

    res.json({ budgets: enriched });
  } catch (err) {
    console.error('List budgets error:', err);
    res.status(500).json({ message: 'Không thể tải danh sách ngân sách.' });
  }
});

// SR-5.2: Create budget (immediately computes spent in current period)
router.post('/', async (req, res) => {
  try {
    const { name, category_id = null, amount_limit, period = 'monthly' } = req.body;
    const limitNum = Number(amount_limit);
    if (!name || !name.trim()) {
      return res.status(400).json({ message: 'Vui lòng nhập tên ngân sách.' });
    }
    if (!limitNum || limitNum <= 0) {
      return res.status(400).json({ message: 'Hạn mức ngân sách phải lớn hơn 0.' });
    }
    if (!['weekly', 'monthly'].includes(period)) {
      return res.status(400).json({ message: 'Chu kỳ ngân sách không hợp lệ.' });
    }

    const [result] = await pool.query(
      'INSERT INTO budgets (user_id, name, category_id, amount_limit, period) VALUES (?, ?, ?, ?, ?)',
      [req.user.id, name.trim(), category_id ? Number(category_id) : null, limitNum, period]
    );

    res.status(201).json({ message: 'Thiết lập ngân sách thành công.', id: result.insertId });
  } catch (err) {
    res.status(500).json({ message: 'Lỗi tạo ngân sách.' });
  }
});

// SR-5.2: Edit budget
router.put('/:id', async (req, res) => {
  try {
    const { name, category_id, amount_limit, period } = req.body;
    const [rows] = await pool.query('SELECT id FROM budgets WHERE id = ? AND user_id = ?', [req.params.id, req.user.id]);
    if (rows.length === 0) {
      return res.status(404).json({ message: 'Không tìm thấy ngân sách.' });
    }

    await pool.query(
      'UPDATE budgets SET name = COALESCE(?, name), category_id = ?, amount_limit = COALESCE(?, amount_limit), period = COALESCE(?, period) WHERE id = ? AND user_id = ?',
      [
        name ? name.trim() : null,
        category_id !== undefined ? (category_id ? Number(category_id) : null) : null,
        amount_limit ? Number(amount_limit) : null,
        period || null,
        req.params.id,
        req.user.id
      ]
    );
    res.json({ message: 'Cập nhật ngân sách thành công.' });
  } catch (err) {
    res.status(500).json({ message: 'Lỗi cập nhật ngân sách.' });
  }
});

// SR-5.2: Delete budget (does NOT delete transactions)
router.delete('/:id', async (req, res) => {
  try {
    const [result] = await pool.query('DELETE FROM budgets WHERE id = ? AND user_id = ?', [req.params.id, req.user.id]);
    if (result.affectedRows === 0) {
      return res.status(404).json({ message: 'Không tìm thấy ngân sách.' });
    }
    res.json({ message: 'Đã xóa ngân sách. Các giao dịch đã ghi nhận vẫn được giữ nguyên.' });
  } catch (err) {
    res.status(500).json({ message: 'Lỗi xóa ngân sách.' });
  }
});

module.exports = router;
