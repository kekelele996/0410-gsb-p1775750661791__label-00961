<?php

namespace Tests;

require_once __DIR__ . '/TestCase.php';

/**
 * 装备类别模块测试
 */
class EquipmentCategoryTest extends TestCase
{
    private ?int $createdId = null;

    protected function setUp(): void
    {
        $this->login();
    }

    protected function tearDown(): void
    {
        if ($this->createdId) {
            $this->delete("/api/equipment-categories/{$this->createdId}");
        }
    }

    public function testListEquipmentCategories(): void
    {
        $response = $this->get('/api/equipment-categories');

        $this->assertSuccess($response);
        $this->assertTrue(is_array($response['body']['data']));
        $this->assertGreaterThan(0, count($response['body']['data']));
    }

    public function testListByType(): void
    {
        $response = $this->get('/api/equipment-categories', ['type' => 'weapon']);

        $this->assertSuccess($response);
        foreach ($response['body']['data'] as $cat) {
            $this->assertEquals('weapon', $cat['type']);
        }
    }

    public function testCreateWeaponCategory(): void
    {
        $response = $this->post('/api/equipment-categories', [
            'name' => '测试武器类_' . time(),
            'type' => 'weapon',
            'slot' => 'main_hand',
            'description' => '测试武器类别'
        ]);

        $this->assertSuccess($response);
        $this->assertEquals('weapon', $response['body']['data']['type']);
        $this->createdId = $response['body']['data']['id'];
    }

    public function testCreateArmorCategory(): void
    {
        $response = $this->post('/api/equipment-categories', [
            'name' => '测试防具类_' . time(),
            'type' => 'armor',
            'slot' => 'body',
            'description' => '测试防具类别'
        ]);

        $this->assertSuccess($response);
        $this->assertEquals('armor', $response['body']['data']['type']);
        $this->createdId = $response['body']['data']['id'];
    }

    public function testUpdateEquipmentCategory(): void
    {
        // 先创建
        $createResponse = $this->post('/api/equipment-categories', [
            'name' => '原始类别_' . time(),
            'type' => 'weapon',
            'slot' => 'main_hand'
        ]);
        $this->createdId = $createResponse['body']['data']['id'];

        // 再更新
        $response = $this->put("/api/equipment-categories/{$this->createdId}", [
            'name' => '更新后类别',
            'description' => '更新后的描述'
        ]);

        $this->assertSuccess($response);
        $this->assertEquals('更新后类别', $response['body']['data']['name']);
    }

    public function testDeleteEquipmentCategory(): void
    {
        // 先创建
        $createResponse = $this->post('/api/equipment-categories', [
            'name' => '待删除类别_' . time(),
            'type' => 'armor',
            'slot' => 'head'
        ]);
        $id = $createResponse['body']['data']['id'];

        // 再删除
        $response = $this->delete("/api/equipment-categories/{$id}");

        $this->assertSuccess($response);
        $this->createdId = null;
    }
}
