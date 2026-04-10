<?php

namespace App\Core;

/**
 * 全局异常处理器
 */
class ExceptionHandler
{
    public static function handle(\Throwable $e): void
    {
        // 使用增强的日志记录
        Logger::exception($e);

        $code = $e->getCode() ?: 500;
        if ($code < 100 || $code > 599) {
            $code = 500;
        }

        // 确保响应头正确设置
        if (!headers_sent()) {
            http_response_code($code);
            header('Content-Type: application/json; charset=utf-8');
        }
        
        // 生产环境隐藏详细错误信息
        $message = $e->getMessage();
        $debug = getenv('APP_DEBUG') === 'true';
        
        $response = [
            'success' => false,
            'message' => $message,
            'code' => $code,
        ];
        
        // 调试模式下返回更多信息
        if ($debug) {
            $response['debug'] = [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => array_slice($e->getTrace(), 0, 10)
            ];
        }
        
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function handleError(int $errno, string $errstr, string $errfile, int $errline): bool
    {
        if (!(error_reporting() & $errno)) {
            return false;
        }

        // 将 PHP 错误转换为异常
        throw new \ErrorException($errstr, 0, $errno, $errfile, $errline);
    }

    public static function handleShutdown(): void
    {
        $error = error_get_last();
        if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
            Logger::critical('Fatal error', [
                'message' => $error['message'],
                'file' => $error['file'],
                'line' => $error['line']
            ]);
            
            if (!headers_sent()) {
                http_response_code(500);
                header('Content-Type: application/json; charset=utf-8');
            }
            
            echo json_encode([
                'success' => false,
                'message' => '服务器内部错误',
                'code' => 500
            ], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * 注册全局错误处理器
     */
    public static function register(): void
    {
        set_exception_handler([self::class, 'handle']);
        set_error_handler([self::class, 'handleError']);
        register_shutdown_function([self::class, 'handleShutdown']);
    }
}
