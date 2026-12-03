<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Common/OwnershipGuard.php';
require_once __DIR__ . '/../src/Common/StorageService.php';
require_once __DIR__ . '/../src/budget.php';
require_once __DIR__ . '/../src/wallet.php';
require_once __DIR__ . '/../src/transaction.php';

$sessionUser = $_SESSION['user'] ?? null;
$userId = is_array($sessionUser) ? (int)($sessionUser['user_id'] ?? 0) : 0;

if ($userId <= 0 && PHP_SAPI !== 'cli') {
    header('Location: login.php');
    exit;
}

$totalBalance = 0.0;
$wallets = [];
$feedback = '';

if ($userId > 0) {
    try {
        $db = Database::getConnection();
        $walletService = new WalletService($db);
        $budgetService = new BudgetService($db);
        $transactionService = new TransactionService($db, $budgetService);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';
            if ($action === 'create') {
                $walletService->create($userId, [
                    'name'            => trim((string)($_POST['name'] ?? '')),
                    'initial_balance' => (float)($_POST['balance'] ?? 0),
                ]);
                header('Location: wallets.php');
                exit;
            } elseif ($action === 'update') {
                $walletId = (int)($_POST['wallet_id'] ?? 0);
                $walletService->update($userId, $walletId, [
                    'name'            => trim((string)($_POST['name'] ?? '')),
                    'current_balance' => (float)($_POST['balance'] ?? 0),
                ]);
                header('Location: wallets.php');
                exit;
            } elseif ($action === 'delete') {
                $walletId = (int)($_POST['wallet_id'] ?? 0);
                try {
                    $walletService->deleteOrHide($userId, $walletId, 'DELETE');
                } catch (RuntimeException) {
                    $walletService->deleteOrHide($userId, $walletId, 'HIDE');
                }
                header('Location: wallets.php');
                exit;
            } elseif ($action === 'transfer') {
                $transactionService->create($userId, [
                    'type'             => 'Chuyển khoản',
                    'amount'           => (float)($_POST['amount'] ?? 0),
                    'transaction_date' => date('Y-m-d H:i:s'),
                    'source_wallet_id' => (int)($_POST['source_wallet_id'] ?? 0),
                    'target_wallet_id' => (int)($_POST['target_wallet_id'] ?? 0),
                    'note'             => trim((string)($_POST['note'] ?? 'Chuyển tiền nội bộ')),
                ]);
                header('Location: wallets.php');
                exit;
            }
        }

        $data = $walletService->getAll($userId);
        $totalBalance = (float)($data['total_balance'] ?? 0);
        $wallets = $data['wallets'] ?? [];
    } catch (Throwable $e) {
        $feedback = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Quản lí ví/ Nguồn tiền</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/wallets.css">
</head>
<body>
  <div class="app-container">
    <!-- Sidebar bên trái -->
    <aside class="sidebar">
      <div class="sidebar-brand">
        Quản lí chi tiêu<br>cá nhân
      </div>

      <nav class="sidebar-nav">
        <a href="dashboard.php" class="nav-item">
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="4" width="18" height="16" rx="2"></rect>
            <line x1="3" y1="10" x2="21" y2="10"></line>
            <line x1="9" y1="10" x2="9" y2="20"></line>
          </svg>
          <span>Bảng điều khiển</span>
        </a>

        <a href="history.php" class="nav-item">
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <ellipse cx="12" cy="12" rx="10" ry="8"></ellipse>
            <polyline points="12 8 12 12 16 14"></polyline>
          </svg>
          <span>Lịch sử giao dịch</span>
        </a>

        <a href="wallets.php" class="nav-item active">
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="2" y="5" width="20" height="14" rx="2"></rect>
            <line x1="2" y1="10" x2="22" y2="10"></line>
          </svg>
          <span>Quản lý ví<br>nguồn tiền</span>
        </a>

        <a href="categories.php" class="nav-item">
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
          </svg>
          <span>Quản lý danh mục</span>
        </a>

        <a href="budgets.php" class="nav-item">
          <span class="nav-icon nav-icon-letter">S</span>
          <span>Ngân sách</span>
        </a>

        <a href="reports.php" class="nav-item">
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="3 3 3 21 21 21"></polyline>
            <line x1="7" y1="18" x2="7" y2="11"></line>
            <line x1="11" y1="18" x2="11" y2="13"></line>
            <line x1="15" y1="18" x2="15" y2="9"></line>
            <line x1="19" y1="18" x2="19" y2="6"></line>
          </svg>
          <span>Báo cáo</span>
        </a>
      </nav>

      <hr class="sidebar-divider">

      <div class="sidebar-footer">
        <a href="profile.php?logout=1" class="nav-item">
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
            <polyline points="16 17 21 12 16 7"></polyline>
            <line x1="21" y1="12" x2="9" y2="12"></line>
          </svg>
          <span>Đăng xuất</span>
        </a>
      </div>
    </aside>

    <!-- Nội dung chính bên phải -->
    <main class="main-content">
      <a href="dashboard.php" class="btn-back">&lt; Quay lại</a>

      <header class="page-header">
        <div class="page-title-group">
          <h1 class="page-title">Quản lí ví/ Nguồn tiền</h1>
          <p class="page-subtitle">Quản lí các nguồn tiền của bạn</p>
        </div>
        <button type="button" class="btn-add-wallet" id="openAddWalletBtn">+ Thêm ví mới</button>
      </header>

      <section class="summary-bar">
        <div class="total-balance">
          Tổng số dư: <strong><?= number_format($totalBalance, 0, ',', '.') ?> đ</strong>
        </div>
        <button type="button" class="btn-transfer" id="openTransferBtn">Chuyển tiền nội bộ</button>
      </section>

      <?php if ($feedback !== ''): ?>
        <p class="wallet-feedback"><?= htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8') ?></p>
      <?php endif; ?>

      <section class="wallet-grid">
        <?php if (empty($wallets)): ?>
          <p style="color:#6b7280;font-size:14px;">Chưa có ví nào. Hãy bấm "+ Thêm ví mới" để tạo ví.</p>
        <?php else: ?>
          <?php foreach ($wallets as $idx => $w): ?>
            <article class="wallet-card">
              <div class="wallet-info">
                <div class="wallet-icon-box">
                  <svg class="wallet-icon" viewBox="0 0 32 32" fill="none" stroke="#111111" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 7h8l-1.5 3h-5L12 7z"></path>
                    <path d="M13.5 10C9 12 7 16.5 7 21c0 4 3.5 6 9 6s9-2 9-6c0-4.5-2-9-6.5-11"></path>
                    <path d="M17.5 15.5c0-1.1-.9-1.8-2-1.8s-2 .7-2 1.8c0 1 .8 1.5 2 1.8 1.2.3 2 .8 2 1.9 0 1.1-.9 1.8-2 1.8s-2-.7-2-1.8"></path>
                    <line x1="15.5" y1="12.5" x2="15.5" y2="22.5"></line>
                  </svg>
                </div>
                <div class="wallet-details">
                  <div class="wallet-label">Ví <?= $idx + 1 ?></div>
                  <div class="wallet-name"><?= htmlspecialchars((string)$w['name'], ENT_QUOTES, 'UTF-8') ?></div>
                  <div class="wallet-balance"><?= number_format((float)$w['current_balance'], 0, ',', '.') ?> đ</div>
                </div>
              </div>
              <div class="wallet-actions">
                <button
                  type="button"
                  class="btn-card-action"
                  data-edit-wallet="<?= (int)$w['wallet_id'] ?>"
                  data-name="<?= htmlspecialchars((string)$w['name'], ENT_QUOTES, 'UTF-8') ?>"
                  data-balance="<?= htmlspecialchars((string)$w['current_balance'], ENT_QUOTES, 'UTF-8') ?>"
                >Sửa</button>

                <form method="POST" action="wallets.php" onsubmit="return confirm('Xóa ví này? (Nếu đã có giao dịch, ví sẽ được Ẩn/Lưu trữ)');" style="display:inline;">
                  <input type="hidden" name="action" value="delete" />
                  <input type="hidden" name="wallet_id" value="<?= (int)$w['wallet_id'] ?>" />
                  <button type="submit" class="btn-card-action">Ẩn/ Xóa</button>
                </form>
              </div>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </section>
    </main>
  </div>

  <!-- Modal Thêm / Sửa ví -->
  <div class="modal-backdrop" id="walletModal" hidden>
    <div class="modal-card">
      <div class="modal-head">
        <h3 id="walletModalTitle">Thêm ví mới</h3>
        <button type="button" class="modal-close" id="closeWalletModal" aria-label="Đóng">✕</button>
      </div>
      <form method="POST" action="wallets.php">
        <input type="hidden" name="action" id="walletActionInput" value="create" />
        <input type="hidden" name="wallet_id" id="editWalletId" value="" />

        <div class="modal-field">
          <label for="walletNameInput">Tên ví / Nguồn tiền</label>
          <input type="text" id="walletNameInput" name="name" placeholder="Ví dụ: Tiền mặt, Vietcombank..." required />
        </div>

        <div class="modal-field">
          <label for="walletBalanceInput" id="walletBalanceLabel">Số dư ban đầu (đ)</label>
          <input type="number" id="walletBalanceInput" name="balance" step="0.01" value="0" required />
        </div>

        <div class="modal-actions">
          <button type="submit" class="btn-modal-submit">Lưu ví</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Chuyển tiền nội bộ -->
  <div class="modal-backdrop" id="transferModal" hidden>
    <div class="modal-card">
      <div class="modal-head">
        <h3>Chuyển tiền nội bộ</h3>
        <button type="button" class="modal-close" id="closeTransferModal" aria-label="Đóng">✕</button>
      </div>
      <form method="POST" action="wallets.php">
        <input type="hidden" name="action" value="transfer" />

        <div class="modal-field">
          <label for="sourceWalletSelect">Ví nguồn</label>
          <select id="sourceWalletSelect" name="source_wallet_id" required>
            <?php foreach ($wallets as $w): ?>
              <option value="<?= (int)$w['wallet_id'] ?>"><?= htmlspecialchars((string)$w['name'], ENT_QUOTES, 'UTF-8') ?> (<?= number_format((float)$w['current_balance'], 0, ',', '.') ?> đ)</option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="modal-field">
          <label for="targetWalletSelect">Ví đích</label>
          <select id="targetWalletSelect" name="target_wallet_id" required>
            <?php foreach ($wallets as $w): ?>
              <option value="<?= (int)$w['wallet_id'] ?>"><?= htmlspecialchars((string)$w['name'], ENT_QUOTES, 'UTF-8') ?> (<?= number_format((float)$w['current_balance'], 0, ',', '.') ?> đ)</option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="modal-field">
          <label for="transferAmount">Số tiền chuyển (đ)</label>
          <input type="number" id="transferAmount" name="amount" min="1" step="0.01" required />
        </div>

        <div class="modal-field">
          <label for="transferNote">Ghi chú</label>
          <input type="text" id="transferNote" name="note" value="Chuyển tiền nội bộ" />
        </div>

        <div class="modal-actions">
          <button type="submit" class="btn-modal-submit">Thực hiện chuyển</button>
        </div>
      </form>
    </div>
  </div>

  <script src="js/wallets.js"></script>
</body>
</html>
