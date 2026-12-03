(function () {
  const articlesGrid = document.getElementById('articlesGrid');
  const noticeList = document.getElementById('noticeList');
  const modal = document.getElementById('articleModal');
  const modalTitle = document.getElementById('articleModalTitle');
  const modalBody = document.getElementById('articleModalBody');
  const closeModalBtn = document.getElementById('closeArticleModal');

  function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text ?? '';
    return div.innerHTML;
  }

  function openModal(title, body) {
    modalTitle.textContent = title || 'Bài viết';
    modalBody.textContent = body || 'Nội dung đang được cập nhật.';
    modal.hidden = false;
  }

  function closeModal() {
    modal.hidden = true;
  }

  closeModalBtn?.addEventListener('click', closeModal);
  modal?.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && modal && !modal.hidden) closeModal();
  });

  function bindStaticArticleClicks() {
    articlesGrid?.querySelectorAll('.article-card').forEach((card) => {
      card.addEventListener('click', () => {
        const title = card.dataset.title || card.querySelector('h3')?.textContent || 'Bài viết';
        const body = card.dataset.body || 'Nội dung bài viết đang được cập nhật.';
        openModal(title, body);
      });
    });
  }

  async function loadLandingData() {
    bindStaticArticleClicks();
    try {
      const res = await fetch('api/public/landing');
      if (!res.ok) return;
      const json = await res.json();
      if (!json?.success || !json.data) return;

      const { featured_articles, latest_announcements } = json.data;

      if (Array.isArray(featured_articles) && featured_articles.length > 0 && articlesGrid) {
        articlesGrid.innerHTML = featured_articles
          .map(
            (art, idx) => `
            <article class="article-card" data-article-id="${Number(art.article_id)}">
              <div class="thumb-placeholder" aria-hidden="true">
                <svg width="30" height="24" viewBox="0 0 28 22" fill="none" stroke="#111827" stroke-width="2">
                  <rect x="2" y="2" width="24" height="18" rx="2" />
                  <circle cx="9" cy="8" r="2" />
                  <path d="M3 18l6-5 4 3.5 4.5-5L25 18" />
                </svg>
              </div>
              <h3>${idx + 1}. ${escapeHtml(art.title)}</h3>
              <span class="view-count">${Number(art.views || 0)} lượt xem</span>
            </article>
          `
          )
          .join('');

        articlesGrid.querySelectorAll('.article-card[data-article-id]').forEach((card) => {
          card.addEventListener('click', async () => {
            const id = card.getAttribute('data-article-id');
            try {
              const detailRes = await fetch(`api/public/articles/${id}`);
              const detailJson = await detailRes.json();
              if (detailJson?.success && detailJson.data) {
                openModal(detailJson.data.title, detailJson.data.content || detailJson.data.summary);
                const viewEl = card.querySelector('.view-count');
                if (viewEl && detailJson.data.views !== undefined) {
                  viewEl.textContent = `${Number(detailJson.data.views)} lượt xem`;
                }
              }
            } catch {
              openModal('Thông báo', 'Không thể tải nội dung bài viết lúc này.');
            }
          });
        });
      }

      if (Array.isArray(latest_announcements) && latest_announcements.length > 0 && noticeList) {
        noticeList.innerHTML = latest_announcements
          .map((item) => {
            const dateStr = item.created_at ? new Date(item.created_at).toLocaleDateString('vi-VN') : '';
            return `
              <li>
                <span class="notice-arrow" aria-hidden="true">→</span>
                <span><strong>${escapeHtml(item.title)}</strong>${dateStr ? ` (${escapeHtml(dateStr)})` : ''}<br />${escapeHtml(item.content)}</span>
              </li>
            `;
          })
          .join('');
      }
    } catch {
      // Giữ nguyên dữ liệu mẫu tĩnh nếu chưa kết nối được DB
    }
  }

  loadLandingData();
})();
