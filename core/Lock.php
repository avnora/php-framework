<?php

declare(strict_types=1);

namespace core;

/**
 * AvnoraPHP Framework Core - Atomic Distributed / File Lock
 */
class Lock
{
    private static function dir(): string
    {
        $dir = Application::$ROOT_DIR . '/storage/framework/locks';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    private static function path(string $key): string
    {
        return self::dir() . '/' . sha1($key) . '.lock';
    }

    public static function acquire(string $key, int $ttlSeconds = 10): bool
    {
        $file = self::path($key);
        $now = time();

        if (is_file($file)) {
            $raw = @file_get_contents($file);
            $expires = (int)$raw;
            if ($expires > $now) {
                return false;
            }
        }

        return file_put_contents($file, (string)($now + max(1, $ttlSeconds)), LOCK_EX) !== false;
    }

    public static function release(string $key): bool
    {
        $file = self::path($key);
        return is_file($file) ? @unlink($file) : false;
    }

    public static function run(string $key, int $ttlSeconds, callable $callback): mixed
    {
        if (!self::acquire($key, $ttlSeconds)) {
            throw new \RuntimeException("Could not acquire lock '$key'.", 423);
        }
        try {
            return $callback();
        } finally {
            self::release($key);
        }
    }
}
