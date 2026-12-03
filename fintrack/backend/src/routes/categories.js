const express = require('express');
const pool = require('../config/db');
const { authenticate, requireUser } = require('../middleware/auth');

const router = express.Router();
router.use(authenticate, requireUser);

// SR-4.1: List user's categories (optional filter by type & search)
router.get('/', async (req, res) => {
  try {
    const { type, search, includeInactive } = req.query;
    let sql = `
      SELECT c.*, COUNT(t.id) AS tx_count
      FROM categories c
      LEFT JOIN transactions t ON t.category_id = c.id AND t.user_id = c.user_id
      WHERE c.user_id = ?
    `;
    const params = [req.user.id];

    if (includeInactive !== 'true') {
      sql += ' AND c.is_active = 1';
    }
    if (type === 'income' || type === 'expense') {
      sql += ' AND c.type = ?';
      params.push(type);
    }
    if (search && search.trim()) {
      sql += ' AND c.name LIKE ?';
      params.push(`%${search.trim()}%`);
    }

    sql += ' GROUP BY c.id ORDER BY c.type ASC, c.is_active DESC, c.name ASC';
    const [categories] = await pool.query(sql, params);
    res.json({ categories });
  } catch (err) {
    res.status(500).json({ message: 'Không thể tải danh sách danh mục.' });
  }
});

// SR-4.2: Create personal category
router.post('/', async (req, res) => {
  try {
    const { name, type, icon = 'fa-tag', color = '#4f46e5' } = req.body;
    if (!name || !name.trim()) {
      return res.status(400).json({ message: 'Vui lòng nhập tên danh mục.' });
    }
    if (type !== 'income' && type !== 'expense') {
      return res.status(400).json({ message: 'Phân loại danh mục không hợp lệ.' });
    }

    const [dup] = await pool.query(
      'SELECT id FROM categories WHERE user_id = ? AND type = ? AND name = ?',
      [req.user.id, type, name.trim()]
    );
    if (dup.length > 0) {
      return res.status(409).json({ message: 'Tên danh mục này đã tồn tại trong cùng phân loại.' });
    }

    const [result] = await pool.query(
      'INSERT INTO categories (user_id, name, type, icon, color, is_active) VALUES (?, ?, ?, ?, ?, 1)',
      [req.user.id, name.trim(), type, icon, color]
    );
    res.status(201).json({ message: 'Thêm danh mục mới thành công.', id: result.insertId });
  } catch (err) {
    res.status(500).json({ message: 'Lỗi thêm danh mục.' });
  }
});

// SR-4.3: Edit category (name, icon, color; type is locked)
router.put('/:id', async (req, res) => {
  try {
    const { name, icon, color, is_active } = req.body;
    const [rows] = await pool.query('SELECT * FROM categories WHERE id = ? AND user_id = ?', [req.params.id, req.user.id]);
    if (rows.length === 0) {
      return res.status(404).json({ message: 'Không tìm thấy danh mục.' });
    }
    const existing = rows[0];

    if (name && name.trim() !== existing.name) {
      const [dup] = await pool.query(
        'SELECT id FROM categories WHERE user_id = ? AND type = ? AND name = ? AND id != ?',
        [req.user.id, existing.type, name.trim(), existing.id]
      );
      if (dup.length > 0) {
        return res.status(409).json({ message: 'Tên danh mục đã tồn tại.' });
      }
    }

    await pool.query(
      'UPDATE categories SET name = COALESCE(?, name), icon = COALESCE(?, icon), color = COALESCE(?, color), is_active = COALESCE(?, is_active) WHERE id = ? AND user_id = ?',
      [name ? name.trim() : null, icon || null, color || null, is_active !== undefined ? (is_active ? 1 : 0) : null, req.params.id, req.user.id]
    );
    res.json({ message: 'Cập nhật danh mục thành công. Lịch sử giao dịch đã được đồng bộ.' });
  } catch (err) {
    res.status(500).json({ message: 'Lỗi cập nhật danh mục.' });
  }
});

// SR-4.4: Delete or Merge/Hide category
router.delete('/:id', async (req, res) => {
  const conn = await pool.getConnection();
  try {
    const catId = Number(req.params.id);
    const { action, targetCategoryId } = req.query; // action: 'merge' | 'hide'

    const [rows] = await conn.query('SELECT * FROM categories WHERE id = ? AND user_id = ?', [catId, req.user.id]);
    if (rows.length === 0) {
      return res.status(404).json({ message: 'Không tìm thấy danh mục.' });
    }
    const category = rows[0];

    const [txCountRows] = await conn.query(
      'SELECT COUNT(*) AS cnt FROM transactions WHERE user_id = ? AND category_id = ?',
      [req.user.id, catId]
    );
    const txCount = txCountRows[0].cnt;

    // Case 1: Empty category -> delete immediately
    if (txCount === 0) {
      await conn.query('DELETE FROM categories WHERE id = ? AND user_id = ?', [catId, req.user.id]);
      return res.json({ message: 'Đã xóa danh mục vĩnh viễn.' });
    }

    // Case 2: Has transactions
    if (!action) {
      return res.status(409).json({
        hasTransactions: true,
        txCount,
        message: `Danh mục "${category.name}" đang có ${txCount} giao dịch. Bạn hãy chọn Chuyển tiếp sang danh mục khác hoặc Ẩn danh mục.`
      });
    }

    if (action === 'hide') {
      await conn.query('UPDATE categories SET is_active = 0 WHERE id = ? AND user_id = ?', [catId, req.user.id]);
      return res.json({ message: 'Đã ẩn danh mục khỏi danh sách chọn mới. Lịch sử giao dịch vẫn được giữ nguyên.' });
    }

    if (action === 'merge') {
      const targetId = Number(targetCategoryId);
      if (!targetId || targetId === catId) {
        return res.status(400).json({ message: 'Vui lòng chọn danh mục đích hợp lệ.' });
      }
      const [targetRows] = await conn.query(
        'SELECT id, type FROM categories WHERE id = ? AND user_id = ? AND is_active = 1',
        [targetId, req.user.id]
      );
      if (targetRows.length === 0 || targetRows[0].type !== category.type) {
        return res.status(400).json({ message: 'Danh mục đích phải cùng phân loại (Thu/Chi) và đang hoạt động.' });
      }

      await conn.beginTransaction();
      await conn.query('UPDATE transactions SET category_id = ? WHERE user_id = ? AND category_id = ?', [targetId, req.user.id, catId]);
      await conn.query('UPDATE budgets SET category_id = ? WHERE user_id = ? AND category_id = ?', [targetId, req.user.id, catId]);
      await conn.query('DELETE FROM categories WHERE id = ? AND user_id = ?', [catId, req.user.id]);
      await conn.commit();

      return res.json({ message: 'Đã chuyển toàn bộ giao dịch sang danh mục mới và xóa danh mục cũ.' });
    }

    res.status(400).json({ message: 'Hành động không hợp lệ.' });
  } catch (err) {
    await conn.rollback();
    res.status(500).json({ message: 'Lỗi xử lý xóa danh mục.' });
  } finally {
    conn.release();
  }
});

module.exports = router;
