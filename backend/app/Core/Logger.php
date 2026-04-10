<?php

namespace App\Core;

/**
 * 增强版日志记录器
 * 支持文件日志、数据库日志、日志级别、日志轮转、结构化日志
 */
class Logger
{
    private static string $logDir = __DIR__ . '/../../storage/logs';
    private static array $levels = ['DEBUG' => 0, 'INFO' => 1, 'WARNING' => 2, 'ERROR' => 3, 'CRITICAL' => 4];
    private static string $minLevel = 'DEBUG';
    private static ?string $requestId = null;
    private static float $requestStartTime = 0;
    private static array $context = [];

    public static function init(): void
    {
        if (!is_dir(self::$logDir)) {
            @mkdir(self::$logDir, 0755, true);
        }
        
        if (self::$requestStartTime === 0) {
            self::$requestStartTime = microtime(true);
        }
    }

    /**
     * 设置最小日志级别
     */
    public static function setMinLevel(string $level): void
    {
        if (isset(self::$levels[$level])) {
            self::$minLevel = $level;
        }
    }

    /**
     * 添加全局上下文
     */
    public static function addContext(array $context): void
    {
        self::$context = array_merge(self::$context, $context);
    }

    public static function debug(string $message, array $context = []): void
    {
        self::log('DEBUG', $message, $context);
    }

    public static function info(string $message, array $context = []): void
    {
        self::log('INFO', $message, $context);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::log('WARNING', $message, $context);
    }

    public static function error(string $message, array $context = []): void
    {
        self::log('ERROR', $message, $context);
    }

    public static function critical(string $message, array $context = []): void
    {
        self::log('CRITICAL', $message, $context);
    }

    private static function log(string $level, string $message, array $context = []): void
    {
        if (self::$levels[$level] < self::$levels[self::$minLevel]) {
            return;
        }

        self::init();

        $timestamp = date('Y-m-d H:i:s');
        $requestId = self::getRequestId();
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'CLI';
        $uri = $_SERVER['REQUEST_URI'] ?? 'CLI';
        $method = $_SERVER['REQUEST_METHOD'] ?? 'CLI';

        // 合并全局上下文和本地上下文
        $mergedContext = array_merge(self::$context, $context);
        $contextStr = !empty($mergedContext) ? ' ' . json_encode($mergedContext, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';
        
        $logEntry = sprintf(
            "[%s] [%s] [%s] [%s] [%s %s] %s%s",
            $timestamp,
            $level,
            $requestId,
            $ip,
            $method,
            $uri,
            $message,
            $contextStr
        );

        // 按日期分割日志文件
        $logFile = self::$logDir . '/app-' . date('Y-m-d') . '.log';
        error_log($logEntry . PHP_EOL, 3, $logFile);

        // 错误级别以上同时写入错误日志
        if (self::$levels[$level] >= self::$levels['ERROR']) {
            $errorLogFile = self::$logDir . '/error-' . date('Y-m-d') . '.log';
            error_log($logEntry . PHP_EOL, 3, $errorLogFile);
        }
    }

    /**
     * 生成请求唯一ID
     */
    private static function getRequestId(): string
    {
        if (self::$requestId === null) {
            self::$requestId = substr(md5(uniqid((string)mt_rand(), true)), 0, 8);
        }
        return self::$requestId;
    }

    /**
     * 获取当前请求ID（供外部使用）
     */
    public static function getCurrentRequestId(): string
    {
        return self::getRequestId();
    }

    /**
     * 记录API请求日志
     */
    public static function request(string $method, string $uri, array $params = [], ?int $userId = null): void
    {
        self::init();
        
        // 过滤敏感信息
        $filteredParams = self::filterSensitiveData($params);
        
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'request_id' => self::getRequestId(),
            'type' => 'request',
            'method' => $method,
            'uri' => $uri,
            'params' => $filteredParams,
            'user_id' => $userId,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'CLI',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ];

        $logFile = self::$logDir . '/access-' . date('Y-m-d') . '.log';
        error_log(json_encode($logEntry, JSON_UNESCAPED_UNICODE) . PHP_EOL, 3, $logFile);
    }

    /**
     * 记录API响应日志
     */
    public static function response(int $statusCode, float $duration, ?int $dataSize = null): void
    {
        self::init();
        
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'request_id' => self::getRequestId(),
            'type' => 'response',
            'status_code' => $statusCode,
            'duration_ms' => round($duration * 1000, 2),
            'response_size' => $dataSize,
            'memory_usage_mb' => round(memory_get_peak_usage(true) / 1024 / 1024, 2)
        ];

        $logFile = self::$logDir . '/access-' . date('Y-m-d') . '.log';
        error_log(json_encode($logEntry, JSON_UNESCAPED_UNICODE) . PHP_EOL, 3, $logFile);
        
        // 慢请求告警
        if ($duration > 1.0) {
            self::warning('Slow request detected', [
                'duration_ms' => round($duration * 1000, 2),
                'uri' => $_SERVER['REQUEST_URI'] ?? 'CLI'
            ]);
        }
    }

    /**
     * 记录操作日志到数据库
     */
    public static function operation(string $module, string $action, ?int $targetId = null, ?string $content = null): void
    {
        try {
            $adminId = Auth::getAdminId();
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';

            Database::insert('operation_log', [
                'admin_id' => $adminId,
                'module' => $module,
                'action' => $action,
                'target_id' => $targetId,
                'content' => $content,
                'ip' => $ip,
            ]);

            self::info("Operation: {$module}.{$action}", [
                'admin_id' => $adminId,
                'target_id' => $targetId
            ]);
        } catch (\Exception $e) {
            self::error('Failed to log operation: ' . $e->getMessage());
        }
    }

    /**
     * 记录性能指标
     */
    public static function performance(string $metric, float $value, array $tags = []): void
    {
        self::init();
        
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'request_id' => self::getRequestId(),
            'metric' => $metric,
            'value' => $value,
            'tags' => $tags
        ];

        $logFile = self::$logDir . '/metrics-' . date('Y-m-d') . '.log';
        error_log(json_encode($logEntry, JSON_UNESCAPED_UNICODE) . PHP_EOL, 3, $logFile);
    }

    /**
     * 记录数据库查询
     */
    public static function query(string $sql, array $params = [], float $duration = 0): void
    {
        if (self::$levels['DEBUG'] < self::$levels[self::$minLevel]) {
            return;
        }

        self::init();
        
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'request_id' => self::getRequestId(),
            'type' => 'query',
            'sql' => $sql,
            'params' => $params,
            'duration_ms' => round($duration * 1000, 2)
        ];

        $logFile = self::$logDir . '/query-' . date('Y-m-d') . '.log';
        error_log(json_encode($logEntry, JSON_UNESCAPED_UNICODE) . PHP_EOL, 3, $logFile);
        
        // 慢查询告警
        if ($duration > 0.5) {
            self::warning('Slow query detected', [
                'sql' => $sql,
                'duration_ms' => round($duration * 1000, 2)
            ]);
        }
    }

    /**
     * 记录异常
     */
    public static function exception(\Throwable $e, array $context = []): void
    {
        self::error($e->getMessage(), array_merge($context, [
            'exception' => get_class($e),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => array_slice($e->getTrace(), 0, 5)
        ]));
    }

    /**
     * 过滤敏感数据
     */
    private static function filterSensitiveData(array $data): array
    {
        $sensitiveKeys = ['password', 'token', 'secret', 'key', 'authorization'];
        
        foreach ($data as $key => $value) {
            $lowerKey = strtolower($key);
            foreach ($sensitiveKeys as $sensitive) {
                if (strpos($lowerKey, $sensitive) !== false) {
                    $data[$key] = '***FILTERED***';
                    break;
                }
            }
            if (is_array($value)) {
                $data[$key] = self::filterSensitiveData($value);
            }
        }
        
        return $data;
    }

    /**
     * 获取日志文件列表
     */
    public static function getLogFiles(): array
    {
        self::init();
        
        $files = [];
        if (is_dir(self::$logDir)) {
            foreach (scandir(self::$logDir) as $file) {
                if ($file !== '.' && $file !== '..' && pathinfo($file, PATHINFO_EXTENSION) === 'log') {
                    $path = self::$logDir . '/' . $file;
                    $files[] = [
                        'name' => $file,
                        'size' => filesize($path),
                        'size_formatted' => self::formatFileSize(filesize($path)),
                        'modified' => date('Y-m-d H:i:s', filemtime($path)),
                        'type' => self::getLogType($file)
                    ];
                }
            }
        }
        
        usort($files, fn($a, $b) => strcmp($b['modified'], $a['modified']));
        return $files;
    }

    /**
     * 获取日志类型
     */
    private static function getLogType(string $filename): string
    {
        if (strpos($filename, 'app-') === 0) return 'application';
        if (strpos($filename, 'error-') === 0) return 'error';
        if (strpos($filename, 'access-') === 0) return 'access';
        if (strpos($filename, 'query-') === 0) return 'query';
        if (strpos($filename, 'metrics-') === 0) return 'metrics';
        return 'other';
    }

    /**
     * 格式化文件大小
     */
    private static function formatFileSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        return round($bytes, 2) . ' ' . $units[$i];
    }

    /**
     * 读取日志内容
     */
    public static function readLog(string $filename, int $lines = 100, ?string $filter = null): array
    {
        self::init();
        
        $path = self::$logDir . '/' . basename($filename);
        if (!file_exists($path)) {
            return [];
        }

        $result = [];
        $file = new \SplFileObject($path, 'r');
        $file->seek(PHP_INT_MAX);
        $totalLines = $file->key();
        
        $startLine = max(0, $totalLines - $lines);
        $file->seek($startLine);
        
        while (!$file->eof()) {
            $line = trim($file->fgets());
            if ($line) {
                // 如果有过滤条件，检查是否匹配
                if ($filter && stripos($line, $filter) === false) {
                    continue;
                }
                $result[] = $line;
            }
        }

        return $result;
    }

    /**
     * 解析日志行
     */
    public static function parseLogLine(string $line): ?array
    {
        // 尝试解析JSON格式日志
        $json = json_decode($line, true);
        if ($json !== null) {
            return $json;
        }
        
        // 尝试解析标准格式日志
        if (preg_match('/^\[([^\]]+)\] \[([^\]]+)\] \[([^\]]+)\] \[([^\]]+)\] \[([^\]]+)\] (.+)$/', $line, $matches)) {
            return [
                'timestamp' => $matches[1],
                'level' => $matches[2],
                'request_id' => $matches[3],
                'ip' => $matches[4],
                'request' => $matches[5],
                'message' => $matches[6]
            ];
        }
        
        return null;
    }

    /**
     * 获取日志统计
     */
    public static function getStats(?string $date = null): array
    {
        $date = $date ?: date('Y-m-d');
        $logFile = self::$logDir . '/app-' . $date . '.log';
        
        $stats = [
            'date' => $date,
            'total' => 0,
            'by_level' => [
                'DEBUG' => 0,
                'INFO' => 0,
                'WARNING' => 0,
                'ERROR' => 0,
                'CRITICAL' => 0
            ]
        ];
        
        if (!file_exists($logFile)) {
            return $stats;
        }
        
        $file = new \SplFileObject($logFile, 'r');
        while (!$file->eof()) {
            $line = $file->fgets();
            $stats['total']++;
            
            foreach (array_keys($stats['by_level']) as $level) {
                if (strpos($line, "[$level]") !== false) {
                    $stats['by_level'][$level]++;
                    break;
                }
            }
        }
        
        return $stats;
    }

    /**
     * 清理过期日志
     */
    public static function cleanup(int $keepDays = 30): int
    {
        self::init();
        
        $deleted = 0;
        $threshold = time() - ($keepDays * 86400);
        
        if (is_dir(self::$logDir)) {
            foreach (scandir(self::$logDir) as $file) {
                if ($file !== '.' && $file !== '..') {
                    $path = self::$logDir . '/' . $file;
                    if (filemtime($path) < $threshold) {
                        unlink($path);
                        $deleted++;
                    }
                }
            }
        }

        self::info("Log cleanup completed", ['deleted_files' => $deleted]);
        return $deleted;
    }

    /**
     * 重置请求上下文（用于长时间运行的进程）
     */
    public static function resetContext(): void
    {
        self::$requestId = null;
        self::$requestStartTime = microtime(true);
        self::$context = [];
    }
}
