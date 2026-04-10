<?php

namespace App\Core;

/**
 * 请求类
 */
class Request
{
    private static ?array $jsonBody = null;

    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public static function uri(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $uri = parse_url($uri, PHP_URL_PATH);
        return rtrim($uri, '/') ?: '/';
    }

    public static function get(string $key, $default = null)
    {
        return $_GET[$key] ?? $default;
    }

    public static function post(string $key, $default = null)
    {
        return self::body()[$key] ?? $default;
    }

    public static function body(): array
    {
        if (self::$jsonBody === null) {
            $input = file_get_contents('php://input');
            self::$jsonBody = json_decode($input, true) ?? [];
        }
        return self::$jsonBody;
    }

    /**
     * 获取 JSON 请求体（body 的别名）
     */
    public static function json(): array
    {
        return self::body();
    }

    public static function all(): array
    {
        return array_merge($_GET, self::body());
    }

    public static function header(string $key, $default = null): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $key));
        return $_SERVER[$key] ?? $default;
    }

    public static function bearerToken(): ?string
    {
        // 尝试多种方式获取 Authorization header
        $auth = self::header('Authorization');
        
        // Apache CGI 模式
        if (!$auth && isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $auth = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }
        
        // Apache mod_rewrite 设置的环境变量
        if (!$auth && isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $auth = $_SERVER['HTTP_AUTHORIZATION'];
        }
        
        // 从 apache_request_headers 获取
        if (!$auth && function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            $auth = $headers['Authorization'] ?? $headers['authorization'] ?? null;
        }
        
        if ($auth && preg_match('/Bearer\s+(.+)$/i', $auth, $matches)) {
            return $matches[1];
        }
        return null;
    }

    public static function validate(array $rules): array
    {
        $data = self::body();
        $errors = [];

        foreach ($rules as $field => $rule) {
            $ruleList = explode('|', $rule);
            
            foreach ($ruleList as $r) {
                $r = trim($r);
                
                if ($r === 'required' && (!isset($data[$field]) || $data[$field] === '')) {
                    $errors[$field] = "{$field} 是必填项";
                    break;
                }

                if (isset($data[$field]) && $data[$field] !== '') {
                    if (preg_match('/^max:(\d+)$/', $r, $m) && strlen($data[$field]) > $m[1]) {
                        $errors[$field] = "{$field} 长度不能超过 {$m[1]}";
                        break;
                    }

                    if (preg_match('/^min:(\d+)$/', $r, $m) && strlen($data[$field]) < $m[1]) {
                        $errors[$field] = "{$field} 长度不能少于 {$m[1]}";
                        break;
                    }

                    if ($r === 'numeric' && !is_numeric($data[$field])) {
                        $errors[$field] = "{$field} 必须是数字";
                        break;
                    }

                    if ($r === 'integer' && !filter_var($data[$field], FILTER_VALIDATE_INT)) {
                        $errors[$field] = "{$field} 必须是整数";
                        break;
                    }
                }
            }
        }

        if (!empty($errors)) {
            Response::error('参数验证失败', 422, $errors);
        }

        return $data;
    }
}
