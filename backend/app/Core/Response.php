<?php

namespace App\Core;

/**
 * 响应类
 */
class Response
{
    public static function json($data, int $code = 200): void
    {
        http_response_code($code);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function success($data = null, string $message = 'success'): void
    {
        self::json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ]);
    }

    public static function error(string $message, int $code = 400, $data = null): void
    {
        self::json([
            'success' => false,
            'message' => $message,
            'data' => $data,
        ], $code);
    }

    public static function paginate(array $items, int $total, int $page, int $pageSize): void
    {
        self::json([
            'success' => true,
            'data' => $items,
            'total' => $total,
            'page' => $page,
            'page_size' => $pageSize,
            'total_pages' => (int) ceil($total / max(1, $pageSize)),
        ]);
    }
}
