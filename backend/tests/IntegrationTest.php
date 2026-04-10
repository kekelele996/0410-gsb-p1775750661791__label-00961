<?php

namespace Tests;

require_once __DIR__ . '/TestCase.php';

/**
 * 集成测试 - 测试完整的业务流程
 */
class IntegrationTest extends TestCase
{
    private array $createdResources = [];

    protected function setUp(): void
    {
        $this->login();
    }

    protected function tearDown(): void
    {
        // 按创建顺序的逆序清理资源
        foreach (array_reverse($this->createdResources) as $resource) {
            $this->delete($resource['endpoint']);
        }
    }

    /**
     * 测试完整的游戏配置流程
     */
    public function testCompleteGameSetupFlow(): void
    {
        // 1. 更新游戏信息
        $gameResponse = $this->put('/api/game-info', [
            'name' => '集成测试游戏_' . time(),
            'description' => '这是一个集成测试',
            'level_formula' => 'exp >= level * 100'
        ]);
        $this->assertSuccess($gameResponse);

        // 2. 创建属性
        $attrCode = 'test_int_attr_' . time();
        $attrResponse = $this->post('/api/attributes', [
            'code' => $attrCode,
            'name' => '测试属性',
            'default_value' => '100',
            'formula' => 'base + level * 10'
        ]);
        $this->assertSuccess($attrResponse);
        $this->createdResources[] = ['endpoint' => "/api/attributes/{$attrResponse['body']['data']['id']}"];

        // 3. 创建技能
        $skillCode = 'test_int_skill_' . time();
        $skillResponse = $this->post('/api/skills', [
            'name' => '测试技能',
            'code' => $skillCode,
            'type' => 'active',
            'damage_formula' => 'attack * 2',
            'cost_formula' => '10'
        ]);
        $this->assertSuccess($skillResponse);
        $this->createdResources[] = ['endpoint' => "/api/skills/{$skillResponse['body']['data']['id']}"];

        // 4. 创建地图
        $mapResponse = $this->post('/api/maps', [
            'name' => '测试地图_' . time(),
            'description' => '集成测试地图',
            'level_required' => 1
        ]);
        $this->assertSuccess($mapResponse);
        $mapId = $mapResponse['body']['data']['id'];
        $this->createdResources[] = ['endpoint' => "/api/maps/{$mapId}"];

        // 5. 创建物品分类
        $catResponse = $this->post('/api/item-categories', [
            'name' => '测试分类_' . time(),
            'type' => 'consumable'
        ]);
        $this->assertSuccess($catResponse);
        $catId = $catResponse['body']['data']['id'];
        $this->createdResources[] = ['endpoint' => "/api/item-categories/{$catId}"];

        // 6. 创建物品
        $itemCode = 'test_int_item_' . time();
        $itemResponse = $this->post('/api/items', [
            'name' => '测试物品',
            'code' => $itemCode,
            'category_id' => $catId,
            'effect_formula' => 'hp + 50',
            'price_buy' => 100
        ]);
        $this->assertSuccess($itemResponse);
        $this->createdResources[] = ['endpoint' => "/api/items/{$itemResponse['body']['data']['id']}"];

        // 7. 创建NPC
        $npcResponse = $this->post('/api/npcs', [
            'name' => '测试NPC_' . time(),
            'type' => 'npc',
            'map_id' => $mapId,
            'dialog' => ['greeting' => '你好！']
        ]);
        $this->assertSuccess($npcResponse);
        $this->createdResources[] = ['endpoint' => "/api/npcs/{$npcResponse['body']['data']['id']}"];

        // 8. 创建任务
        $questResponse = $this->post('/api/quests', [
            'name' => '测试任务_' . time(),
            'type' => 'main',
            'description' => '集成测试任务',
            'npc_id' => $npcResponse['body']['data']['id']
        ]);
        $this->assertSuccess($questResponse);
        $this->createdResources[] = ['endpoint' => "/api/quests/{$questResponse['body']['data']['id']}"];

        // 验证所有资源都已创建
        $this->assertGreaterThan(5, count($this->createdResources));
    }

    /**
     * 测试地图层级结构
     */
    public function testMapHierarchy(): void
    {
        // 创建父地图
        $parentResponse = $this->post('/api/maps', [
            'name' => '父地图_' . time(),
            'description' => '这是父地图'
        ]);
        $this->assertSuccess($parentResponse);
        $parentId = $parentResponse['body']['data']['id'];
        $this->createdResources[] = ['endpoint' => "/api/maps/{$parentId}"];

        // 创建子地图
        $child1Response = $this->post('/api/maps', [
            'name' => '子地图1_' . time(),
            'parent_id' => $parentId
        ]);
        $this->assertSuccess($child1Response);
        $child1Id = $child1Response['body']['data']['id'];
        $this->createdResources[] = ['endpoint' => "/api/maps/{$child1Id}"];

        $child2Response = $this->post('/api/maps', [
            'name' => '子地图2_' . time(),
            'parent_id' => $parentId
        ]);
        $this->assertSuccess($child2Response);
        $child2Id = $child2Response['body']['data']['id'];
        $this->createdResources[] = ['endpoint' => "/api/maps/{$child2Id}"];

        // 获取地图树
        $treeResponse = $this->get('/api/maps/tree');
        $this->assertSuccess($treeResponse);

        // 验证树结构
        $found = false;
        foreach ($treeResponse['body']['data'] as $map) {
            if ($map['id'] == $parentId) {
                $found = true;
                $this->assertArrayHasKey('children', $map);
                $this->assertCount(2, $map['children']);
                break;
            }
        }
        $this->assertTrue($found, '应该在树中找到父地图');
    }

    /**
     * 测试物品和分类关联
     */
    public function testItemCategoryRelation(): void
    {
        // 创建分类
        $catResponse = $this->post('/api/item-categories', [
            'name' => '关联测试分类_' . time(),
            'type' => 'equipment'
        ]);
        $this->assertSuccess($catResponse);
        $catId = $catResponse['body']['data']['id'];
        $this->createdResources[] = ['endpoint' => "/api/item-categories/{$catId}"];

        // 创建多个物品
        $itemIds = [];
        for ($i = 1; $i <= 3; $i++) {
            $itemResponse = $this->post('/api/items', [
                'name' => "关联测试物品{$i}_" . time(),
                'code' => "rel_test_item_{$i}_" . time(),
                'category_id' => $catId
            ]);
            $this->assertSuccess($itemResponse);
            $itemIds[] = $itemResponse['body']['data']['id'];
            $this->createdResources[] = ['endpoint' => "/api/items/{$itemResponse['body']['data']['id']}"];
        }

        // 按分类筛选物品
        $filterResponse = $this->get('/api/items', ['category_id' => $catId]);
        $this->assertSuccess($filterResponse);
        $this->assertGreaterThan(0, count($filterResponse['body']['data']));

        // 验证筛选结果
        foreach ($filterResponse['body']['data'] as $item) {
            $this->assertEquals($catId, $item['category_id']);
        }
    }

    /**
     * 测试操作日志记录
     */
    public function testOperationLogging(): void
    {
        // 执行一些操作
        $attrCode = 'log_test_attr_' . time();
        $attrResponse = $this->post('/api/attributes', [
            'code' => $attrCode,
            'name' => '日志测试属性',
            'default_value' => '50'
        ]);
        $this->assertSuccess($attrResponse);
        $attrId = $attrResponse['body']['data']['id'];
        $this->createdResources[] = ['endpoint' => "/api/attributes/{$attrId}"];

        // 更新属性
        $updateResponse = $this->put("/api/attributes/{$attrId}", [
            'name' => '更新后的日志测试属性'
        ]);
        $this->assertSuccess($updateResponse);

        // 检查操作日志
        $logsResponse = $this->get('/api/logs/operations', ['module' => 'attribute']);
        $this->assertStatusCode(200, $logsResponse);
        $this->assertGreaterThan(0, count($logsResponse['body']['data']));
    }

    /**
     * 测试系统统计
     */
    public function testSystemStats(): void
    {
        $response = $this->get('/api/logs/stats');
        $this->assertSuccess($response);
        
        $stats = $response['body']['data'];
        $this->assertArrayHasKey('players', $stats);
        $this->assertArrayHasKey('items', $stats);
        $this->assertArrayHasKey('npcs', $stats);
        $this->assertArrayHasKey('maps', $stats);
        $this->assertArrayHasKey('skills', $stats);
        $this->assertArrayHasKey('quests', $stats);
        $this->assertArrayHasKey('operations_today', $stats);
    }
}
