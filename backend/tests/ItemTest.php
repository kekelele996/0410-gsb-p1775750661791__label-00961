<?php

namespace Tests;

require_once __DIR__ . '/TestCase.php';

/**
 * 物品模块测试
 */
class ItemTest extends TestCase
{
    private ?int $categoryId = null;
    private ?int $itemId = null;

    protected function setUp(): void
    {
        $this->login();
        
        // 创建测试分类
        $response = $this->post('/api/item-categories', [
            'name' => '测试分类_' . time(),
            'type' => 'consumable'
        ]);
        $this->categoryId = $response['body']['data']['id'];
    }

    protected function tearDown(): void
    {
        if ($this->itemId) {
            $this->delete("/api/items/{$this->itemId}");
        }
        if ($this->categoryId) {
            $this->delete("/api/item-categories/{$this->categoryId}");
        }
    }

    public function testListItemCategories(): void
    {
        $response = $this->get('/api/item-categories');

        $this->assertSuccess($response);
        $this->assertTrue(is_array($response['body']['data']));
    }

    public function testListItems(): void
    {
        $response = $this->get('/api/items');

        $this->assertSuccess($response);
        $this->assertTrue(is_array($response['body']['data']));
    }

    public function testCreateConsumableItem(): void
    {
        $code = 'test_potion_' . time();
        $response = $this->post('/api/items', [
            'name' => '测试药水',
            'code' => $code,
            'category_id' => $this->categoryId,
            'description' => '恢复生命值',
            'effect_formula' => 'hp + 100',
            'price_buy' => 50,
            'price_sell' => 25,
            'stackable' => 1,
            'level_required' => 1
        ]);

        $this->assertSuccess($response);
        $this->assertEquals($code, $response['body']['data']['code']);
        $this->assertEquals('hp + 100', $response['body']['data']['effect_formula']);
        $this->itemId = $response['body']['data']['id'];
    }

    public function testCreateEquipmentItem(): void
    {
        // 创建装备分类
        $catResponse = $this->post('/api/item-categories', [
            'name' => '装备分类_' . time(),
            'type' => 'equipment'
        ]);
        $equipCatId = $catResponse['body']['data']['id'];

        $code = 'test_sword_' . time();
        $response = $this->post('/api/items', [
            'name' => '测试剑',
            'code' => $code,
            'category_id' => $equipCatId,
            'description' => '一把普通的剑',
            'attributes' => ['attack' => 10, 'speed' => 2],
            'price_buy' => 200,
            'price_sell' => 100,
            'stackable' => 0,
            'level_required' => 5
        ]);

        $this->assertSuccess($response);
        $this->assertEquals(0, $response['body']['data']['stackable']);
        
        // 清理
        $this->delete("/api/items/{$response['body']['data']['id']}");
        $this->delete("/api/item-categories/{$equipCatId}");
    }

    public function testUpdateItem(): void
    {
        $code = 'test_update_item_' . time();
        $createResponse = $this->post('/api/items', [
            'name' => '原始物品',
            'code' => $code,
            'category_id' => $this->categoryId,
            'price_buy' => 100
        ]);
        $this->itemId = $createResponse['body']['data']['id'];

        $response = $this->put("/api/items/{$this->itemId}", [
            'name' => '更新后物品',
            'price_buy' => 200,
            'effect_formula' => 'mp + 50'
        ]);

        $this->assertSuccess($response);
        $this->assertEquals('更新后物品', $response['body']['data']['name']);
        $this->assertEquals(200, $response['body']['data']['price_buy']);
    }

    public function testFilterItemsByCategory(): void
    {
        // 创建物品
        $code = 'test_filter_' . time();
        $createResponse = $this->post('/api/items', [
            'name' => '筛选测试物品',
            'code' => $code,
            'category_id' => $this->categoryId
        ]);
        $this->itemId = $createResponse['body']['data']['id'];

        // 按分类筛选
        $response = $this->get('/api/items', ['category_id' => $this->categoryId]);

        $this->assertSuccess($response);
        $found = false;
        foreach ($response['body']['data'] as $item) {
            if ($item['id'] == $this->itemId) {
                $found = true;
                break;
            }
        }
        $this->assertTrue($found, 'Created item should be in filtered results');
    }
}
