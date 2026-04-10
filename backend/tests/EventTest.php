<?php

namespace Tests;

require_once __DIR__ . '/TestCase.php';

/**
 * 公共事件模块测试
 */
class EventTest extends TestCase
{
    private ?int $createdId = null;

    protected function setUp(): void
    {
        $this->login();
    }

    protected function tearDown(): void
    {
        if ($this->createdId) {
            $this->delete("/api/events/{$this->createdId}");
        }
    }

    public function testListEvents(): void
    {
        $response = $this->get('/api/events');

        $this->assertSuccess($response);
        $this->assertTrue(is_array($response['body']['data']));
    }

    public function testCreateManualEvent(): void
    {
        $code = 'test_event_' . time();
        $response = $this->post('/api/events', [
            'name' => '测试手动事件',
            'code' => $code,
            'trigger_type' => 'manual',
            'description' => '手动触发的测试事件',
            'actions' => [
                ['type' => 'message', 'content' => '事件触发了！']
            ]
        ]);

        $this->assertSuccess($response);
        $this->assertEquals($code, $response['body']['data']['code']);
        $this->assertEquals('manual', $response['body']['data']['trigger_type']);
        $this->createdId = $response['body']['data']['id'];
    }

    public function testCreateAutoEvent(): void
    {
        $code = 'test_auto_event_' . time();
        $response = $this->post('/api/events', [
            'name' => '测试自动事件',
            'code' => $code,
            'trigger_type' => 'auto',
            'description' => '自动触发的测试事件'
        ]);

        $this->assertSuccess($response);
        $this->assertEquals('auto', $response['body']['data']['trigger_type']);
        $this->createdId = $response['body']['data']['id'];
    }

    public function testCreateConditionEvent(): void
    {
        $code = 'test_cond_event_' . time();
        $response = $this->post('/api/events', [
            'name' => '测试条件事件',
            'code' => $code,
            'trigger_type' => 'condition',
            'trigger_condition' => 'player.level >= 10',
            'description' => '条件触发的测试事件'
        ]);

        $this->assertSuccess($response);
        $this->assertEquals('condition', $response['body']['data']['trigger_type']);
        $this->createdId = $response['body']['data']['id'];
    }

    public function testUpdateEvent(): void
    {
        // 先创建
        $code = 'test_update_event_' . time();
        $createResponse = $this->post('/api/events', [
            'name' => '原始事件',
            'code' => $code,
            'trigger_type' => 'manual'
        ]);
        $this->createdId = $createResponse['body']['data']['id'];

        // 再更新
        $response = $this->put("/api/events/{$this->createdId}", [
            'name' => '更新后事件',
            'description' => '更新后的描述'
        ]);

        $this->assertSuccess($response);
        $this->assertEquals('更新后事件', $response['body']['data']['name']);
    }

    public function testDeleteEvent(): void
    {
        // 先创建
        $code = 'test_delete_event_' . time();
        $createResponse = $this->post('/api/events', [
            'name' => '待删除事件',
            'code' => $code,
            'trigger_type' => 'manual'
        ]);
        $id = $createResponse['body']['data']['id'];

        // 再删除
        $response = $this->delete("/api/events/{$id}");

        $this->assertSuccess($response);
        $this->createdId = null;
    }
}
