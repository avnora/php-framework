<?php

declare(strict_types=1);

namespace core;

/**
 * AvnoraPHP Framework Core - HTTP Feature TestCase
 */
abstract class HttpTestCase extends TestCase
{
    protected int $lastStatus = 200;
    protected string $lastBody = '';

    protected function request(string $method, string $uri): self
    {
        $_SERVER['REQUEST_METHOD'] = strtoupper($method);
        $_SERVER['REQUEST_URI'] = $uri;
        http_response_code(200);

        $app = Application::$app;
        $app->router->request = new Request();
        $app->request = $app->router->request;

        ob_start();
        $result = $app->router->resolve();
        $buffered = (string)ob_get_clean();

        $this->lastBody = is_string($result) ? $result . $buffered : $buffered;
        $this->lastStatus = http_response_code() ?: 200;
        return $this;
    }

    protected function get(string $uri): self { return $this->request('GET', $uri); }
    protected function post(string $uri): self { return $this->request('POST', $uri); }

    protected function assertStatus(int $expected): self
    {
        $this->assertSame($expected, $this->lastStatus, "Expected HTTP $expected, got {$this->lastStatus}.");
        return $this;
    }

    protected function assertSee(string $needle): self
    {
        $this->assertTrue(str_contains($this->lastBody, $needle), "Response body did not contain '$needle'.");
        return $this;
    }
}
