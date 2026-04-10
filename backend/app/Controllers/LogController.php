<?php

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Logger;
use App\Core\Database;

/**
 * 日志监控控制器
 */
class LogController extends BaseController
{
    /**
     * 获取日志文件列表
     */
    public function files(): void
    {
        $files = Logger::getLogFiles();
        Response::success($files);
    }

    /**
     * 读取日志内容
     */
    public function read(): void
    {
        $filename = Request::get('file', '');
        $lines = (int) Request::get('lines', 100);
        $filter = Request::get('filter', '');

        if (!$filename) {
            Response::error('请指定日志文件', 400);
        }

        // 安全检查：防止路径遍历
        if (strpos($filename, '..') !== false || strpos($filename, '/') !== false) {
            Response::error('无效的文件名', 400);
        }

        $content = Logger::readLog($filename, $lines, $filter ?: null);
        
        // 尝试解析日志行
        $parsed = [];
        foreach ($content as $line) {
            $parsedLine = Logger::parseLogLine($line);
            $parsed[] = $parsedLine ?: ['raw' => $line];
        }
        
        Response::success([
            'filename' => $filename,
            'lines' => $content,
            'parsed' => $parsed,
            'total' => count($content)
        ]);
    }

    /**
     * 获取操作日志
     */
    public function operations(): void
    {
        $page = (int) Request::get('page', 1);
        $pageSize = (int) Request::get('page_size', 20);
        $module = Request::get('module', '');
        $adminId = Request::get('admin_id');
        $action = Request::get('action', '');
        $startDate = Request::get('start_date', '');
        $endDate = Request::get('end_date', '');

        $offset = ($page - 1) * $pageSize;
        $whereSimple = '1=1';  // 用于 COUNT 查询（无表别名）
        $whereJoin = '1=1';    // 用于 JOIN 查询（有表别名）
        $params = [];

        if ($module) {
            $whereSimple .= ' AND module = ?';
            $whereJoin .= ' AND o.module = ?';
            $params[] = $module;
        }

        if ($adminId) {
            $whereSimple .= ' AND admin_id = ?';
            $whereJoin .= ' AND o.admin_id = ?';
            $params[] = $adminId;
        }

        if ($action) {
            $whereSimple .= ' AND action = ?';
            $whereJoin .= ' AND o.action = ?';
            $params[] = $action;
        }

        if ($startDate) {
            $whereSimple .= ' AND DATE(created_at) >= ?';
            $whereJoin .= ' AND DATE(o.created_at) >= ?';
            $params[] = $startDate;
        }

        if ($endDate) {
            $whereSimple .= ' AND DATE(created_at) <= ?';
            $whereJoin .= ' AND DATE(o.created_at) <= ?';
            $params[] = $endDate;
        }

        $total = Database::fetchOne(
            "SELECT COUNT(*) as cnt FROM operation_log WHERE {$whereSimple}",
            $params
        )['cnt'];

        $items = Database::fetchAll(
            "SELECT o.*, a.username as admin_name 
             FROM operation_log o 
             LEFT JOIN admin_user a ON o.admin_id = a.id 
             WHERE {$whereJoin} 
             ORDER BY o.id DESC 
             LIMIT {$pageSize} OFFSET {$offset}",
            $params
        );

        Response::paginate($items, (int) $total, $page, $pageSize);
    }

    /**
     * 获取系统统计
     */
    public function stats(): void
    {
        $stats = [
            'players' => Database::fetchOne("SELECT COUNT(*) as cnt FROM player")['cnt'],
            'items' => Database::fetchOne("SELECT COUNT(*) as cnt FROM item")['cnt'],
            'npcs' => Database::fetchOne("SELECT COUNT(*) as cnt FROM npc")['cnt'],
            'maps' => Database::fetchOne("SELECT COUNT(*) as cnt FROM map")['cnt'],
            'skills' => Database::fetchOne("SELECT COUNT(*) as cnt FROM skill")['cnt'],
            'quests' => Database::fetchOne("SELECT COUNT(*) as cnt FROM quest")['cnt'],
            'operations_today' => Database::fetchOne(
                "SELECT COUNT(*) as cnt FROM operation_log WHERE DATE(created_at) = CURDATE()"
            )['cnt'],
            'operations_week' => Database::fetchOne(
                "SELECT COUNT(*) as cnt FROM operation_log WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)"
            )['cnt'],
        ];

        // 获取日志统计
        $logStats = Logger::getStats();
        $stats['logs'] = $logStats;

        Response::success($stats);
    }

    /**
     * 获取日志统计
     */
    public function logStats(): void
    {
        $date = Request::get('date', date('Y-m-d'));
        $stats = Logger::getStats($date);
        Response::success($stats);
    }

    /**
     * 清理过期日志
     */
    public function cleanup(): void
    {
        $keepDays = (int) Request::get('keep_days', 30);
        
        if ($keepDays < 1 || $keepDays > 365) {
            Response::error('保留天数必须在1-365之间', 400);
        }
        
        $deleted = Logger::cleanup($keepDays);
        
        Logger::operation('log', 'cleanup', null, "清理{$deleted}个过期日志文件，保留{$keepDays}天");
        
        Response::success(['deleted' => $deleted, 'keep_days' => $keepDays], '清理完成');
    }

    /**
     * 获取模块列表（用于筛选）
     */
    public function modules(): void
    {
        $modules = Database::fetchAll(
            "SELECT DISTINCT module FROM operation_log ORDER BY module"
        );
        
        Response::success(array_column($modules, 'module'));
    }

    /**
     * 获取操作类型列表（用于筛选）
     */
    public function actions(): void
    {
        $module = Request::get('module', '');
        
        $where = '1=1';
        $params = [];
        
        if ($module) {
            $where .= ' AND module = ?';
            $params[] = $module;
        }
        
        $actions = Database::fetchAll(
            "SELECT DISTINCT action FROM operation_log WHERE {$where} ORDER BY action",
            $params
        );
        
        Response::success(array_column($actions, 'action'));
    }
}
