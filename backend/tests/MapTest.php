<?php

namespace Tests;

require_once __DIR__ . '/TestCase.php';

/**
 * 地图模块测试
 */
class MapTest extends TestCase
{
    private array $createdIds = [];

    protected function setUp(): void
    {
        $this->login();
    }

    protected function tearDown(): void
    {
        // 按创建顺序的逆序删除（先删子地图）
        foreach (array_reverse($this->createdIds) as $id) {
            $this->delete("/api/maps/{$id}");
        }
    }

    public function testListMaps(): void
    {
        $response = $this->get('/api/maps');

        $this->assertSuccess($response);
        $this->assertTrue(is_array($response['body']['data']));
    }

    public function testGetMapTree(): void
    {
        $response = $this->get('/api/maps/tree');

        $this->assertSuccess($response);
        $this->assertTrue(is_array($response['body']['data']));
    }

    public function testCreateParentMap(): void
    {
        $response = $this->post('/api/maps', [
            'name' => '测试区域_' . time(),
            'description' => '这是一个测试父地图',
            'level_required' => 1,
            'sort_order' => 99
        ]);

        $this->assertSuccess($response);
        $this->assertNull($response['body']['data']['parent_id']);
        $this->createdIds[] = $response['body']['data']['id'];
    }

    public function testCreateChildMap(): void
    {
        // 先创建父地图
        $parentResponse = $this->post('/api/maps', [
            'name' => '父地图_' . time(),
            'description' => '父地图'
        ]);
        $parentId = $parentResponse['body']['data']['id'];
        $this->createdIds[] = $parentId;

        // 创建子地图
        $response = $this->post('/api/maps', [
            'name' => '子地图_' . time(),
            'parent_id' => $parentId,
            'description' => '这是子地图'
        ]);

        $this->assertSuccess($response);
        $this->assertEquals($parentId, $response['body']['data']['parent_id']);
        $this->createdIds[] = $response['body']['data']['id'];
    }

    public function testMapWithEvents(): void
    {
        $response = $this->post('/api/maps', [
            'name' => '事件地图_' . time(),
            'description' => '带事件的地图',
            'events' => [
                ['type' => 'enter', 'action' => 'show_message', 'message' => '欢迎来到此地']
            ]
        ]);

        $this->assertSuccess($response);
        $this->createdIds[] = $response['body']['data']['id'];
    }

    public function testUpdateMap(): void
    {
        $createResponse = $this->post('/api/maps', [
            'name' => '原始地图_' . time(),
            'description' => '原始描述'
        ]);
        $id = $createResponse['body']['data']['id'];
        $this->createdIds[] = $id;

        $response = $this->put("/api/maps/{$id}", [
            'name' => '更新后地图',
            'level_required' => 10
        ]);

        $this->assertSuccess($response);
        $this->assertEquals('更新后地图', $response['body']['data']['name']);
    }

    public function testDeleteMapWithChildren(): void
    {
        // 创建父地图
        $parentResponse = $this->post('/api/maps', [
            'name' => '有子地图的父_' . time()
        ]);
        $parentId = $parentResponse['body']['data']['id'];
        $this->createdIds[] = $parentId;

        // 创建子地图
        $childResponse = $this->post('/api/maps', [
            'name' => '子地图_' . time(),
            'parent_id' => $parentId
        ]);
        $childId = $childResponse['body']['data']['id'];
        $this->createdIds[] = $childId;

        // 尝试删除父地图应该失败
        $response = $this->delete("/api/maps/{$parentId}");
        $this->assertStatusCode(400, $response);
    }
}
