<?php

namespace Tests;

require_once __DIR__ . '/TestCase.php';

/**
 * 认证模块测试
 */
class AuthTest extends TestCase
{
    public function testLoginSuccess(): void
    {
        $response = $this->post('/api/auth/login', [
            'username' => 'admin',
            'password' => 'admin123'
        ]);

        $this->assertStatusCode(200, $response);
        $this->assertTrue($response['body']['success']);
        $this->assertArrayHasKey('token', $response['body']['data']);
        $this->assertArrayHasKey('admin', $response['body']['data']);
    }

    public function testLoginFailWithWrongPassword(): void
    {
        $response = $this->post('/api/auth/login', [
            'username' => 'admin',
            'password' => 'wrongpassword'
        ]);

        $this->assertStatusCode(401, $response);
        $this->assertFalse($response['body']['success']);
    }

    public function testLoginFailWithEmptyCredentials(): void
    {
        $response = $this->post('/api/auth/login', [
            'username' => '',
            'password' => ''
        ]);

        $this->assertStatusCode(422, $response);
    }

    public function testUnauthorizedAccess(): void
    {
        $this->token = null;
        $response = $this->get('/api/game-info');

        $this->assertStatusCode(401, $response);
    }

    public function testAuthorizedAccess(): void
    {
        $this->login();
        $response = $this->get('/api/auth/info');

        $this->assertStatusCode(200, $response);
        $this->assertTrue($response['body']['success']);
        $this->assertArrayHasKey('username', $response['body']['data']);
    }

    public function testLogout(): void
    {
        $this->login();
        $response = $this->post('/api/auth/logout');

        $this->assertStatusCode(200, $response);
        $this->assertTrue($response['body']['success']);
    }

    public function testInvalidToken(): void
    {
        $this->token = 'invalid.token.here';
        $response = $this->get('/api/game-info');

        $this->assertStatusCode(401, $response);
    }
}
