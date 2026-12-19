<?php

declare(strict_types=1);

namespace core\middlewares;

use core\Cache;
use core\Request;
use core\Response;

/**
 * Prevents duplicate mutations (e.g. double-charges) when clients send an Idempotency-Key header.
 */
class IdempotencyMiddleware
{
    protected int $ttlSeconds;

    public function __construct(int $ttlSeconds = 3600)
    {
        $this->ttlSeconds = max(60, $ttlSeconds);
    }

    public function __invoke(Request $request, Response $response, callable $next)
    {
        $method = strtoupper($request->getMethod());
        if (!in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
            return $next();
        }

        $key = $request->header('Idempotency-Key');
        if (!is_string($key) || $key === '') {
            return $next();
        }

        $cacheKey = 'idemp_' . sha1($method . '|' . $request->getPath() . '|' . $key);
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            $response->header('X-Idempotency-Replay', 'true');
            $response->status((int)($cached['status'] ?? 200));
            return $cached['body'] ?? '';
        }

        $result = $next();
        Cache::put($cacheKey, [
            'status' => http_response_code() ?: 200,
            'body' => is_string($result) ? $result : json_encode($result),
        ], $this->ttlSeconds);

        return $result;
    }
}
