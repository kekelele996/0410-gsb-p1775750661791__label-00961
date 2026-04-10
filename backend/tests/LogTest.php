<?php

namespace Tests;

require_once __DIR__ . '/TestCase.php';

/**
 * 日志模块测试
 */
class LogTest extends TestCase
{
    protected function setUp(): void
    {
        $this->login();
    }

    public function testGetLogFiles(): void
    {
        $response = $this->get('/api/logs/files');

        $this->assertSuccess($response);
        $this->assertTrue(is_array($response['body']['data']));
    }

    public function testReadLogFile(): void
    {
        // 先获取日志文件列表
        $filesResponse = $this->get('/api/logs/files');
        
        if (empty($filesResponse['body']['data'])) {
            return; // 没有日志文件则跳过
        }

        $filename = $filesResponse['body']['data'][0]['name'];
        $response = $this->get('/api/logs/read', ['file' => $filename, 'lines' => 50]);

        $this->assertSuccess($response);
        $this->assertArrayHasKey('filename', $response['body']['data']);
        $this->assertArrayHasKey('lines', $response['body']['data']);
    }

    public function testReadLogFileWithoutFilename(): void
    {
        $response = $this->get('/api/logs/read');

        $this->assertStatusCode(400, $response);
    }

    public function testGetOperationLogs(): void
    {
        $response = $this->get('/api/logs/operations');

        $this->assertStatusCode(200, $response);
        $this->assertArrayHasKey('data', $response['body']);
        $this->assertArrayHasKey('total', $response['body']);
    }

    public function testGetOperationLogsByModule(): void
    {
        $response = $this->get('/api/logs/operations', ['module' => 'attribute']);

        $this->assertStatusCode(200, $response);
        foreach ($response['body']['data'] as $log) {
            $this->assertEquals('attribute', $log['module']);
        }
    }

    public function testGetSystemStats(): void
    {
        $response = $this->get('/api/logs/stats');

        $this->assertSuccess($response);
        $this->assertArrayHasKey('players', $response['body']['data']);
        $this->assertArrayHasKey('items', $response['body']['data']);
        $this->assertArrayHasKey('npcs', $response['body']['data']);
        $this->assertArrayHasKey('maps', $response['body']['data']);
        $this->assertArrayHasKey('skills', $response['body']['data']);
        $this->assertArrayHasKey('quests', $response['body']['data']);
    }
}
