<?php
declare(strict_types=1);

class OwnershipGuard {
    private const TABLE_PK_MAP = [
        'wallets'      => 'wallet_id',
        'categories'   => 'category_id',
        'budgets'      => 'budget_id',
        'transactions' => 'transaction_id',
    ];

    public static function assertOwner(PDO $db, string $table, int $id, int $userId): array {
        if (!isset(self::TABLE_PK_MAP[$table])) {
            throw new InvalidArgumentException("Bảng '{$table}' không được hỗ trợ kiểm tra quyền sở hữu.");
        }
        if ($id <= 0) {
            throw new InvalidArgumentException('ID dữ liệu không hợp lệ.');
        }

        $pk = self::TABLE_PK_MAP[$table];
        $stmt = $db->prepare("SELECT * FROM {$table} WHERE {$pk} = ? AND user_id = ? LIMIT 1");
        $stmt->execute([$id, $userId]);
        $record = $stmt->fetch();

        if (!$record) {
            throw new RuntimeException('Không tìm thấy dữ liệu hoặc bạn không có quyền truy cập.');
        }

        return $record;
    }
}
