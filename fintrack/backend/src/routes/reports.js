const express = require('express');
const ExcelJS = require('exceljs');
const pool = require('../config/db');
const { authenticate, requireUser } = require('../middleware/auth');

const router = express.Router();
router.use(authenticate, requireUser);

function resolveDateRange(range, startDate, endDate) {
  const now = new Date();
  let start, end;

  if (range === 'this_week') {
    const day = now.getDay();
    const diff = now.getDate() - day + (day === 0 ? -6 : 1);
    start = new Date(now.getFullYear(), now.getMonth(), diff, 0, 0, 0);
    end = new Date(start.getTime() + 7 * 24 * 60 * 60 * 1000 - 1);
  } else if (range === 'last_month') {
    start = new Date(now.getFullYear(), now.getMonth() - 1, 1, 0, 0, 0);
    end = new Date(now.getFullYear(), now.getMonth(), 0, 23, 59, 59);
  } else if (range === 'this_year') {
    start = new Date(now.getFullYear(), 0, 1, 0, 0, 0);
    end = new Date(now.getFullYear(), 11, 31, 23, 59, 59);
  } else if (range === 'custom' && startDate && endDate) {
    start = new Date(`${startDate}T00:00:00`);
    end = new Date(`${endDate}T23:59:59`);
  } else {
    // Default: this_month
    start = new Date(now.getFullYear(), now.getMonth(), 1, 0, 0, 0);
    end = new Date(now.getFullYear(), now.getMonth() + 1, 0, 23, 59, 59);
  }
  return { start, end };
}

// SR-5.4 & SR-5.5: Cash flow + Category breakdown + Dashboard summary
router.get('/summary', async (req, res) => {
  try {
    const { range = 'this_month', startDate, endDate, breakdownType = 'expense' } = req.query;
    const { start, end } = resolveDateRange(range, startDate, endDate);

    // 1. Totals (Income, Expense, Net)
    const [totalsRows] = await pool.query(
      `SELECT
         COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS totalIncome,
         COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS totalExpense
       FROM transactions
       WHERE user_id = ? AND transaction_date BETWEEN ? AND ?`,
      [req.user.id, start, end]
    );
    const totalIncome = Number(totalsRows[0].totalIncome);
    const totalExpense = Number(totalsRows[0].totalExpense);
    const netBalance = totalIncome - totalExpense;

    // 2. Cash flow time-series (group by month if this_year, else by date)
    const groupExpr = range === 'this_year'
      ? "DATE_FORMAT(transaction_date, '%Y-%m')"
      : "DATE_FORMAT(transaction_date, '%Y-%m-%d')";

    const [seriesRows] = await pool.query(
      `SELECT ${groupExpr} AS period_label,
              COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS income,
              COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS expense
       FROM transactions
       WHERE user_id = ? AND transaction_date BETWEEN ? AND ? AND type IN ('income', 'expense')
       GROUP BY period_label
       ORDER BY period_label ASC`,
      [req.user.id, start, end]
    );

    // 3. SR-5.5: Category structure breakdown (sorted descending)
    const targetType = breakdownType === 'income' ? 'income' : 'expense';
    const [catRows] = await pool.query(
      `SELECT c.id AS category_id, c.name, c.icon, c.color,
              COALESCE(SUM(t.amount), 0) AS total
       FROM transactions t
       JOIN categories c ON t.category_id = c.id
       WHERE t.user_id = ? AND t.type = ? AND t.transaction_date BETWEEN ? AND ?
       GROUP BY c.id, c.name, c.icon, c.color
       ORDER BY total DESC`,
      [req.user.id, targetType, start, end]
    );

    const breakdownSum = catRows.reduce((s, r) => s + Number(r.total), 0);
    const breakdown = catRows.map(r => ({
      ...r,
      total: Number(r.total),
      percentage: breakdownSum > 0 ? Math.round((Number(r.total) / breakdownSum) * 1000) / 10 : 0
    }));

    res.json({
      range,
      start,
      end,
      totalIncome,
      totalExpense,
      netBalance,
      cashFlow: seriesRows,
      breakdown
    });
  } catch (err) {
    console.error('Reports summary error:', err);
    res.status(500).json({ message: 'Không thể tải báo cáo thống kê.' });
  }
});

// SR-5.6: Export Excel (.xlsx) or CSV (.csv)
router.get('/export', async (req, res) => {
  try {
    const { range = 'this_month', startDate, endDate, format = 'xlsx' } = req.query;
    const { start, end } = resolveDateRange(range, startDate, endDate);

    const [rows] = await pool.query(
      `SELECT t.transaction_date, t.type, COALESCE(c.name, 'Chuyển khoản nội bộ') AS category_name,
              t.amount, t.note, w.name AS wallet_name, tw.name AS to_wallet_name
       FROM transactions t
       LEFT JOIN categories c ON t.category_id = c.id
       LEFT JOIN wallets w ON t.wallet_id = w.id
       LEFT JOIN wallets tw ON t.to_wallet_id = tw.id
       WHERE t.user_id = ? AND t.transaction_date BETWEEN ? AND ?
       ORDER BY t.transaction_date DESC`,
      [req.user.id, start, end]
    );

    const typeLabels = { income: 'Khoản Thu', expense: 'Khoản Chi', transfer: 'Chuyển khoản' };

    if (format === 'csv') {
      const header = ['Ngày tháng', 'Loại giao dịch', 'Danh mục', 'Số tiền', 'Ghi chú', 'Ví sử dụng'];
      const lines = [header.join(',')];
      for (const r of rows) {
        const dt = new Date(r.transaction_date).toLocaleString('vi-VN');
        const walletLabel = r.type === 'transfer' ? `${r.wallet_name} -> ${r.to_wallet_name}` : r.wallet_name;
        const cols = [
          `"${dt}"`,
          `"${typeLabels[r.type] || r.type}"`,
          `"${(r.category_name || '').replace(/"/g, '""')}"`,
          r.amount,
          `"${(r.note || '').replace(/"/g, '""')}"`,
          `"${(walletLabel || '').replace(/"/g, '""')}"`
        ];
        lines.push(cols.join(','));
      }
      const csvContent = '\uFEFF' + lines.join('\r\n'); // UTF-8 BOM for Excel Vietnamese display
      res.setHeader('Content-Type', 'text/csv; charset=utf-8');
      res.setHeader('Content-Disposition', 'attachment; filename="bao_cao_chi_tieu.csv"');
      return res.send(csvContent);
    }

    // Default: XLSX
    const workbook = new ExcelJS.Workbook();
    const sheet = workbook.addWorksheet('Báo cáo giao dịch');
    sheet.columns = [
      { header: 'Ngày tháng', key: 'date', width: 22 },
      { header: 'Loại giao dịch', key: 'type', width: 16 },
      { header: 'Danh mục', key: 'category', width: 24 },
      { header: 'Số tiền', key: 'amount', width: 18 },
      { header: 'Ghi chú', key: 'note', width: 35 },
      { header: 'Ví sử dụng', key: 'wallet', width: 26 }
    ];

    sheet.getRow(1).font = { bold: true };
    for (const r of rows) {
      const walletLabel = r.type === 'transfer' ? `${r.wallet_name} -> ${r.to_wallet_name}` : r.wallet_name;
      sheet.addRow({
        date: new Date(r.transaction_date).toLocaleString('vi-VN'),
        type: typeLabels[r.type] || r.type,
        category: r.category_name,
        amount: Number(r.amount),
        note: r.note || '',
        wallet: walletLabel || ''
      });
    }

    res.setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    res.setHeader('Content-Disposition', 'attachment; filename="bao_cao_chi_tieu.xlsx"');
    await workbook.xlsx.write(res);
    res.end();
  } catch (err) {
    console.error('Export error:', err);
    res.status(500).json({ message: 'Lỗi xuất dữ liệu báo cáo.' });
  }
});

module.exports = router;
