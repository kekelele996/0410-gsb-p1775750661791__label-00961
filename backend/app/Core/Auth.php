<?php

namespace App\Core;

/**
 * 认证类
 */
class Auth
{
    private static ?array $admin = null;

    public static function attempt(string $username, string $password): ?array
    {
        $admin = Database::fetchOne(
            'SELECT * FROM admin_user WHERE username = ? AND status = 1',
            [$username]
        );

        if (!$admin || !password_verify($password, $admin['password'])) {
            return null;
        }

        unset($admin['password']);
        return $admin;
    }

    public static function generateToken(array $admin): string
    {
        $config = require __DIR__ . '/../../config/app.php';
        
        $header = base64_encode(json_encode(['typ' => 'JWT', 'alg' => 'HS256']));
        $payload = base64_encode(json_encode([
            'sub' => $admin['id'],
            'username' => $admin['username'],
            'exp' => time() + $config['jwt_expire'],
        ]));
        
        $signature = hash_hmac('sha256', "{$header}.{$payload}", $config['jwt_secret'], true);
        $signature = base64_encode($signature);
        
        return "{$header}.{$payload}.{$signature}";
    }

    public static function verifyToken(string $token): ?array
    {
        $config = require __DIR__ . '/../../config/app.php';
        
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$header, $payload, $signature] = $parts;
        
        $expectedSignature = base64_encode(
            hash_hmac('sha256', "{$header}.{$payload}", $config['jwt_secret'], true)
        );
        
        if (!hash_equals($expectedSignature, $signature)) {
            return null;
        }

        $data = json_decode(base64_decode($payload), true);
        
        if (!$data || ($data['exp'] ?? 0) < time()) {
            return null;
        }

        return $data;
    }

    public static function check(): bool
    {
        $token = Request::bearerToken();
        if (!$token) {
            return false;
        }

        $data = self::verifyToken($token);
        if (!$data) {
            return false;
        }

        self::$admin = $data;
        return true;
    }

    public static function requireAuth(): void
    {
        if (!self::check()) {
            Response::error('未授权访问', 401);
        }
    }

    public static function getAdmin(): ?array
    {
        return self::$admin;
    }

    public static function getAdminId(): ?int
    {
        return self::$admin['sub'] ?? null;
    }
}
