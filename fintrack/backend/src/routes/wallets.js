const express = require('express');
const pool = require('../config/db');
const { authenticate, requireUser } = require('../middleware/auth');

const router = express.Router();
router.use(authenticate, requireUser);

// SR-3.5: List user's wallets
router.get('/', async (req, res) => {
  try {
    const includeArchived = req.query.includeArchived === 'true';
    const sql = includeArchived
      ? 'SELECT * FROM wallets WHERE user_id = ? ORDER BY is_archived ASC, created_at ASC'
      : 'SELECT * FROM wallets WHERE user_id = ? AND is_archived = 0 ORDER BY created_at ASC';
    const [wallets] = await pool.query(sql, [req.user.id]);
    const totalBalance = wallets
      .filter(w => !w.is_archived)
      .reduce((sum, w) => sum + Number(w.balance), 0);

    res.json({ wallets, totalBalance });
  } catch (err) {
    res.status(500).json({ message: 'Không thể tải danh sách ví.' });
  }
});

// SR-3.5: Create wallet
router.post('/', async (req, res) => {
  try {
    const { name, type = 'cash', icon = 'fa-wallet', color = '#10b981', initial_balance = 0 } = req.body;
    if (!name || !name.trim()) {
      return res.status(400).json({ message: 'Vui lòng nhập tên ví.' });
    }
    const initBal = Number(initial_balance) || 0;
    const [result] = await pool.query(
      'INSERT INTO wallets (user_id, name, type, icon, color, initial_balance, balance) VALUES (?, ?, ?, ?, ?, ?, ?)',
      [req.user.id, name.trim(), type, icon, color, initBal, initBal]
    );
    res.status(201).json({ message: 'Tạo ví mới thành công.', id: result.insertId });
  } catch (err) {
    res.status(500).json({ message: 'Lỗi tạo ví mới.' });
  }
});

// SR-3.5: Update wallet (name, icon, type, color)
router.put('/:id', async (req, res) => {
  try {
    const { name, type, icon, color, is_archived } = req.body;
    const [rows] = await pool.query('SELECT id FROM wallets WHERE id = ? AND user_id = ?', [req.params.id, req.user.id]);
    if (rows.length === 0) {
      return res.status(404).json({ message: 'Không tìm thấy ví.' });
    }

    await pool.query(
      'UPDATE wallets SET name = COALESCE(?, name), type = COALESCE(?, type), icon = COALESCE(?, icon), color = COALESCE(?, color), is_archived = COALESCE(?, is_archived) WHERE id = ? AND user_id = ?',
      [name ? name.trim() : null, type || null, icon || null, color || null, is_archived !== undefined ? (is_archived ? 1 : 0) : null, req.params.id, req.user.id]
    );
    res.json({ message: 'Cập nhật thông tin ví thành công.' });
  } catch (err) {
    res.status(500).json({ message: 'Lỗi cập nhật ví.' });
  }
});

// SR-3.5: Delete wallet (blocks if wallet has transaction history -> suggests archive)
router.delete('/:id', async (req, res) => {
  try {
    const walletId = req.params.id;
    const [rows] = await pool.query('SELECT id FROM wallets WHERE id = ? AND user_id = ?', [walletId, req.user.id]);
    if (rows.length === 0) {
      return res.status(404).json({ message: 'Không tìm thấy ví.' });
    }

    const [txRows] = await pool.query(
      'SELECT COUNT(*) AS cnt FROM transactions WHERE user_id = ? AND (wallet_id = ? OR to_wallet_id = ?)',
      [req.user.id, walletId, walletId]
    );

    if (txRows[0].cnt > 0) {
      return res.status(409).json({
        hasTransactions: true,
        message: 'Ví này đã có lịch sử giao dịch nên không thể xóa vĩnh viễn để bảo vệ dữ liệu thống kê. Bạn có thể chọn "Ẩn/Lưu trữ Ví".'
      });
    }

    await pool.query('DELETE FROM wallets WHERE id = ? AND user_id = ?', [walletId, req.user.id]);
    res.json({ message: 'Đã xóa ví thành công.' });
  } catch (err) {
    res.status(500).json({ message: 'Lỗi xóa ví.' });
  }
});

module.exports = router;
