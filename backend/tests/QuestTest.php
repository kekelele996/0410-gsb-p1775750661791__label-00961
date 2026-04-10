<?php

namespace Tests;

require_once __DIR__ . '/TestCase.php';

/**
 * 任务模块测试
 */
class QuestTest extends TestCase
{
    private ?int $createdId = null;

    protected function setUp(): void
    {
        $this->login();
    }

    protected function tearDown(): void
    {
        if ($this->createdId) {
            $this->delete("/api/quests/{$this->createdId}");
        }
    }

    public function testListQuests(): void
    {
        $response = $this->get('/api/quests');

        $this->assertSuccess($response);
        $this->assertTrue(is_array($response['body']['data']));
    }

    public function testListQuestsByType(): void
    {
        $response = $this->get('/api/quests', ['type' => 'main']);

        $this->assertSuccess($response);
        foreach ($response['body']['data'] as $quest) {
            $this->assertEquals('main', $quest['type']);
        }
    }

    public function testCreateMainQuest(): void
    {
        $response = $this->post('/api/quests', [
            'name' => '测试主线任务_' . time(),
            'description' => '这是一个测试主线任务',
            'type' => 'main',
            'level_required' => 1,
            'conditions' => [
                ['type' => 'kill', 'target' => 'monster', 'count' => 5]
            ],
            'rewards' => [
                ['type' => 'exp', 'amount' => 100],
                ['type' => 'gold', 'amount' => 50]
            ]
        ]);

        $this->assertSuccess($response);
        $this->assertEquals('main', $response['body']['data']['type']);
        $this->createdId = $response['body']['data']['id'];
    }

    public function testCreateSideQuest(): void
    {
        $response = $this->post('/api/quests', [
            'name' => '测试支线任务_' . time(),
            'description' => '这是一个测试支线任务',
            'type' => 'side',
            'level_required' => 5
        ]);

        $this->assertSuccess($response);
        $this->assertEquals('side', $response['body']['data']['type']);
        $this->createdId = $response['body']['data']['id'];
    }

    public function testCreateDailyQuest(): void
    {
        $response = $this->post('/api/quests', [
            'name' => '测试日常任务_' . time(),
            'description' => '每日可重复完成',
            'type' => 'daily',
            'level_required' => 1
        ]);

        $this->assertSuccess($response);
        $this->assertEquals('daily', $response['body']['data']['type']);
        $this->createdId = $response['body']['data']['id'];
    }

    public function testCreateQuestValidation(): void
    {
        $response = $this->post('/api/quests', [
            'name' => '', // 空名称应该失败
            'type' => 'main'
        ]);

        $this->assertStatusCode(422, $response);
    }

    public function testUpdateQuest(): void
    {
        // 先创建
        $createResponse = $this->post('/api/quests', [
            'name' => '原始任务_' . time(),
            'type' => 'main'
        ]);
        $this->createdId = $createResponse['body']['data']['id'];

        // 再更新
        $response = $this->put("/api/quests/{$this->createdId}", [
            'name' => '更新后任务',
            'description' => '更新后的描述',
            'level_required' => 10
        ]);

        $this->assertSuccess($response);
        $this->assertEquals('更新后任务', $response['body']['data']['name']);
        $this->assertEquals(10, $response['body']['data']['level_required']);
    }

    public function testDeleteQuest(): void
    {
        // 先创建
        $createResponse = $this->post('/api/quests', [
            'name' => '待删除任务_' . time(),
            'type' => 'side'
        ]);
        $id = $createResponse['body']['data']['id'];

        // 再删除
        $response = $this->delete("/api/quests/{$id}");

        $this->assertSuccess($response);
        $this->createdId = null;
    }

    public function testQuestWithPrerequisite(): void
    {
        // 创建前置任务
        $preQuestResponse = $this->post('/api/quests', [
            'name' => '前置任务_' . time(),
            'type' => 'main'
        ]);
        $preQuestId = $preQuestResponse['body']['data']['id'];

        // 创建依赖前置任务的任务
        $response = $this->post('/api/quests', [
            'name' => '后续任务_' . time(),
            'type' => 'main',
            'pre_quest_id' => $preQuestId
        ]);

        $this->assertSuccess($response);
        $this->assertEquals($preQuestId, $response['body']['data']['pre_quest_id']);
        
        // 清理
        $this->delete("/api/quests/{$response['body']['data']['id']}");
        $this->delete("/api/quests/{$preQuestId}");
    }
}
