<?php

namespace Tests;

require_once __DIR__ . '/TestCase.php';

/**
 * 健康检查测试
 */
class HealthTest extends TestCase
{
    public function testHealthCheck(): void
    {
        $response = $this->get('/api/health');

        $this->assertStatusCode(200, $response);
        $this->assertEquals('healthy', $response['body']['status']);
        $this->assertArrayHasKey('checks', $response['body']);
        $this->assertArrayHasKey('database', $response['body']['checks']);
        $this->assertArrayHasKey('php', $response['body']['checks']);
    }

    public function testDatabaseHealth(): void
    {
        $response = $this->get('/api/health');

        $this->assertEquals('healthy', $response['body']['checks']['database']['status']);
        $this->assertArrayHasKey('latency_ms', $response['body']['checks']['database']);
    }

    public function testPhpVersion(): void
    {
        $response = $this->get('/api/health');

        $this->assertEquals('healthy', $response['body']['checks']['php']['status']);
        $this->assertTrue(version_compare($response['body']['checks']['php']['version'], '8.0.0', '>='));
    }
}
