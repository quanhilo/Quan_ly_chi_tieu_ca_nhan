<?php
declare(strict_types=1);

class AuthGuard {
    public static function authenticate(PDO $db): array {
        $authHeader = self::getAuthorizationHeader();
        if (!$authHeader || !preg_match('/^Bearer\s+(.+)$/i', trim($authHeader), $matches)) {
            Response::json(401, false, 'Vui lòng đăng nhập để tiếp tục.');
        }

        try {
            $payload = JwtHelper::decode($matches[1]);
        } catch (Throwable $e) {
            Response::json(401, false, $e->getMessage());
        }

        $userId = (int)($payload['user_id'] ?? 0);
        if ($userId <= 0) {
            Response::json(401, false, 'Token không hợp lệ.');
        }

        $stmt = $db->prepare("
            SELECT user_id, email, full_name, role, status, token_version, currency
            FROM users
            WHERE user_id = ?
        ");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user) {
            Response::json(401, false, 'Tài khoản không tồn tại.');
        }
        if ($user['status'] === 'Pending_Verification') {
            Response::json(403, false, 'Tài khoản chưa xác thực email.');
        }
        if ($user['status'] === 'Locked') {
            Response::json(403, false, 'Tài khoản đã bị khóa bởi quản trị viên.');
        }
        if ((int)$user['token_version'] !== (int)($payload['token_version'] ?? -1)) {
            Response::json(401, false, 'Phiên đăng nhập đã bị vô hiệu hóa. Vui lòng đăng nhập lại.');
        }

        return $user;
    }

    public static function requireRole(array $user, string $role): void {
        if (($user['role'] ?? '') !== $role) {
            Response::json(403, false, 'Bạn không có quyền thực hiện thao tác này.');
        }
    }

    private static function getAuthorizationHeader(): ?string {
        if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
            return $_SERVER['HTTP_AUTHORIZATION'];
        }
        if (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            return $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }
        if (function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            foreach ($headers as $key => $value) {
                if (strcasecmp((string)$key, 'Authorization') === 0) {
                    return (string)$value;
                }
            }
        }
        return null;
    }
}
