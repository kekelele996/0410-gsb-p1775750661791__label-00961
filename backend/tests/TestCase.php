<?php

namespace Tests;

/**
 * 测试基类
 */
abstract class TestCase
{
    protected static array $results = [];
    protected static int $passed = 0;
    protected static int $failed = 0;
    protected string $baseUrl;
    protected ?string $token = null;

    public function __construct()
    {
        $this->baseUrl = getenv('API_BASE_URL') ?: 'http://localhost:8080';
    }

    /**
     * 运行所有测试方法
     */
    public function run(): array
    {
        $reflection = new \ReflectionClass($this);
        $methods = $reflection->getMethods(\ReflectionMethod::IS_PUBLIC);

        $this->setUp();

        foreach ($methods as $method) {
            if (strpos($method->getName(), 'test') === 0) {
                $testName = $method->getName();
                try {
                    $this->beforeEach();
                    $method->invoke($this);
                    self::$results[$testName] = ['status' => 'PASS', 'message' => ''];
                    self::$passed++;
                    echo "  ✓ {$testName}\n";
                } catch (\Exception $e) {
                    self::$results[$testName] = ['status' => 'FAIL', 'message' => $e->getMessage()];
                    self::$failed++;
                    echo "  ✗ {$testName}: {$e->getMessage()}\n";
                }
                $this->afterEach();
            }
        }

        $this->tearDown();

        return self::$results;
    }

    protected function setUp(): void {}
    protected function tearDown(): void {}
    protected function beforeEach(): void {}
    protected function afterEach(): void {}

    /**
     * HTTP请求
     */
    protected function request(string $method, string $uri, array $data = [], array $headers = []): array
    {
        $url = $this->baseUrl . $uri;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        $requestHeaders = ['Content-Type: application/json'];
        if ($this->token) {
            $requestHeaders[] = 'Authorization: Bearer ' . $this->token;
        }
        foreach ($headers as $key => $value) {
            $requestHeaders[] = "{$key}: {$value}";
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $requestHeaders);

        switch (strtoupper($method)) {
            case 'POST':
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                break;
            case 'PUT':
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                break;
            case 'DELETE':
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
                break;
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new \Exception("CURL Error: {$error}");
        }

        return [
            'status' => $httpCode,
            'body' => json_decode($response, true) ?? [],
            'raw' => $response
        ];
    }

    protected function get(string $uri, array $params = []): array
    {
        if ($params) {
            $uri .= '?' . http_build_query($params);
        }
        return $this->request('GET', $uri);
    }

    protected function post(string $uri, array $data = []): array
    {
        return $this->request('POST', $uri, $data);
    }

    protected function put(string $uri, array $data = []): array
    {
        return $this->request('PUT', $uri, $data);
    }

    protected function delete(string $uri): array
    {
        return $this->request('DELETE', $uri);
    }

    /**
     * 断言方法
     */
    protected function assertEquals($expected, $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            throw new \Exception($message ?: "Expected {$expected}, got {$actual}");
        }
    }

    protected function assertTrue($condition, string $message = ''): void
    {
        if (!$condition) {
            throw new \Exception($message ?: "Expected true, got false");
        }
    }

    protected function assertFalse($condition, string $message = ''): void
    {
        if ($condition) {
            throw new \Exception($message ?: "Expected false, got true");
        }
    }

    protected function assertNotNull($value, string $message = ''): void
    {
        if ($value === null) {
            throw new \Exception($message ?: "Expected non-null value");
        }
    }

    protected function assertArrayHasKey(string $key, array $array, string $message = ''): void
    {
        if (!array_key_exists($key, $array)) {
            throw new \Exception($message ?: "Array does not have key: {$key}");
        }
    }

    protected function assertCount(int $expected, array $array, string $message = ''): void
    {
        $actual = count($array);
        if ($expected !== $actual) {
            throw new \Exception($message ?: "Expected count {$expected}, got {$actual}");
        }
    }

    protected function assertGreaterThan($expected, $actual, string $message = ''): void
    {
        if ($actual <= $expected) {
            throw new \Exception($message ?: "Expected {$actual} to be greater than {$expected}");
        }
    }

    protected function assertStatusCode(int $expected, array $response, string $message = ''): void
    {
        if ($response['status'] !== $expected) {
            $body = json_encode($response['body']);
            throw new \Exception($message ?: "Expected status {$expected}, got {$response['status']}. Body: {$body}");
        }
    }

    protected function assertSuccess(array $response, string $message = ''): void
    {
        $this->assertStatusCode(200, $response, $message);
        $this->assertTrue($response['body']['success'] ?? false, $message ?: 'Response not successful');
    }

    protected function assertContains($needle, array $haystack, string $message = ''): void
    {
        if (!in_array($needle, $haystack)) {
            throw new \Exception($message ?: "Array does not contain: {$needle}");
        }
    }

    protected function assertNotEmpty($value, string $message = ''): void
    {
        if (empty($value)) {
            throw new \Exception($message ?: "Expected non-empty value");
        }
    }

    protected function assertIsArray($value, string $message = ''): void
    {
        if (!is_array($value)) {
            throw new \Exception($message ?: "Expected array");
        }
    }

    protected function assertIsString($value, string $message = ''): void
    {
        if (!is_string($value)) {
            throw new \Exception($message ?: "Expected string");
        }
    }

    protected function assertIsInt($value, string $message = ''): void
    {
        if (!is_int($value)) {
            throw new \Exception($message ?: "Expected integer");
        }
    }

    protected function assertLessThan($expected, $actual, string $message = ''): void
    {
        if ($actual >= $expected) {
            throw new \Exception($message ?: "Expected {$actual} to be less than {$expected}");
        }
    }

    protected function assertBetween($min, $max, $actual, string $message = ''): void
    {
        if ($actual < $min || $actual > $max) {
            throw new \Exception($message ?: "Expected {$actual} to be between {$min} and {$max}");
        }
    }

    protected function assertMatches(string $pattern, string $value, string $message = ''): void
    {
        if (!preg_match($pattern, $value)) {
            throw new \Exception($message ?: "Value does not match pattern: {$pattern}");
        }
    }

    /**
     * 登录获取token
     */
    protected function login(string $username = 'admin', string $password = 'admin123'): void
    {
        $response = $this->post('/api/auth/login', [
            'username' => $username,
            'password' => $password
        ]);
        
        if ($response['status'] !== 200 || !isset($response['body']['data']['token'])) {
            throw new \Exception('Login failed');
        }
        
        $this->token = $response['body']['data']['token'];
    }

    public static function getSummary(): array
    {
        return [
            'total' => self::$passed + self::$failed,
            'passed' => self::$passed,
            'failed' => self::$failed,
            'results' => self::$results
        ];
    }
}
