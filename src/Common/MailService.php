<?php
declare(strict_types=1);

class MailService {
    public static function sendOtp(string $toEmail, string $subject, string $otp, string $purpose): void {
        $body = "Xin chào,\n\n"
              . "Mã OTP để {$purpose} của bạn là: {$otp}\n"
              . "Mã có hiệu lực trong vòng 15 phút.\n\n"
              . "Nếu bạn không thực hiện yêu cầu này, vui lòng bỏ qua email.\n";

        if (defined('MAIL_DRIVER') && MAIL_DRIVER === 'mail') {
            $headers = "From: " . MAIL_FROM . "\r\n"
                     . "Content-Type: text/plain; charset=UTF-8\r\n";
            if (!@mail($toEmail, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers)) {
                throw new RuntimeException('Không thể gửi email xác thực. Vui lòng kiểm tra cấu hình SMTP.');
            }
            return;
        }

        // Chế độ mặc định trên XAMPP: ghi OTP ra logs/mail.log để dễ test local
        $logDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }

        $logEntry = sprintf(
            "[%s] TO: %s | SUBJECT: %s | PURPOSE: %s | OTP: %s%s",
            date('Y-m-d H:i:s'),
            $toEmail,
            $subject,
            $purpose,
            $otp,
            PHP_EOL
        );
        file_put_contents($logDir . DIRECTORY_SEPARATOR . 'mail.log', $logEntry, FILE_APPEND | LOCK_EX);
    }
}
