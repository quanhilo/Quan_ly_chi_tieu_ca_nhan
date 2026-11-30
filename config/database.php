<?php
declare(strict_types=1);

// Cấu hình kết nối MySQL (mặc định của XAMPP)
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'personal_finance');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');

// Cấu hình JWT & Google OAuth
define('JWT_SECRET', getenv('JWT_SECRET') ?: 'personal_finance_xampp_dev_secret_change_me');
define('GOOGLE_CLIENT_ID', getenv('GOOGLE_CLIENT_ID') ?: 'YOUR_GOOGLE_CLIENT_ID.apps.googleusercontent.com');

// Cấu hình gửi mail OTP ('log' = ghi ra logs/mail.log để test trên XAMPP; 'mail' = dùng hàm mail() của PHP)
define('MAIL_DRIVER', getenv('MAIL_DRIVER') ?: 'log');
define('MAIL_FROM', getenv('MAIL_FROM') ?: 'no-reply@personalfinance.local');

// Múi giờ Việt Nam
date_default_timezone_set('Asia/Ho_Chi_Minh');

class Database {
    private static ?PDO $instance = null;

    public static function getConnection(): PDO {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                DB_HOST,
                DB_PORT,
                DB_NAME
            );

            self::$instance = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }

        return self::$instance;
    }
}
