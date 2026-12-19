<?php

declare(strict_types=1);

namespace core;

/**
 * AvnoraPHP Framework Core - Authorization Gates & Policies (RBAC)
 */
class Gate
{
    /** @var array<string, callable> */
    private static array $abilities = [];

    public static function define(string $ability, callable $callback): void
    {
        self::$abilities[$ability] = $callback;
    }

    public static function allows(string $ability, mixed ...$args): bool
    {
        $user = Auth::user();
        if (!$user || !isset(self::$abilities[$ability])) {
            return false;
        }
        return (bool)(self::$abilities[$ability])($user, ...$args);
    }

    public static function denies(string $ability, mixed ...$args): bool
    {
        return !self::allows($ability, ...$args);
    }

    public static function authorize(string $ability, mixed ...$args): void
    {
        if (self::denies($ability, ...$args)) {
            throw new \RuntimeException("Forbidden: missing permission '$ability'.", 403);
        }
    }

    public static function clear(): void
    {
        self::$abilities = [];
    }
}
