<?php
/**
 * 数据库配置
 */

return [
    'host' => getenv('DB_HOST') ?: 'localhost',
    'port' => getenv('DB_PORT') ?: 3306,
    'database' => getenv('DB_DATABASE') ?: 'domo',
    'username' => getenv('DB_USERNAME') ?: 'domo',
    'password' => getenv('DB_PASSWORD') ?: '8dZnsYMbizSPzk6c',
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
];
