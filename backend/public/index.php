<?php
/**
 * WAP纯文字游戏开发平台 - API入口
 */

// 记录请求开始时间
define('REQUEST_START_TIME', microtime(true));

// 错误报告
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// CORS 头
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Content-Type: application/json; charset=utf-8');

// 处理 OPTIONS 预检请求
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// 自动加载
require_once __DIR__ . '/../app/Core/Autoloader.php';

use App\Core\Application;
use App\Core\ExceptionHandler;
use App\Core\Logger;

// 注册全局异常处理器
ExceptionHandler::register();

// 记录请求日志
Logger::request(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    $_SERVER['REQUEST_URI'] ?? '/',
    array_merge($_GET, json_decode(file_get_contents('php://input'), true) ?? [])
);

// 启动应用
$app = new Application();
$app->run();

// 记录响应日志
$duration = microtime(true) - REQUEST_START_TIME;
Logger::response(http_response_code(), $duration);
