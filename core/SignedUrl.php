<?php

declare(strict_types=1);

namespace core;

/**
 * AvnoraPHP Framework Core - HMAC-SHA256 Temporary Signed URLs
 */
class SignedUrl
{
    private static function secret(): string
    {
        $key = (string)env('APP_KEY', '');
        return $key !== '' ? $key : hash('sha256', Application::$ROOT_DIR);
    }

    public static function create(string $path, int $ttlSeconds = 600): string
    {
        $expires = time() + max(1, $ttlSeconds);
        $cleanPath = '/' . ltrim($path, '/');
        $sep = str_contains($cleanPath, '?') ? '&' : '?';
        $payload = $cleanPath . $sep . 'expires=' . $expires;
        $sig = hash_hmac('sha256', $payload, self::secret());
        return $payload . '&signature=' . $sig;
    }

    public static function verify(string $signedUrl): bool
    {
        $parts = parse_url($signedUrl);
        if (!$parts || empty($parts['query'])) {
            return false;
        }

        parse_str($parts['query'], $query);
        $expires = (int)($query['expires'] ?? 0);
        $sig = (string)($query['signature'] ?? '');

        if ($expires < time() || $sig === '') {
            return false;
        }

        unset($query['signature']);
        $base = ($parts['path'] ?? '/') . '?' . http_build_query($query);
        $expected = hash_hmac('sha256', $base, self::secret());

        return hash_equals($expected, $sig);
    }
}
