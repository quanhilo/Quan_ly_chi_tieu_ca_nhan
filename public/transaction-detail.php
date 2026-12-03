<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Common/OwnershipGuard.php';
require_once __DIR__ . '/../src/Common/StorageService.php';
require_once __DIR__ . '/../src/budget.php';
require_once __DIR__ . '/../src/transaction.php';

$sessionUser = $_SESSION['user'] ?? null;
$userId = is_array($sessionUser) ? (int)($sessionUser['user_id'] ?? 0) : 0;

if ($userId <= 0 && PHP_SAPI !== 'cli') {
    header('Location: login.php');
    exit;
}

$txId = (int)($_GET['id'] ?? $_POST['transaction_id'] ?? 0);
$tx = null;
$feedback = '';

if ($userId > 0) {
    try {
        $db = Database::getConnection();
        $budgetService      = new BudgetService($db);
        $transactionService = new TransactionService($db, $budgetService);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';
            if ($action === 'update' && $txId > 0) {
                $transactionService->update($userId, $txId, [
                    'amount' => (float)($_POST['amount'] ?? 0),
                    'note'   => trim((string)($_POST['note'] ?? '')),
                ]);
                header('Location: transaction-detail.php?id=' . $txId);
                exit;
            } elseif ($action === 'delete' && $txId > 0) {
                $transactionService->delete($userId, $txId);
                header('Location: history.php');
                exit;
            }
        }

        if ($txId > 0) {
            $tx = $transactionService->getDetail($userId, $txId);
        }
    } catch (Throwable $e) {
        $feedback = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Chi tiết giao dịch - Quản lý chi tiêu cá nhân</title>
  <link rel="stylesheet" href="css/transaction-detail.css" />
</head>
<body class="detail-body">
  <div class="app-layout">
    <!-- Sidebar trái -->
    <aside class="sidebar">
      <div class="sidebar-top">
        <div class="brand-title">Quản lý chi tiêu<br />cá nhân</div>

        <nav class="sidebar-nav" aria-label="Điều hướng chính">
          <a href="dashboard.php" class="nav-item">
            <span class="nav-icon" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="4" width="18" height="16" rx="2" />
                <line x1="3" y1="10" x2="21" y2="10" />
                <line x1="9" y1="10" x2="9" y2="20" />
              </svg>
            </span>
            <span>Bảng điều khiển</span>
          </a>

          <a href="history.php" class="nav-item active">
            <span class="nav-icon" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="9" />
                <polyline points="12 7 12 12 15 14" />
              </svg>
            </span>
            <span>Lịch sử giao dịch</span>
          </a>

          <a href="wallets.php" class="nav-item" data-nav="wallets">
            <span class="nav-icon" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="5" width="18" height="14" rx="2" />
                <line x1="3" y1="10" x2="21" y2="10" />
              </svg>
            </span>
            <span>Quản lý ví<br />nguồn tiền</span>
          </a>

          <a href="categories.php" class="nav-item">
            <span class="nav-icon" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7z" />
              </svg>
            </span>
            <span>Quản lý danh mục</span>
          </a>

          <a href="budgets.php" class="nav-item">
            <span class="nav-icon s-icon" aria-hidden="true">S</span>
            <span>Ngân sách</span>
          </a>

          <a href="reports.php" class="nav-item">
            <span class="nav-icon" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="4" y1="4" x2="4" y2="20" />
                <line x1="4" y1="20" x2="20" y2="20" />
                <line x1="9" y1="10" x2="9" y2="17" />
                <line x1="14" y1="7" x2="14" y2="17" />
                <line x1="19" y1="12" x2="19" y2="17" />
              </svg>
            </span>
            <span>Báo cáo</span>
          </a>
        </nav>
      </div>

      <div class="sidebar-bottom">
        <a href="profile.php?logout=1" class="nav-item logout-item" id="logoutLink">
          <span class="nav-icon" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M10 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h5" />
              <polyline points="15 16 20 12 15 8" />
              <line x1="20" y1="12" x2="9" y2="12" />
            </svg>
          </span>
          <span>Đăng xuất</span>
        </a>
      </div>
    </aside>

    <!-- Khung nội dung phải -->
    <div class="main-wrapper">
      <div class="top-breadcrumb-bar">
        <a href="history.php" class="back-link">&lt; Quay lại lịch sử giao dịch</a>
      </div>

      <main class="detail-content">
        <?php if ($feedback !== ''): ?>
          <p style="color:#dc2626;font-size:14px;margin-bottom:16px;"><?= htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8') ?></p>
        <?php elseif (!$tx): ?>
          <p style="color:#4b5563;font-size:14px;">Vui lòng chọn một giao dịch từ trang Lịch sử giao dịch để xem chi tiết.</p>
        <?php else: ?>
          <?php
            $isIncome = ($tx['type'] ?? '') === 'Thu';
            $sign = $isIncome ? '+' : (($tx['type'] ?? '') === 'Chi' ? '-' : '');
            $walletDisplay = $isIncome
              ? ($tx['target_wallet_name'] ?? '')
              : (($tx['type'] ?? '') === 'Chi'
                  ? ($tx['source_wallet_name'] ?? '')
                  : (($tx['source_wallet_name'] ?? '') . ' → ' . ($tx['target_wallet_name'] ?? '')));
          ?>
          <header class="detail-header">
            <div>
              <h1>Chi tiết giao dịch</h1>
              <p class="tx-code" id="txCode">Mã giao dịch: <?= htmlspecialchars((string)$tx['transaction_code'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>

            <div class="header-btns">
              <button type="button" class="btn-edit" id="editTxBtn">Chỉnh sửa</button>
              <form id="deleteTxForm" method="POST" action="transaction-detail.php?id=<?= (int)$tx['transaction_id'] ?>" style="display:inline;">
                <input type="hidden" name="action" value="delete" />
                <input type="hidden" name="transaction_id" value="<?= (int)$tx['transaction_id'] ?>" />
                <button type="submit" class="btn-delete" id="deleteTxBtn">Xoá giao dịch</button>
              </form>
            </div>
          </header>

          <section class="detail-card">
            <!-- Cột thông tin trái -->
            <div class="info-col">
              <div class="summary-row">
                <div class="summary-left">
                  <span class="cat-circle" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#6b7280" stroke-width="1.7">
                      <circle cx="12" cy="12" r="6" />
                      <line x1="4" y1="7" x2="4" y2="17" />
                      <line x1="20" y1="7" x2="20" y2="17" />
                    </svg>
                  </span>
                  <div>
                    <div class="summary-type" id="summaryType"><?= htmlspecialchars((string)$tx['type'], ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="summary-cat" id="summaryCat"><?= htmlspecialchars((string)$tx['category_name'], ENT_QUOTES, 'UTF-8') ?></div>
                  </div>
                </div>
                <div class="summary-amount <?= $isIncome ? 'income' : '' ?>" id="summaryAmount">
                  <?= $sign . number_format((float)$tx['amount'], 0, ',', '.') ?> đ
                </div>
              </div>

              <hr class="divider" />

              <!-- 2 hàng 2 cột -->
              <div class="meta-two-cols">
                <div class="meta-block">
                  <div class="meta-label">Loại giao dịch</div>
                  <div class="meta-val" id="metaKind"><?= htmlspecialchars((string)$tx['type'], ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="meta-block">
                  <div class="meta-label">Danh mục</div>
                  <div class="meta-val" id="metaCategory"><?= htmlspecialchars((string)$tx['category_name'], ENT_QUOTES, 'UTF-8') ?></div>
                </div>

                <div class="meta-block">
                  <div class="meta-label">Số tiền</div>
                  <div class="meta-val" id="metaAmount"><?= number_format((float)$tx['amount'], 0, ',', '.') ?> đ</div>
                </div>
                <div class="meta-block">
                  <div class="meta-label">Ví nguồn</div>
                  <div class="meta-val" id="metaWallet"><?= htmlspecialchars((string)$walletDisplay, ENT_QUOTES, 'UTF-8') ?></div>
                </div>
              </div>

              <!-- 2 hàng nằm ngang -->
              <div class="meta-inline-row">
                <span class="meta-label">Thời gian</span>
                <span class="meta-val-center" id="metaTime"><?= htmlspecialchars((string)$tx['transaction_date'], ENT_QUOTES, 'UTF-8') ?></span>
              </div>

              <div class="meta-inline-row note-row">
                <span class="meta-label">Ghi chú</span>
                <span class="meta-val-center" id="metaNote"><?= htmlspecialchars((string)($tx['note'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
              </div>

              <hr class="divider bottom-divider" />

              <footer class="owner-note">
                <div class="owner-title" id="ownerTitle">
                  Chi tiết giao dịch của <?= htmlspecialchars((string)($sessionUser['full_name'] ?? 'bạn'), ENT_QUOTES, 'UTF-8') ?>
                </div>
                <div class="owner-sub">Chỉ có bạn mới có quyền xem thông tin này</div>
              </footer>
            </div>

            <div class="vertical-divider" aria-hidden="true"></div>

            <!-- Cột hình ảnh đính kèm phải -->
            <aside class="attachment-col">
              <h2 class="attachment-heading">Hình ảnh đính kèm</h2>

              <div class="attachment-box">
                <div class="attachment-caption">Ảnh hoá đơn/chứng từ</div>

                <div class="receipt-preview">
                  <?php if (!empty($tx['image_url'])): ?>
                    <img src="<?= htmlspecialchars(ltrim((string)$tx['image_url'], '/'), ENT_QUOTES, 'UTF-8') ?>" alt="Ảnh hóa đơn" />
                  <?php else: ?>
                    <div class="receipt-title">HOÁ ĐƠN BÁN LẺ</div>
                    <div class="receipt-sub">Bill receipt</div>
                    <div class="receipt-price" id="receiptAmount"><?= number_format((float)$tx['amount'], 0, ',', '.') ?> đ</div>
                    <div class="receipt-img-icon" aria-hidden="true">
                      <svg width="30" height="24" viewBox="0 0 28 22" fill="#f3f4f6" stroke="#4b5563" stroke-width="1.5">
                        <rect x="1.5" y="1.5" width="25" height="19" rx="2.5" />
                        <circle cx="9" cy="7.5" r="2" fill="#6b7280" stroke="none" />
                        <path d="M3 18l6.5-6 4.5 4 4-4.5L25 18H3z" fill="#6b7280" stroke="none" />
                      </svg>
                    </div>
                  <?php endif; ?>
                </div>
              </div>
            </aside>
          </section>
        <?php endif; ?>
      </main>
    </div>
  </div>

  <?php if ($tx): ?>
    <!-- Modal chỉnh sửa -->
    <div class="modal-backdrop" id="editModal" hidden>
      <div class="modal-card">
        <div class="modal-head">
          <h3>Chỉnh sửa giao dịch</h3>
          <button type="button" class="modal-close" id="closeEditModal" aria-label="Đóng">✕</button>
        </div>
        <form id="editTxForm" method="POST" action="transaction-detail.php?id=<?= (int)$tx['transaction_id'] ?>">
          <input type="hidden" name="action" value="update" />
          <input type="hidden" name="transaction_id" value="<?= (int)$tx['transaction_id'] ?>" />
          <div class="modal-field">
            <label for="editAmountInput">Số tiền (đ)</label>
            <input type="number" id="editAmountInput" name="amount" value="<?= htmlspecialchars((string)$tx['amount'], ENT_QUOTES, 'UTF-8') ?>" min="1" step="0.01" required />
          </div>
          <div class="modal-field">
            <label for="editNoteInput">Ghi chú</label>
            <input type="text" id="editNoteInput" name="note" value="<?= htmlspecialchars((string)($tx['note'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" />
          </div>
          <div class="modal-actions">
            <button type="submit" class="btn-delete">Lưu thay đổi</button>
          </div>
        </form>
      </div>
    </div>
  <?php endif; ?>

  <script src="js/transaction-detail.js"></script>
</body>
</html>
