<?php
declare(strict_types=1);

class JwtHelper {
    public static function encode(array $payload, int $ttl): string {
        $now = time();
        $header = ['alg' => 'HS256', 'typ' => 'JWT'];
        $payload['iat'] = $now;
        $payload['exp'] = $now + $ttl;

        $headerEncoded = self::base64UrlEncode(json_encode($header, JSON_THROW_ON_ERROR));
        $payloadEncoded = self::base64UrlEncode(json_encode($payload, JSON_THROW_ON_ERROR));

        $signature = hash_hmac('sha256', "{$headerEncoded}.{$payloadEncoded}", JWT_SECRET, true);
        $signatureEncoded = self::base64UrlEncode($signature);

        return "{$headerEncoded}.{$payloadEncoded}.{$signatureEncoded}";
    }

    public static function decode(string $token): array {
        $parts = explode('.', trim($token));
        if (count($parts) !== 3) {
            throw new RuntimeException('Token không đúng định dạng.');
        }

        [$headerEncoded, $payloadEncoded, $signatureEncoded] = $parts;

        $header = json_decode(self::base64UrlDecode($headerEncoded), true);
        $payload = json_decode(self::base64UrlDecode($payloadEncoded), true);
        if (!is_array($header) || !is_array($payload) || ($header['alg'] ?? '') !== 'HS256') {
            throw new RuntimeException('Token không hợp lệ.');
        }

        $expectedSig = hash_hmac('sha256', "{$headerEncoded}.{$payloadEncoded}", JWT_SECRET, true);
        $actualSig = self::base64UrlDecode($signatureEncoded);
        if (!hash_equals($expectedSig, $actualSig)) {
            throw new RuntimeException('Chữ ký token không hợp lệ.');
        }

        if (!isset($payload['exp']) || (int)$payload['exp'] < time()) {
            throw new RuntimeException('Phiên đăng nhập đã hết hạn.');
        }

        return $payload;
    }

    private static function base64UrlEncode(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        if ($decoded === false) {
            throw new RuntimeException('Token lỗi mã hóa.');
        }
        return $decoded;
    }
}
