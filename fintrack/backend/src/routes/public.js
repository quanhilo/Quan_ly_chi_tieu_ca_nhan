const express = require('express');
const pool = require('../config/db');
const router = express.Router();

// SR-1.1: Homepage dynamic data (up to 6 featured articles + latest announcements)
router.get('/home', async (req, res) => {
  try {
    const [articles] = await pool.query(
      'SELECT id, title, summary, content, category_tag, views, created_at FROM articles WHERE is_featured = 1 ORDER BY views DESC, created_at DESC LIMIT 6'
    );
    const [announcements] = await pool.query(
      'SELECT id, title, content, created_at FROM announcements ORDER BY created_at DESC LIMIT 5'
    );
    res.json({ articles, announcements });
  } catch (err) {
    console.error('Public home error:', err);
    res.status(500).json({ message: 'Không thể tải dữ liệu trang chủ.' });
  }
});

// Article detail + increment views
router.get('/articles/:id', async (req, res) => {
  try {
    await pool.query('UPDATE articles SET views = views + 1 WHERE id = ?', [req.params.id]);
    const [rows] = await pool.query('SELECT * FROM articles WHERE id = ?', [req.params.id]);
    if (rows.length === 0) {
      return res.status(404).json({ message: 'Không tìm thấy bài viết.' });
    }
    res.json({ article: rows[0] });
  } catch (err) {
    res.status(500).json({ message: 'Lỗi tải bài viết.' });
  }
});

module.exports = router;
