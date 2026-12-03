const fs = require('fs');
const path = require('path');
const mysql = require('mysql2/promise');
const bcrypt = require('bcryptjs');
require('dotenv').config({ path: path.resolve(__dirname, '../../.env') });

async function initAndSeed() {
  const connection = await mysql.createConnection({
    host: process.env.DB_HOST || '127.0.0.1',
    port: Number(process.env.DB_PORT) || 3306,
    user: process.env.DB_USER || 'root',
    password: process.env.DB_PASS || '',
    multipleStatements: true
  });

  try {
    const schemaPath = path.resolve(__dirname, '../../../database/schema.sql');
    const schemaSql = fs.readFileSync(schemaPath, 'utf8');
    await connection.query(schemaSql);
    await connection.query(`USE ${process.env.DB_NAME || 'expense_manager'}`);

    // 1. Seed Master Categories
    const masterCategories = [
      // Expense
      ['Ăn uống', 'expense', 'fa-utensils', '#ef4444'],
      ['Di chuyển', 'expense', 'fa-motorcycle', '#f97316'],
      ['Nhà cửa & Hóa đơn', 'expense', 'fa-house', '#eab308'],
      ['Mua sắm', 'expense', 'fa-bag-shopping', '#ec4899'],
      ['Giải trí', 'expense', 'fa-gamepad', '#8b5cf6'],
      ['Sức khỏe', 'expense', 'fa-heart-pulse', '#06b6d4'],
      ['Giáo dục', 'expense', 'fa-graduation-cap', '#3b82f6'],
      ['Chi phí khác', 'expense', 'fa-ellipsis', '#64748b'],
      // Income
      ['Lương', 'income', 'fa-money-bill-wave', '#10b981'],
      ['Thưởng', 'income', 'fa-gift', '#14b8a6'],
      ['Đầu tư', 'income', 'fa-chart-line', '#0ea5e9'],
      ['Phụ cấp', 'income', 'fa-hand-holding-dollar', '#22c55e'],
      ['Thu nhập khác', 'income', 'fa-coins', '#84cc16']
    ];

    for (const [name, type, icon, color] of masterCategories) {
      await connection.query(
        'INSERT IGNORE INTO master_categories (name, type, icon, color, is_active) VALUES (?, ?, ?, ?, 1)',
        [name, type, icon, color]
      );
    }

    // 2. Seed Financial Articles (SR-1.1: up to 6 featured)
    const [artCount] = await connection.query('SELECT COUNT(*) AS cnt FROM articles');
    if (artCount[0].cnt === 0) {
      const articles = [
        [
          'Quy tắc 50/30/20: Cách phân bổ thu nhập hiệu quả cho người trẻ',
          'Chia thu nhập thành 50% nhu cầu thiết yếu, 30% sở thích cá nhân và 20% tiết kiệm/đầu tư giúp bạn không bao giờ cháy túi cuối tháng.',
          'Quy tắc 50/30/20 là phương pháp quản lý ngân sách kinh điển được Elizabeth Warren phổ biến. 50% dành cho ăn uống, nhà ở, đi lại; 30% cho giải trí, mua sắm; 20% bắt buộc trích lập quỹ dự phòng và đầu tư dài hạn.',
          'Ngân sách',
          1540
        ],
        [
          'Cách lập quỹ dự phòng khẩn cấp trong 6 tháng',
          'Quỹ dự phòng tương đương 3–6 tháng chi phí sinh hoạt giúp bạn vững vàng trước mọi biến cố bất ngờ.',
          'Hãy bắt đầu bằng việc tính tổng chi phí tối thiểu mỗi tháng, mở một ví riêng biệt và trích tự động 10% thu nhập ngay khi nhận lương.',
          'Tiết kiệm',
          1280
        ],
        [
          '5 sai lầm phổ biến khiến sinh viên luôn "thâm hụt ngân sách"',
          'Không ghi chép chi tiêu nhỏ lẻ, mua sắm theo cảm xúc và thiếu hạn mức từng danh mục là nguyên nhân chính.',
          'Một ly trà sữa 40.000đ mỗi ngày tương đương 1.200.000đ mỗi tháng. Hãy ghi chép mọi giao dịch dù nhỏ nhất để nhận diện "lỗ hổng" tài chính của bạn.',
          'Chi tiêu thông minh',
          1120
        ],
        [
          'Phân biệt nhu cầu (Needs) và mong muốn (Wants) khi mua sắm',
          'Trước khi quẹt thẻ, hãy tự hỏi: Món đồ này có thực sự cần thiết trong 30 ngày tới không?',
          'Áp dụng quy tắc chờ 48 giờ trước khi mua các món đồ không thiết yếu sẽ giúp bạn cắt giảm tới 35% chi tiêu bốc đồng mỗi tháng.',
          'Tâm lý tài chính',
          980
        ],
        [
          'Theo dõi dòng tiền đa ví: Tiền mặt, Ngân hàng và Ví điện tử',
          'Quản lý tập trung nhiều nguồn tiền giúp bạn nắm chính xác tổng tài sản ròng tại mọi thời điểm.',
          'Khi rút tiền ATM hoặc nạp tiền ví điện tử, hãy dùng tính năng Chuyển khoản nội bộ để tránh tính nhầm thành thu nhập hay chi tiêu.',
          'Hướng dẫn',
          875
        ],
        [
          'Đọc hiểu báo cáo Cash Flow để tối ưu hóa khả năng tích lũy',
          'So sánh biểu đồ Thu - Chi hàng tháng giúp bạn phát hiện xu hướng chi tiêu bất thường và điều chỉnh kịp thời.',
          'Mục tiêu lý tưởng là duy trì số dư ròng (Tổng Thu - Tổng Chi) luôn dương và tăng dần tỷ lệ tiết kiệm qua từng quý.',
          'Báo cáo',
          760
        ]
      ];
      for (const [title, summary, content, tag, views] of articles) {
        await connection.query(
          'INSERT INTO articles (title, summary, content, category_tag, views, is_featured) VALUES (?, ?, ?, ?, ?, 1)',
          [title, summary, content, tag, views]
        );
      }
    }

    // 3. Seed System Announcements
    const [annCount] = await connection.query('SELECT COUNT(*) AS cnt FROM announcements');
    if (annCount[0].cnt === 0) {
      await connection.query(
        'INSERT INTO announcements (title, content) VALUES (?, ?), (?, ?)',
        [
          'Ra mắt hệ thống Quản lý chi tiêu v1.0 - Quản lý chi tiêu thông minh',
          'Hệ thống hỗ trợ đa ví, cảnh báo vượt ngân sách theo 3 ngưỡng màu (Xanh/Vàng/Đỏ) và xuất báo cáo Excel/CSV.',
          'Cập nhật tính năng bảo mật mới',
          'Hỗ trợ băm mật khẩu chuẩn bcrypt và cô lập dữ liệu tuyệt đối cho từng tài khoản cá nhân.'
        ]
      );
    }

    // 4. Seed Demo Admin & Demo User
    const [adminRows] = await connection.query('SELECT id FROM users WHERE email = ?', ['admin@fintrack.vn']);
    if (adminRows.length === 0) {
      const adminHash = await bcrypt.hash('Admin@123', 10);
      await connection.query(
        'INSERT INTO users (email, password_hash, full_name, phone, gender, currency, role, is_verified, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 1, 1)',
        ['admin@fintrack.vn', adminHash, 'Quản trị viên Hệ thống', '0900000001', 'other', 'VND', 'admin']
      );
    }

    const [userRows] = await connection.query('SELECT id FROM users WHERE email = ?', ['user@fintrack.vn']);
    if (userRows.length === 0) {
      const userHash = await bcrypt.hash('User@123', 10);
      const [res] = await connection.query(
        'INSERT INTO users (email, password_hash, full_name, phone, gender, currency, role, is_verified, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 1, 1)',
        ['user@fintrack.vn', userHash, 'Nguyễn Minh Anh', '0912345678', 'female', 'VND', 'user']
      );
      const userId = res.insertId;

      // Clone master_categories to demo user
      await connection.query(
        'INSERT INTO categories (user_id, name, type, icon, color, is_active) SELECT ?, name, type, icon, color, 1 FROM master_categories WHERE is_active = 1',
        [userId]
      );

      // Create demo wallets
      const [w1] = await connection.query(
        'INSERT INTO wallets (user_id, name, type, icon, color, initial_balance, balance) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [userId, 'Tiền mặt', 'cash', 'fa-money-bill', '#10b981', 2500000, 2500000]
      );
      const [w2] = await connection.query(
        'INSERT INTO wallets (user_id, name, type, icon, color, initial_balance, balance) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [userId, 'Tài khoản Vietcombank', 'bank', 'fa-building-columns', '#0ea5e9', 15000000, 15000000]
      );
      const cashId = w1.insertId;
      const bankId = w2.insertId;

      // Fetch user categories
      const [cats] = await connection.query('SELECT id, name, type FROM categories WHERE user_id = ?', [userId]);
      const catMap = {};
      cats.forEach(c => { catMap[c.name] = c.id; });

      // Add sample transactions in current month & adjust balances
      const now = new Date();
      const ym = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
      const sampleTx = [
        ['income', 18000000, catMap['Lương'], bankId, null, `${ym}-01 09:00:00`, 'Lương tháng hiện tại'],
        ['expense', 4500000, catMap['Nhà cửa & Hóa đơn'], bankId, null, `${ym}-02 10:30:00`, 'Tiền thuê phòng & điện nước'],
        ['expense', 1850000, catMap['Ăn uống'], cashId, null, `${ym}-03 12:15:00`, 'Đi chợ và ăn uống tuần 1'],
        ['expense', 650000, catMap['Di chuyển'], cashId, null, `${ym}-04 18:00:00`, 'Đổ xăng và gửi xe'],
        ['expense', 1200000, catMap['Mua sắm'], bankId, null, `${ym}-05 20:00:00`, 'Mua đồ dùng cá nhân'],
        ['transfer', 2000000, null, bankId, cashId, `${ym}-06 08:45:00`, 'Rút tiền mặt từ ATM']
      ];

      for (const [type, amount, catId, wId, toWId, dt, note] of sampleTx) {
        await connection.query(
          'INSERT INTO transactions (user_id, type, amount, category_id, wallet_id, to_wallet_id, transaction_date, note) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
          [userId, type, amount, catId, wId, toWId, dt, note]
        );
        if (type === 'income') {
          await connection.query('UPDATE wallets SET balance = balance + ? WHERE id = ?', [amount, wId]);
        } else if (type === 'expense') {
          await connection.query('UPDATE wallets SET balance = balance - ? WHERE id = ?', [amount, wId]);
        } else if (type === 'transfer') {
          await connection.query('UPDATE wallets SET balance = balance - ? WHERE id = ?', [amount, wId]);
          await connection.query('UPDATE wallets SET balance = balance + ? WHERE id = ?', [amount, toWId]);
        }
      }

      // Add sample budgets
      await connection.query(
        'INSERT INTO budgets (user_id, name, category_id, amount_limit, period) VALUES (?, ?, ?, ?, ?), (?, ?, ?, ?, ?)',
        [
          userId, 'Ngân sách Ăn uống tháng', catMap['Ăn uống'], 2500000, 'monthly',
          userId, 'Ngân sách Mua sắm tháng', catMap['Mua sắm'], 1300000, 'monthly'
        ]
      );
    }

    console.log('Database initialized and seeded successfully.');
  } finally {
    await connection.end();
  }
}

if (require.main === module) {
  initAndSeed()
    .then(() => process.exit(0))
    .catch((err) => {
      console.error('Seed error:', err);
      process.exit(1);
    });
}

module.exports = initAndSeed;
