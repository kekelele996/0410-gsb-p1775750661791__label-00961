<?php

namespace Tests;

require_once __DIR__ . '/TestCase.php';

/**
 * 技能模块测试
 */
class SkillTest extends TestCase
{
    private ?int $createdId = null;

    protected function setUp(): void
    {
        $this->login();
    }

    protected function tearDown(): void
    {
        if ($this->createdId) {
            $this->delete("/api/skills/{$this->createdId}");
        }
    }

    public function testGetSkillDefaults(): void
    {
        $response = $this->get('/api/skill-defaults');

        $this->assertSuccess($response);
        $this->assertArrayHasKey('damage_target', $response['body']['data']);
        $this->assertArrayHasKey('cost_target', $response['body']['data']);
        $this->assertArrayHasKey('damage_formula', $response['body']['data']);
        $this->assertArrayHasKey('cost_formula', $response['body']['data']);
    }

    public function testUpdateSkillDefaults(): void
    {
        $response = $this->put('/api/skill-defaults', [
            'damage_target' => 'hp',
            'cost_target' => 'mp',
            'damage_formula' => 'attack * 2 - target.defense',
            'cost_formula' => '15'
        ]);

        $this->assertSuccess($response);
        $this->assertEquals('attack * 2 - target.defense', $response['body']['data']['damage_formula']);
    }

    public function testListSkills(): void
    {
        $response = $this->get('/api/skills');

        $this->assertSuccess($response);
        $this->assertTrue(is_array($response['body']['data']));
    }

    public function testCreateSkill(): void
    {
        $code = 'test_skill_' . time();
        $response = $this->post('/api/skills', [
            'name' => '测试技能',
            'code' => $code,
            'type' => 'active',
            'description' => '这是一个测试技能',
            'damage_target' => 'hp',
            'cost_target' => 'mp',
            'damage_formula' => 'attack * 3',
            'cost_formula' => '20',
            'cooldown' => 5,
            'sort_order' => 99
        ]);

        $this->assertSuccess($response);
        $this->assertEquals($code, $response['body']['data']['code']);
        $this->assertEquals('active', $response['body']['data']['type']);
        $this->createdId = $response['body']['data']['id'];
    }

    public function testCreatePassiveSkill(): void
    {
        $code = 'test_passive_' . time();
        $response = $this->post('/api/skills', [
            'name' => '被动技能',
            'code' => $code,
            'type' => 'passive',
            'description' => '被动增加属性'
        ]);

        $this->assertSuccess($response);
        $this->assertEquals('passive', $response['body']['data']['type']);
        $this->createdId = $response['body']['data']['id'];
    }

    public function testUpdateSkill(): void
    {
        $code = 'test_update_skill_' . time();
        $createResponse = $this->post('/api/skills', [
            'name' => '原始技能',
            'code' => $code,
            'type' => 'active'
        ]);
        $this->createdId = $createResponse['body']['data']['id'];

        $response = $this->put("/api/skills/{$this->createdId}", [
            'name' => '更新后技能',
            'cooldown' => 10
        ]);

        $this->assertSuccess($response);
        $this->assertEquals('更新后技能', $response['body']['data']['name']);
    }

    public function testDeleteSkill(): void
    {
        $code = 'test_delete_skill_' . time();
        $createResponse = $this->post('/api/skills', [
            'name' => '待删除技能',
            'code' => $code,
            'type' => 'active'
        ]);
        $id = $createResponse['body']['data']['id'];

        $response = $this->delete("/api/skills/{$id}");

        $this->assertSuccess($response);
        $this->createdId = null;
    }
}
