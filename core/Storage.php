<?php

declare(strict_types=1);

namespace core;

/**
 * AvnoraPHP Framework Core - Unified File Storage
 */
class Storage
{
    private static function root(): string
    {
        $dir = Application::$ROOT_DIR . '/storage/app';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    private static function resolve(string $path): string
    {
        $cleaned = ltrim(str_replace(["\0", '\\', '..'], ['', '/', ''], $path), '/');
        $full = self::root() . '/' . $cleaned;
        $dir = dirname($full);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $full;
    }

    public static function put(string $path, string $contents): bool
    {
        return file_put_contents(self::resolve($path), $contents, LOCK_EX) !== false;
    }

    public static function get(string $path): ?string
    {
        $full = self::resolve($path);
        if (!is_file($full)) {
            return null;
        }
        $data = @file_get_contents($full);
        return $data === false ? null : $data;
    }

    public static function exists(string $path): bool
    {
        return is_file(self::resolve($path));
    }

    public static function delete(string $path): bool
    {
        $full = self::resolve($path);
        return is_file($full) ? @unlink($full) : false;
    }

    public static function size(string $path): int
    {
        $full = self::resolve($path);
        return is_file($full) ? (int)filesize($full) : 0;
    }
}
