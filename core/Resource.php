<?php

declare(strict_types=1);

namespace core;

/**
 * AvnoraPHP Framework Core - API Resource Transformer
 * Prevents accidental exposure of sensitive model attributes (e.g. password).
 */
abstract class Resource
{
    protected mixed $resource;

    public function __construct(mixed $resource)
    {
        $this->resource = $resource;
    }

    abstract public function toArray(): array;

    public static function make(mixed $resource): array
    {
        return (new static($resource))->toArray();
    }

    public static function collection(iterable $items): array
    {
        $out = [];
        foreach ($items as $item) {
            $out[] = (new static($item))->toArray();
        }
        return $out;
    }

    public function toJson(int $status = 200): void
    {
        Application::$app->response->status($status)->json($this->toArray());
    }
}
