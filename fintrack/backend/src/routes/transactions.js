const express = require('express');
const path = require('path');
const fs = require('fs');
const multer = require('multer');
const pool = require('../config/db');
const { authenticate, requireUser } = require('../middleware/auth');

const router = express.Router();
router.use(authenticate, requireUser);

const uploadDir = path.resolve(__dirname, '../../uploads');
if (!fs.existsSync(uploadDir)) {
  fs.mkdirSync(uploadDir, { recursive: true });
}

const storage = multer.diskStorage({
  destination: (req, file, cb) => cb(null, uploadDir),
  filename: (req, file, cb) => {
    const ext = path.extname(file.originalname || '.png');
    cb(null, `receipt_${req.user.id}_${Date.now()}${ext}`);
  }
});

const upload = multer({
  storage,
  limits: { fileSize: 5 * 1024 * 1024 }
});

// Helper: get period start/end dates
function getPeriodRange(period) {
  const now = new Date();
  let start;
  if (period === 'weekly') {
    const day = now.getDay();
    const diff = now.getDate() - day + (day === 0 ? -6 : 1); // Monday
    start = new Date(now.getFullYear(), now.getMonth(), diff, 0, 0, 0);
  } else {
    start = new Date(now.getFullYear(), now.getMonth(), 1, 0, 0, 0);
  }
  const end = new Date(now.getFullYear(), now.getMonth() + 1, 0, 23, 59, 59);
  if (period === 'weekly') {
    end.setTime(start.getTime() + 7 * 24 * 60 * 60 * 1000 - 1);
  }
  return { start, end };
}

// Helper: apply or reverse balance effect on wallets
async function adjustBalances(conn, tx, reverse = false) {
  const factor = reverse ? -1 : 1;
  const amount = Number(tx.amount) * factor;

  if (tx.type === 'income') {
    await conn.query('UPDATE wallets SET balance = balance + ? WHERE id = ? AND user_id = ?', [amount, tx.wallet_id, tx.user_id]);
  } else if (tx.type === 'expense') {
    await conn.query('UPDATE wallets SET balance = balance - ? WHERE id = ? AND user_id = ?', [amount, tx.wallet_id, tx.user_id]);
  } else if (tx.type === 'transfer') {
    await conn.query('UPDATE wallets SET balance = balance - ? WHERE id = ? AND user_id = ?', [amount, tx.wallet_id, tx.user_id]);
    await conn.query('UPDATE wallets SET balance = balance + ? WHERE id = ? AND user_id = ?', [amount, tx.to_wallet_id, tx.user_id]);
  }
}

// SR-5.3: Check active budgets for alerts after an expense
async function checkBudgetAlerts(conn, userId, categoryId) {
  const [budgets] = await conn.query(
    'SELECT * FROM budgets WHERE user_id = ? AND (category_id IS NULL OR category_id = ?)',
    [userId, categoryId]
  );

  const alerts = [];
  for (const b of budgets) {
    const { start, end } = getPeriodRange(b.period);
    let sql = `SELECT COALESCE(SUM(amount), 0) AS spent FROM transactions WHERE user_id = ? AND type = 'expense' AND transaction_date BETWEEN ? AND ?`;
    const params = [userId, start, end];
    if (b.category_id) {
      sql += ' AND category_id = ?';
      params.push(b.category_id);
    }
    const [res] = await conn.query(sql, params);
    const spent = Number(res[0].spent);
    const limit = Number(b.amount_limit);
    const ratio = limit > 0 ? (spent / limit) * 100 : 0;

    if (ratio >= 70) {
      alerts.push({
        budgetId: b.id,
        budgetName: b.name,
        spent,
        limit,
        ratio: Math.round(ratio * 10) / 10,
        level: ratio >= 90 ? 'danger' : 'warning'
      });
    }
  }
  return alerts;
}

// SR-3.1: List transactions with advanced filters & pagination
router.get('/', async (req, res) => {
  try {
    const {
      type,
      category_id,
      wallet_id,
      startDate,
      endDate,
      search,
      page = 1,
      limit = 20
    } = req.query;

    let where = 'WHERE t.user_id = ?';
    const params = [req.user.id];

    if (type && ['income', 'expense', 'transfer'].includes(type)) {
      where += ' AND t.type = ?';
      params.push(type);
    }
    if (category_id) {
      where += ' AND t.category_id = ?';
      params.push(Number(category_id));
    }
    if (wallet_id) {
      where += ' AND (t.wallet_id = ? OR t.to_wallet_id = ?)';
      params.push(Number(wallet_id), Number(wallet_id));
    }
    if (startDate) {
      where += ' AND t.transaction_date >= ?';
      params.push(`${startDate} 00:00:00`);
    }
    if (endDate) {
      where += ' AND t.transaction_date <= ?';
      params.push(`${endDate} 23:59:59`);
    }
    if (search && search.trim()) {
      where += ' AND (t.note LIKE ? OR c.name LIKE ? OR w.name LIKE ?)';
      const kw = `%${search.trim()}%`;
      params.push(kw, kw, kw);
    }

    const offset = (Math.max(1, Number(page)) - 1) * Number(limit);

    const countSql = `
      SELECT COUNT(*) AS total
      FROM transactions t
      LEFT JOIN categories c ON t.category_id = c.id
      LEFT JOIN wallets w ON t.wallet_id = w.id
      ${where}
    `;
    const [countRows] = await pool.query(countSql, params);
    const total = countRows[0].total;

    const dataSql = `
      SELECT t.*,
             c.name AS category_name, c.icon AS category_icon, c.color AS category_color,
             w.name AS wallet_name, w.icon AS wallet_icon,
             tw.name AS to_wallet_name
      FROM transactions t
      LEFT JOIN categories c ON t.category_id = c.id
      LEFT JOIN wallets w ON t.wallet_id = w.id
      LEFT JOIN wallets tw ON t.to_wallet_id = tw.id
      ${where}
      ORDER BY t.transaction_date DESC, t.id DESC
      LIMIT ? OFFSET ?
    `;
    const [transactions] = await pool.query(dataSql, [...params, Number(limit), offset]);

    res.json({
      transactions,
      pagination: {
        total,
        page: Number(page),
        limit: Number(limit),
        totalPages: Math.ceil(total / Number(limit))
      }
    });
  } catch (err) {
    console.error('List tx error:', err);
    res.status(500).json({ message: 'Không thể tải danh sách giao dịch.' });
  }
});

// SR-3.2: Get single transaction detail (strict user ownership)
router.get('/:id', async (req, res) => {
  try {
    const [rows] = await pool.query(
      `SELECT t.*,
              c.name AS category_name, c.icon AS category_icon, c.color AS category_color,
              w.name AS wallet_name, tw.name AS to_wallet_name
       FROM transactions t
       LEFT JOIN categories c ON t.category_id = c.id
       LEFT JOIN wallets w ON t.wallet_id = w.id
       LEFT JOIN wallets tw ON t.to_wallet_id = tw.id
       WHERE t.id = ? AND t.user_id = ?`,
      [req.params.id, req.user.id]
    );
    if (rows.length === 0) {
      return res.status(404).json({ message: 'Không tìm thấy giao dịch.' });
    }
    res.json({ transaction: rows[0] });
  } catch (err) {
    res.status(500).json({ message: 'Lỗi tải chi tiết giao dịch.' });
  }
});

// SR-3.3: Create transaction (income / expense / transfer) + atomic balance update + budget alerts
router.post('/', upload.single('receipt'), async (req, res) => {
  const conn = await pool.getConnection();
  try {
    const { type, amount, category_id, wallet_id, to_wallet_id, transaction_date, note = '' } = req.body;
    const numAmount = Number(amount);

    if (!['income', 'expense', 'transfer'].includes(type)) {
      return res.status(400).json({ message: 'Loại giao dịch không hợp lệ.' });
    }
    if (!numAmount || numAmount <= 0) {
      return res.status(400).json({ message: 'Số tiền giao dịch phải lớn hơn 0.' });
    }
    if (!wallet_id) {
      return res.status(400).json({ message: 'Vui lòng chọn Ví.' });
    }
    if ((type === 'income' || type === 'expense') && !category_id) {
      return res.status(400).json({ message: 'Vui lòng chọn Danh mục.' });
    }
    if (type === 'transfer') {
      if (!to_wallet_id) {
        return res.status(400).json({ message: 'Vui lòng chọn Ví đích.' });
      }
      if (Number(wallet_id) === Number(to_wallet_id)) {
        return res.status(400).json({ message: 'Ví nguồn và Ví đích không được trùng nhau.' });
      }
    }

    // Verify ownership of wallet(s)
    const [wRows] = await conn.query('SELECT id FROM wallets WHERE id = ? AND user_id = ?', [wallet_id, req.user.id]);
    if (wRows.length === 0) {
      return res.status(404).json({ message: 'Ví không tồn tại.' });
    }
    if (type === 'transfer') {
      const [twRows] = await conn.query('SELECT id FROM wallets WHERE id = ? AND user_id = ?', [to_wallet_id, req.user.id]);
      if (twRows.length === 0) {
        return res.status(404).json({ message: 'Ví đích không tồn tại.' });
      }
    }

    const txDate = transaction_date ? transaction_date.replace('T', ' ') : new Date();
    const receiptPath = req.file ? `/uploads/${req.file.filename}` : null;

    await conn.beginTransaction();

    const [result] = await conn.query(
      `INSERT INTO transactions (user_id, type, amount, category_id, wallet_id, to_wallet_id, transaction_date, note, receipt_image)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)`,
      [
        req.user.id,
        type,
        numAmount,
        type === 'transfer' ? null : Number(category_id),
        Number(wallet_id),
        type === 'transfer' ? Number(to_wallet_id) : null,
        txDate,
        note,
        receiptPath
      ]
    );

    await adjustBalances(conn, {
      user_id: req.user.id,
      type,
      amount: numAmount,
      wallet_id: Number(wallet_id),
      to_wallet_id: to_wallet_id ? Number(to_wallet_id) : null
    }, false);

    let budgetAlerts = [];
    if (type === 'expense') {
      budgetAlerts = await checkBudgetAlerts(conn, req.user.id, Number(category_id));
    }

    await conn.commit();

    res.status(201).json({
      message: 'Ghi nhận giao dịch thành công.',
      id: result.insertId,
      budgetAlerts
    });
  } catch (err) {
    await conn.rollback();
    console.error('Create tx error:', err);
    res.status(500).json({ message: 'Lỗi lưu giao dịch.' });
  } finally {
    conn.release();
  }
});

// SR-3.4: Edit transaction (rollback old balance -> apply new balance)
router.put('/:id', upload.single('receipt'), async (req, res) => {
  const conn = await pool.getConnection();
  try {
    const [oldRows] = await conn.query('SELECT * FROM transactions WHERE id = ? AND user_id = ?', [req.params.id, req.user.id]);
    if (oldRows.length === 0) {
      return res.status(404).json({ message: 'Không tìm thấy giao dịch.' });
    }
    const oldTx = oldRows[0];

    const {
      type = oldTx.type,
      amount = oldTx.amount,
      category_id = oldTx.category_id,
      wallet_id = oldTx.wallet_id,
      to_wallet_id = oldTx.to_wallet_id,
      transaction_date = oldTx.transaction_date,
      note = oldTx.note
    } = req.body;

    const numAmount = Number(amount);
    if (!numAmount || numAmount <= 0) {
      return res.status(400).json({ message: 'Số tiền giao dịch phải lớn hơn 0.' });
    }
    if (type === 'transfer' && Number(wallet_id) === Number(to_wallet_id)) {
      return res.status(400).json({ message: 'Ví nguồn và Ví đích không được trùng nhau.' });
    }

    const receiptPath = req.file ? `/uploads/${req.file.filename}` : oldTx.receipt_image;
    const txDate = typeof transaction_date === 'string' ? transaction_date.replace('T', ' ') : transaction_date;

    await conn.beginTransaction();

    // 1. Rollback old balance effect
    await adjustBalances(conn, oldTx, true);

    // 2. Update record
    await conn.query(
      `UPDATE transactions SET type = ?, amount = ?, category_id = ?, wallet_id = ?, to_wallet_id = ?, transaction_date = ?, note = ?, receipt_image = ?
       WHERE id = ? AND user_id = ?`,
      [
        type,
        numAmount,
        type === 'transfer' ? null : Number(category_id),
        Number(wallet_id),
        type === 'transfer' ? Number(to_wallet_id) : null,
        txDate,
        note,
        receiptPath,
        req.params.id,
        req.user.id
      ]
    );

    // 3. Apply new balance effect
    await adjustBalances(conn, {
      user_id: req.user.id,
      type,
      amount: numAmount,
      wallet_id: Number(wallet_id),
      to_wallet_id: to_wallet_id ? Number(to_wallet_id) : null
    }, false);

    await conn.commit();
    res.json({ message: 'Cập nhật giao dịch thành công và đã đồng bộ số dư ví.' });
  } catch (err) {
    await conn.rollback();
    console.error('Update tx error:', err);
    res.status(500).json({ message: 'Lỗi cập nhật giao dịch.' });
  } finally {
    conn.release();
  }
});

// SR-3.4: Delete transaction (rollback balance)
router.delete('/:id', async (req, res) => {
  const conn = await pool.getConnection();
  try {
    const [rows] = await conn.query('SELECT * FROM transactions WHERE id = ? AND user_id = ?', [req.params.id, req.user.id]);
    if (rows.length === 0) {
      return res.status(404).json({ message: 'Không tìm thấy giao dịch.' });
    }
    const tx = rows[0];

    await conn.beginTransaction();
    await adjustBalances(conn, tx, true);
    await conn.query('DELETE FROM transactions WHERE id = ? AND user_id = ?', [req.params.id, req.user.id]);
    await conn.commit();

    res.json({ message: 'Đã xóa giao dịch và khôi phục số dư ví.' });
  } catch (err) {
    await conn.rollback();
    res.status(500).json({ message: 'Lỗi xóa giao dịch.' });
  } finally {
    conn.release();
  }
});

module.exports = router;
