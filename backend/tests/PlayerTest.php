<?php

namespace Tests;

require_once __DIR__ . '/TestCase.php';

/**
 * 玩家模块测试
 */
class PlayerTest extends TestCase
{
    protected function setUp(): void
    {
        $this->login();
    }

    public function testListPlayers(): void
    {
        $response = $this->get('/api/players');

        $this->assertSuccess($response);
        $this->assertTrue(is_array($response['body']['data']));
    }

    public function testListPlayersWithPagination(): void
    {
        $response = $this->get('/api/players', ['page' => 1, 'page_size' => 10]);

        $this->assertStatusCode(200, $response);
        $this->assertArrayHasKey('data', $response['body']);
        $this->assertArrayHasKey('total', $response['body']);
        $this->assertArrayHasKey('page', $response['body']);
    }

    public function testSearchPlayers(): void
    {
        $response = $this->get('/api/players', ['keyword' => 'test']);

        $this->assertSuccess($response);
        $this->assertTrue(is_array($response['body']['data']));
    }

    public function testGetPlayerNotFound(): void
    {
        $response = $this->get('/api/players/999999');

        $this->assertStatusCode(404, $response);
    }
}
