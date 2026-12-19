<?php

declare(strict_types=1);

namespace core;

/**
 * AvnoraPHP Framework Core - File Cache Service
 */
class Cache
{
    private static function dir(): string
    {
        $dir = Application::$ROOT_DIR . '/storage/framework/cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    private static function path(string $key): string
    {
        return self::dir() . '/' . sha1($key) . '.cache';
    }

    public static function put(string $key, mixed $value, int $ttlSeconds = 3600): void
    {
        $expiresAt = $ttlSeconds > 0 ? time() + $ttlSeconds : 0;
        $payload = serialize(['expires_at' => $expiresAt, 'value' => $value]);
        @file_put_contents(self::path($key), $payload, LOCK_EX);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $file = self::path($key);
        if (!is_file($file)) {
            return $default;
        }

        $raw = @file_get_contents($file);
        if ($raw === false) {
            return $default;
        }

        $data = @unserialize($raw);
        if (!is_array($data)) {
            return $default;
        }

        $expiresAt = (int)($data['expires_at'] ?? 0);
        if ($expiresAt > 0 && time() > $expiresAt) {
            @unlink($file);
            return $default;
        }

        return $data['value'] ?? $default;
    }

    public static function has(string $key): bool
    {
        $sentinel = new \stdClass();
        return self::get($key, $sentinel) !== $sentinel;
    }

    public static function remember(string $key, int $ttlSeconds, callable $callback): mixed
    {
        $sentinel = new \stdClass();
        $cached = self::get($key, $sentinel);
        if ($cached !== $sentinel) {
            return $cached;
        }

        $value = $callback();
        self::put($key, $value, $ttlSeconds);
        return $value;
    }

    public static function forget(string $key): bool
    {
        $file = self::path($key);
        return is_file($file) ? @unlink($file) : false;
    }

    public static function flush(): int
    {
        $files = glob(self::dir() . '/*.cache') ?: [];
        $count = 0;
        foreach ($files as $file) {
            if (@unlink($file)) {
                $count++;
            }
        }
        return $count;
    }
}
