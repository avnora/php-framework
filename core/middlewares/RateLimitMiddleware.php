<?php

declare(strict_types=1);

namespace core\middlewares;

use core\Application;
use core\Request;
use core\Response;

class RateLimitMiddleware
{
    protected int $maxAttempts;
    protected int $decaySeconds;

    public function __construct(int $maxAttempts = 60, int $decaySeconds = 60)
    {
        $this->maxAttempts = max(1, $maxAttempts);
        $this->decaySeconds = max(1, $decaySeconds);
    }

    public function __invoke(Request $request, Response $response, callable $next)
    {
        $dir = Application::$ROOT_DIR . '/storage/framework/ratelimit';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $ip = $request->ip() ?? 'unknown';
        $key = sha1($ip . '|' . $request->getPath());
        $file = $dir . '/' . $key . '.json';

        $now = time();
        $record = ['count' => 0, 'reset_at' => $now + $this->decaySeconds];

        if (file_exists($file)) {
            $decoded = json_decode((string)@file_get_contents($file), true);
            if (is_array($decoded) && ($decoded['reset_at'] ?? 0) > $now) {
                $record = $decoded;
            }
        }

        $record['count']++;
        @file_put_contents($file, json_encode($record));

        $remaining = max(0, $this->maxAttempts - $record['count']);
        $response->header('X-RateLimit-Limit', (string)$this->maxAttempts);
        $response->header('X-RateLimit-Remaining', (string)$remaining);

        if ($record['count'] > $this->maxAttempts) {
            $retryAfter = max(1, $record['reset_at'] - $now);
            $response->header('Retry-After', (string)$retryAfter);
            $response->status(429);
            if ($request->isJson() || $request->isAjax()) {
                $response->json([
                    'message' => 'Too Many Requests.',
                    'retry_after' => $retryAfter,
                ]);
            }
            $response->send('429 | Too Many Requests.');
        }

        return $next();
    }
}
