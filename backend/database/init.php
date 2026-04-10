<?php
/**
 * 数据库初始化脚本
 * 使用方法: php init.php
 */

echo "===========================================\n";
echo "WAP纯文字游戏开发平台 - 数据库初始化\n";
echo "===========================================\n\n";

// 加载配置
$config = require __DIR__ . '/../config/database.php';

try {
    // 连接数据库
    $dsn = "mysql:host={$config['host']};port={$config['port']};charset={$config['charset']}";
    $pdo = new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    
    echo "✓ 数据库连接成功\n";
    
    // 创建数据库（如果不存在）
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$config['database']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$config['database']}`");
    echo "✓ 数据库 {$config['database']} 已选择\n\n";
    
    // 读取并执行 schema.sql
    echo "正在创建表结构...\n";
    
    // 确保使用 UTF-8 编码
    $pdo->exec("SET NAMES utf8mb4");
    $pdo->exec("SET CHARACTER SET utf8mb4");
    
    $schemaSql = file_get_contents(__DIR__ . '/schema.sql');
    $pdo->exec($schemaSql);
    echo "✓ 表结构创建完成\n\n";
    
    // 读取并执行 init.sql
    echo "正在初始化数据...\n";
    
    // 确保使用 UTF-8 编码
    $pdo->exec("SET NAMES utf8mb4");
    $pdo->exec("SET CHARACTER SET utf8mb4");
    
    $initSql = file_get_contents(__DIR__ . '/init.sql');
    
    // 分割SQL语句执行
    $statements = array_filter(
        array_map('trim', explode(';', $initSql)),
        fn($s) => !empty($s) && stripos($s, 'SELECT') !== 0
    );
    
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            $pdo->exec($statement);
        }
    }
    echo "✓ 数据初始化完成\n\n";
    
    // 显示统计信息
    echo "===========================================\n";
    echo "初始化统计:\n";
    echo "===========================================\n";
    
    $tables = [
        'attribute_def' => '属性定义',
        'equipment_category' => '装备类别',
        'skill' => '技能',
        'map' => '地图',
        'item' => '物品',
        'npc' => 'NPC/怪物',
        'quest' => '任务',
        'page_template' => '页面模板',
        'public_event' => '公共事件',
    ];
    
    // 重新连接以清除之前的查询状态
    $pdo = null;
    $pdo = new PDO("mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset={$config['charset']}", 
        $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    
    foreach ($tables as $table => $name) {
        $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM `{$table}`");
        $count = $stmt->fetch()['cnt'];
        $stmt->closeCursor();
        echo sprintf("  %-12s: %d 条\n", $name, $count);
    }
    
    echo "\n===========================================\n";
    echo "✓ 初始化完成！\n";
    echo "===========================================\n";
    echo "\n管理员账号: admin\n";
    echo "管理员密码: admin123\n\n";
    
} catch (PDOException $e) {
    echo "✗ 错误: " . $e->getMessage() . "\n";
    exit(1);
}
