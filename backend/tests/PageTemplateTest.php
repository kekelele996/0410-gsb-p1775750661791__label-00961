<?php

namespace Tests;

require_once __DIR__ . '/TestCase.php';

/**
 * 页面模板模块测试
 */
class PageTemplateTest extends TestCase
{
    private ?int $createdId = null;

    protected function setUp(): void
    {
        $this->login();
    }

    protected function tearDown(): void
    {
        if ($this->createdId) {
            $this->delete("/api/page-templates/{$this->createdId}");
        }
    }

    public function testListPageTemplates(): void
    {
        $response = $this->get('/api/page-templates');

        $this->assertSuccess($response);
        $this->assertTrue(is_array($response['body']['data']));
        $this->assertGreaterThan(0, count($response['body']['data']));
    }

    public function testCreatePageTemplate(): void
    {
        $code = 'test_template_' . time();
        $response = $this->post('/api/page-templates', [
            'code' => $code,
            'name' => '测试模板',
            'content' => '欢迎 {{player_name}}！\n当前等级：{{level}}',
            'variables' => ['player_name', 'level'],
            'description' => '测试用模板'
        ]);

        $this->assertSuccess($response);
        $this->assertEquals($code, $response['body']['data']['code']);
        $this->createdId = $response['body']['data']['id'];
    }

    public function testCreatePageTemplateValidation(): void
    {
        $response = $this->post('/api/page-templates', [
            'code' => '', // 空代码应该失败
            'name' => '测试'
        ]);

        $this->assertStatusCode(422, $response);
    }

    public function testUpdatePageTemplate(): void
    {
        // 先创建
        $code = 'test_update_tpl_' . time();
        $createResponse = $this->post('/api/page-templates', [
            'code' => $code,
            'name' => '原始模板',
            'content' => '原始内容'
        ]);
        $this->createdId = $createResponse['body']['data']['id'];

        // 再更新
        $response = $this->put("/api/page-templates/{$this->createdId}", [
            'name' => '更新后模板',
            'content' => '更新后内容 {{new_var}}'
        ]);

        $this->assertSuccess($response);
        $this->assertEquals('更新后模板', $response['body']['data']['name']);
    }

    public function testDeletePageTemplate(): void
    {
        // 先创建
        $code = 'test_delete_tpl_' . time();
        $createResponse = $this->post('/api/page-templates', [
            'code' => $code,
            'name' => '待删除模板',
            'content' => '内容'
        ]);
        $id = $createResponse['body']['data']['id'];

        // 再删除
        $response = $this->delete("/api/page-templates/{$id}");

        $this->assertSuccess($response);
        $this->createdId = null;
    }

    public function testCannotDeleteSystemTemplate(): void
    {
        // 获取系统模板
        $listResponse = $this->get('/api/page-templates');
        $systemTemplate = null;
        
        foreach ($listResponse['body']['data'] as $tpl) {
            if (isset($tpl['is_system']) && $tpl['is_system'] == 1) {
                $systemTemplate = $tpl;
                break;
            }
        }

        if (!$systemTemplate) {
            return; // 没有系统模板则跳过
        }

        // 尝试删除系统模板应该失败
        $response = $this->delete("/api/page-templates/{$systemTemplate['id']}");
        $this->assertStatusCode(400, $response);
    }
}
