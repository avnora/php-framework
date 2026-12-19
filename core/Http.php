<?php

declare(strict_types=1);

namespace core;

/**
 * AvnoraPHP Framework Core - Resilient Outbound HTTP Client
 * Supports retries with backoff, timeouts, and JSON payloads.
 */
class Http
{
    private int $retries = 0;
    private int $retryDelayMs = 150;
    private int $timeoutSeconds = 10;
    private array $headers = [];

    public static function retry(int $times = 3, int $delayMs = 150): self
    {
        $client = new self();
        $client->retries = max(0, $times);
        $client->retryDelayMs = max(10, $delayMs);
        return $client;
    }

    public static function withHeaders(array $headers): self
    {
        $client = new self();
        $client->headers = $headers;
        return $client;
    }

    public function timeout(int $seconds): self
    {
        $this->timeoutSeconds = max(1, $seconds);
        return $this;
    }

    public function get(string $url): array
    {
        return $this->send('GET', $url);
    }

    public function post(string $url, array $data = []): array
    {
        return $this->send('POST', $url, $data);
    }

    public function send(string $method, string $url, ?array $json = null): array
    {
        $attempts = $this->retries + 1;
        $lastError = null;

        for ($i = 0; $i < $attempts; $i++) {
            $headers = $this->headers;
            $body = null;

            if ($json !== null) {
                $body = json_encode($json);
                $headers['Content-Type'] = 'application/json';
            }

            $headerLines = [];
            foreach ($headers as $k => $v) {
                $headerLines[] = "$k: $v";
            }

            $ctx = stream_context_create([
                'http' => [
                    'method' => strtoupper($method),
                    'header' => implode("\r\n", $headerLines),
                    'content' => $body ?? '',
                    'timeout' => $this->timeoutSeconds,
                    'ignore_errors' => true,
                ],
            ]);

            $raw = @file_get_contents($url, false, $ctx);
            if ($raw !== false) {
                $status = 200;
                if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
                    $status = (int)$m[1];
                }
                if ($status < 500 || $i === $attempts - 1) {
                    $decoded = json_decode($raw, true);
                    return [
                        'status' => $status,
                        'ok' => $status >= 200 && $status < 300,
                        'body' => $raw,
                        'json' => is_array($decoded) ? $decoded : null,
                    ];
                }
            } else {
                $lastError = 'HTTP request failed.';
            }

            if ($i < $attempts - 1) {
                usleep($this->retryDelayMs * 1000 * ($i + 1));
            }
        }

        return ['status' => 0, 'ok' => false, 'body' => '', 'json' => null, 'error' => $lastError];
    }
}
