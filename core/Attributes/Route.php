<?php

declare(strict_types=1);

namespace core\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class Route
{
    public function __construct(
        public string $method,
        public string $path,
        public ?string $name = null,
        public array $middleware = []
    ) {}
}

#[Attribute(Attribute::TARGET_METHOD)]
class Get extends Route
{
    public function __construct(string $path, ?string $name = null, array $middleware = [])
    {
        parent::__construct('get', $path, $name, $middleware);
    }
}

#[Attribute(Attribute::TARGET_METHOD)]
class Post extends Route
{
    public function __construct(string $path, ?string $name = null, array $middleware = [])
    {
        parent::__construct('post', $path, $name, $middleware);
    }
}

#[Attribute(Attribute::TARGET_METHOD)]
class Put extends Route
{
    public function __construct(string $path, ?string $name = null, array $middleware = [])
    {
        parent::__construct('put', $path, $name, $middleware);
    }
}

#[Attribute(Attribute::TARGET_METHOD)]
class Patch extends Route
{
    public function __construct(string $path, ?string $name = null, array $middleware = [])
    {
        parent::__construct('patch', $path, $name, $middleware);
    }
}

#[Attribute(Attribute::TARGET_METHOD)]
class Delete extends Route
{
    public function __construct(string $path, ?string $name = null, array $middleware = [])
    {
        parent::__construct('delete', $path, $name, $middleware);
    }
}
