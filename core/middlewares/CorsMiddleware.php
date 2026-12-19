<?php

declare(strict_types=1);

namespace core\middlewares;

use core\Request;
use core\Response;

class CorsMiddleware
{
    protected string $allowedOrigins;
    protected string $allowedMethods;
    protected string $allowedHeaders;

    public function __construct(
        string $allowedOrigins = '*',
        string $allowedMethods = 'GET, POST, PUT, DELETE, OPTIONS',
        string $allowedHeaders = 'Content-Type, Authorization, X-Requested-With, X-CSRF-TOKEN'
    ) {
        $this->allowedOrigins = $allowedOrigins;
        $this->allowedMethods = $allowedMethods;
        $this->allowedHeaders = $allowedHeaders;
    }

    public function __invoke(Request $request, Response $response, callable $next)
    {
        $response->header('Access-Control-Allow-Origin', $this->allowedOrigins);
        $response->header('Access-Control-Allow-Methods', $this->allowedMethods);
        $response->header('Access-Control-Allow-Headers', $this->allowedHeaders);

        if (strtoupper($request->getMethod()) === 'OPTIONS') {
            $response->status(204);
            $response->end();
        }

        return $next();
    }
}
