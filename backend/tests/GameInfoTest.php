<?php

namespace Tests;

require_once __DIR__ . '/TestCase.php';

/**
 * 游戏信息模块测试
 */
class GameInfoTest extends TestCase
{
    protected function setUp(): void
    {
        $this->login();
    }

    public function testGetGameInfo(): void
    {
        $response = $this->get('/api/game-info');

        $this->assertSuccess($response);
        $this->assertArrayHasKey('name', $response['body']['data']);
        $this->assertArrayHasKey('description', $response['body']['data']);
        $this->assertArrayHasKey('level_formula', $response['body']['data']);
    }

    public function testUpdateGameInfo(): void
    {
        $newName = '测试游戏_' . time();
        $response = $this->put('/api/game-info', [
            'name' => $newName,
            'description' => '这是测试描述',
            'level_formula' => 'exp >= level * 150',
            'settings' => ['max_level' => 200]
        ]);

        $this->assertSuccess($response);
        $this->assertEquals($newName, $response['body']['data']['name']);
    }

    public function testUpdateGameInfoValidation(): void
    {
        $response = $this->put('/api/game-info', [
            'name' => '', // 空名称应该失败
            'description' => '测试'
        ]);

        $this->assertStatusCode(422, $response);
    }
}
