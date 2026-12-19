<?php

declare(strict_types=1);

namespace core\middlewares;

use core\Request;
use core\Response;

class CsrfMiddleware
{
    protected array $except = [];

    public function __construct(array $except = [])
    {
        $this->except = $except;
    }

    public function __invoke(Request $request, Response $response, callable $next)
    {
        $method = strtoupper($request->getMethod());
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next();
        }

        $path = $request->getPath();
        foreach ($this->except as $pattern) {
            if ($pattern === $path || (str_ends_with($pattern, '*') && str_starts_with($path, rtrim($pattern, '*')))) {
                return $next();
            }
        }

        $sessionToken = csrf_token();
        $body = $request->getBody();
        $providedToken = $body['_token'] ?? $request->header('X-CSRF-TOKEN') ?? '';

        if (!is_string($providedToken) || $providedToken === '' || !hash_equals($sessionToken, $providedToken)) {
            $response->status(419);
            if ($request->isJson() || $request->isAjax()) {
                $response->json(['message' => 'CSRF token mismatch.']);
            }
            $response->send('419 | CSRF token mismatch.');
        }

        return $next();
    }
}
