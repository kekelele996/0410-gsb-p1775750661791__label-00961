<?php

namespace App\Controllers;

use App\Core\Response;
use App\Core\Database;
use App\Core\Logger;

/**
 * 健康检查控制器
 */
class HealthController
{
    public function check(): void
    {
        $startTime = microtime(true);
        $checks = [];
        $healthy = true;

        // 数据库检查
        try {
            $dbStart = microtime(true);
            Database::fetchOne("SELECT 1");
            $checks['database'] = [
                'status' => 'healthy',
                'latency_ms' => round((microtime(true) - $dbStart) * 1000, 2)
            ];
        } catch (\Exception $e) {
            $checks['database'] = ['status' => 'unhealthy', 'error' => $e->getMessage()];
            $healthy = false;
        }

        // 日志目录检查
        $logDir = '/var/www/html/logs';
        if (is_dir($logDir) && is_writable($logDir)) {
            $checks['logs'] = ['status' => 'healthy'];
        } else {
            $checks['logs'] = ['status' => 'unhealthy', 'error' => 'Log directory not writable'];
            $healthy = false;
        }

        // 内存使用
        $memoryUsage = memory_get_usage(true);
        $memoryLimit = ini_get('memory_limit');
        $checks['memory'] = [
            'status' => 'healthy',
            'usage_mb' => round($memoryUsage / 1024 / 1024, 2),
            'limit' => $memoryLimit
        ];

        // PHP版本
        $checks['php'] = [
            'status' => 'healthy',
            'version' => PHP_VERSION
        ];

        $totalLatency = round((microtime(true) - $startTime) * 1000, 2);

        Logger::performance('health_check', $totalLatency, ['healthy' => $healthy]);

        Response::json([
            'status' => $healthy ? 'healthy' : 'unhealthy',
            'timestamp' => date('Y-m-d H:i:s'),
            'latency_ms' => $totalLatency,
            'checks' => $checks
        ], $healthy ? 200 : 503);
    }
}
