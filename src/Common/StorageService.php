<?php
declare(strict_types=1);

class StorageService {
    private const MAX_SIZE_BYTES = 5 * 1024 * 1024; // 5MB
    private const ALLOWED_MIME_EXT = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    public static function uploadReceipt(?array $file): ?string {
        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Lỗi tải lên ảnh hóa đơn (mã lỗi: ' . $file['error'] . ').');
        }

        if (($file['size'] ?? 0) > self::MAX_SIZE_BYTES) {
            throw new InvalidArgumentException('Ảnh hóa đơn không được vượt quá 5MB.');
        }

        $tmpPath = $file['tmp_name'] ?? '';
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            throw new RuntimeException('Tệp tải lên không hợp lệ.');
        }

        $mime = self::detectMimeType($tmpPath);
        if (!isset(self::ALLOWED_MIME_EXT[$mime])) {
            throw new InvalidArgumentException('Chỉ hỗ trợ ảnh định dạng JPG, PNG, WEBP hoặc GIF.');
        }

        $uploadDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'receipts';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            throw new RuntimeException('Không thể tạo thư mục lưu trữ ảnh hóa đơn.');
        }

        $ext = self::ALLOWED_MIME_EXT[$mime];
        $filename = 'receipt_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $targetPath = $uploadDir . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($tmpPath, $targetPath)) {
            throw new RuntimeException('Không thể lưu ảnh hóa đơn lên máy chủ.');
        }

        return '/uploads/receipts/' . $filename;
    }

    private static function detectMimeType(string $path): string {
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = finfo_file($finfo, $path) ?: '';
                finfo_close($finfo);
                return $mime;
            }
        }

        $imgInfo = @getimagesize($path);
        return is_array($imgInfo) && isset($imgInfo['mime']) ? (string)$imgInfo['mime'] : '';
    }
}
