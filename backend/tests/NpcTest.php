<?php

namespace Tests;

require_once __DIR__ . '/TestCase.php';

/**
 * NPC模块测试
 */
class NpcTest extends TestCase
{
    private ?int $createdId = null;

    protected function setUp(): void
    {
        $this->login();
    }

    protected function tearDown(): void
    {
        if ($this->createdId) {
            $this->delete("/api/npcs/{$this->createdId}");
        }
    }

    public function testListNpcs(): void
    {
        $response = $this->get('/api/npcs');

        $this->assertSuccess($response);
        $this->assertTrue(is_array($response['body']['data']));
    }

    public function testCreateNpc(): void
    {
        $response = $this->post('/api/npcs', [
            'name' => '测试NPC_' . time(),
            'type' => 'npc',
            'description' => '一个友好的NPC',
            'dialog' => [
                'greeting' => '你好，冒险者！',
                'shop' => true
            ]
        ]);

        $this->assertSuccess($response);
        $this->assertEquals('npc', $response['body']['data']['type']);
        $this->createdId = $response['body']['data']['id'];
    }

    public function testCreateMonster(): void
    {
        $response = $this->post('/api/npcs', [
            'name' => '测试怪物_' . time(),
            'type' => 'monster',
            'description' => '一只凶猛的怪物',
            'attributes' => [
                'hp' => 100,
                'attack' => 15,
                'defense' => 5,
                'exp' => 50
            ],
            'drops' => [
                ['item_id' => 1, 'rate' => 0.5, 'min' => 1, 'max' => 2]
            ],
            'respawn_time' => 60
        ]);

        $this->assertSuccess($response);
        $this->assertEquals('monster', $response['body']['data']['type']);
        $this->createdId = $response['body']['data']['id'];
    }

    public function testCreateBoss(): void
    {
        $response = $this->post('/api/npcs', [
            'name' => '测试Boss_' . time(),
            'type' => 'boss',
            'description' => '强大的Boss',
            'attributes' => [
                'hp' => 5000,
                'attack' => 100,
                'defense' => 50,
                'exp' => 1000
            ],
            'respawn_time' => 3600
        ]);

        $this->assertSuccess($response);
        $this->assertEquals('boss', $response['body']['data']['type']);
        $this->createdId = $response['body']['data']['id'];
    }

    public function testFilterNpcsByType(): void
    {
        $response = $this->get('/api/npcs', ['type' => 'npc']);

        $this->assertSuccess($response);
        foreach ($response['body']['data'] as $npc) {
            $this->assertEquals('npc', $npc['type']);
        }
    }

    public function testFilterNpcsByMap(): void
    {
        // 获取地图列表
        $mapsResponse = $this->get('/api/maps');
        if (empty($mapsResponse['body']['data'])) {
            return; // 没有地图则跳过
        }
        
        $mapId = $mapsResponse['body']['data'][0]['id'];
        $response = $this->get('/api/npcs', ['map_id' => $mapId]);

        $this->assertSuccess($response);
    }

    public function testUpdateNpc(): void
    {
        $createResponse = $this->post('/api/npcs', [
            'name' => '原始NPC_' . time(),
            'type' => 'npc'
        ]);
        $this->createdId = $createResponse['body']['data']['id'];

        $response = $this->put("/api/npcs/{$this->createdId}", [
            'name' => '更新后NPC',
            'description' => '更新后的描述'
        ]);

        $this->assertSuccess($response);
        $this->assertEquals('更新后NPC', $response['body']['data']['name']);
    }

    public function testDeleteNpc(): void
    {
        $createResponse = $this->post('/api/npcs', [
            'name' => '待删除NPC_' . time(),
            'type' => 'monster'
        ]);
        $id = $createResponse['body']['data']['id'];

        $response = $this->delete("/api/npcs/{$id}");

        $this->assertSuccess($response);
        $this->createdId = null;
    }
}
