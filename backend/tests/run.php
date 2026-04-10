#!/usr/bin/env php
<?php
/**
 * 测试运行器
 * 
 * Usage: php tests/run.php [TestClassName]
 * Example: php tests/run.php AuthTest
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/TestCase.php';

$testClasses = [
    'HealthTest',
    'AuthTest',
    'GameInfoTest',
    'AttributeTest',
    'SkillTest',
    'MapTest',
    'ItemTest',
    'NpcTest',
    'QuestTest',
    'PlayerTest',
    'LogTest',
    'PageTemplateTest',
    'EquipmentCategoryTest',
    'EventTest',
    'IntegrationTest',
];

// 如果指定了特定测试类
if (isset($argv[1])) {
    $testClasses = [$argv[1]];
}

echo "\n";
echo "╔══════════════════════════════════════════════════════════════╗\n";
echo "║           WAP游戏开发平台 - 后端API测试                      ║\n";
echo "╚══════════════════════════════════════════════════════════════╝\n";
echo "\n";

$startTime = microtime(true);
$allResults = [];
$totalPassed = 0;
$totalFailed = 0;

foreach ($testClasses as $className) {
    $file = __DIR__ . "/{$className}.php";
    if (!file_exists($file)) {
        echo "⚠ Test file not found: {$file}\n";
        continue;
    }

    require_once $file;
    $fullClassName = "Tests\\{$className}";
    
    if (!class_exists($fullClassName)) {
        echo "⚠ Test class not found: {$fullClassName}\n";
        continue;
    }

    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "▶ Running {$className}\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";

    try {
        $test = new $fullClassName();
        $results = $test->run();
        
        foreach ($results as $name => $result) {
            $allResults["{$className}::{$name}"] = $result;
            if ($result['status'] === 'PASS') {
                $totalPassed++;
            } else {
                $totalFailed++;
            }
        }
    } catch (\Exception $e) {
        echo "  ✗ Error running {$className}: {$e->getMessage()}\n";
        $totalFailed++;
    }

    echo "\n";
}

$duration = round(microtime(true) - $startTime, 2);

echo "══════════════════════════════════════════════════════════════════\n";
echo "                         测试结果汇总                              \n";
echo "══════════════════════════════════════════════════════════════════\n";
echo "\n";
echo "  总计: " . ($totalPassed + $totalFailed) . " 个测试\n";
echo "  通过: {$totalPassed} ✓\n";
echo "  失败: {$totalFailed} ✗\n";
echo "  耗时: {$duration}s\n";
echo "\n";

if ($totalFailed > 0) {
    echo "失败的测试:\n";
    foreach ($allResults as $name => $result) {
        if ($result['status'] === 'FAIL') {
            echo "  ✗ {$name}\n";
            echo "    {$result['message']}\n";
        }
    }
    echo "\n";
    exit(1);
}

echo "所有测试通过! ✓\n\n";
exit(0);
