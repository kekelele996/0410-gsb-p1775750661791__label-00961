<?php

namespace Tests;

require_once __DIR__ . '/TestCase.php';

/**
 * 属性定义模块测试
 */
class AttributeTest extends TestCase
{
    private ?int $createdId = null;

    protected function setUp(): void
    {
        $this->login();
    }

    protected function tearDown(): void
    {
        // 清理测试数据
        if ($this->createdId) {
            $this->delete("/api/attributes/{$this->createdId}");
        }
    }

    public function testListAttributes(): void
    {
        $response = $this->get('/api/attributes');

        $this->assertSuccess($response);
        $this->assertTrue(is_array($response['body']['data']));
        $this->assertGreaterThan(0, count($response['body']['data']));
    }

    public function testCreateAttribute(): void
    {
        $code = 'test_attr_' . time();
        $response = $this->post('/api/attributes', [
            'code' => $code,
            'name' => '测试属性',
            'default_value' => '100',
            'formula' => 'base + level * 5',
            'description' => '测试用属性',
            'sort_order' => 99
        ]);

        $this->assertSuccess($response);
        $this->assertEquals($code, $response['body']['data']['code']);
        $this->createdId = $response['body']['data']['id'];
    }

    public function testCreateAttributeValidation(): void
    {
        $response = $this->post('/api/attributes', [
            'code' => '', // 空代码应该失败
            'name' => '测试'
        ]);

        $this->assertStatusCode(422, $response);
    }

    public function testUpdateAttribute(): void
    {
        // 先创建
        $code = 'test_update_' . time();
        $createResponse = $this->post('/api/attributes', [
            'code' => $code,
            'name' => '原始名称',
            'default_value' => '50'
        ]);
        $this->createdId = $createResponse['body']['data']['id'];

        // 再更新
        $response = $this->put("/api/attributes/{$this->createdId}", [
            'name' => '更新后名称',
            'default_value' => '200'
        ]);

        $this->assertSuccess($response);
        $this->assertEquals('更新后名称', $response['body']['data']['name']);
        $this->assertEquals('200', $response['body']['data']['default_value']);
    }

    public function testDeleteAttribute(): void
    {
        // 先创建
        $code = 'test_delete_' . time();
        $createResponse = $this->post('/api/attributes', [
            'code' => $code,
            'name' => '待删除属性',
            'default_value' => '0'
        ]);
        $id = $createResponse['body']['data']['id'];

        // 再删除
        $response = $this->delete("/api/attributes/{$id}");

        $this->assertSuccess($response);
        $this->createdId = null; // 已删除，不需要清理
    }
}
