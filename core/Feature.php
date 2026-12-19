<?php

declare(strict_types=1);

namespace core;

/**
 * AvnoraPHP Framework Core - Feature Flags & Gradual Rollouts
 */
class Feature
{
    /** @var array<string, callable|bool> */
    private static array $flags = [];

    public static function define(string $name, callable|bool $resolver): void
    {
        self::$flags[$name] = $resolver;
    }

    public static function enable(string $name): void
    {
        self::$flags[$name] = true;
    }

    public static function disable(string $name): void
    {
        self::$flags[$name] = false;
    }

    public static function active(string $name, mixed $context = null): bool
    {
        if (!isset(self::$flags[$name])) {
            return false;
        }
        $resolver = self::$flags[$name];
        return is_callable($resolver) ? (bool)$resolver($context) : (bool)$resolver;
    }

    public static function clear(): void
    {
        self::$flags = [];
    }
}
