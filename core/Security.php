<?php

declare(strict_types=1);

namespace core;

use RuntimeException;

/**
 * AvnoraPHP Framework Core - Security Service
 * Provides AES-256-GCM encryption, secure tokens, password hashing,
 * path-traversal protection, and safe file upload validation.
 */
class Security
{
    private const CIPHER = 'aes-256-gcm';

    /**
     * Derive a 32-byte binary key from APP_KEY.
     */
    private static function getKey(): string
    {
        $raw = (string)env('APP_KEY', '');
        if ($raw === '') {
            throw new RuntimeException('APP_KEY is not set. Run "php avnora key:generate" first.');
        }

        $decoded = base64_decode($raw, true);
        $keyMaterial = ($decoded !== false && strlen($decoded) >= 16) ? $decoded : $raw;
        return hash('sha256', $keyMaterial, true);
    }

    public static function encrypt(string $plaintext): string
    {
        $key = self::getKey();
        $iv = random_bytes(openssl_cipher_iv_length(self::CIPHER));
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv, $tag);

        if ($ciphertext === false) {
            throw new RuntimeException('Encryption failed.');
        }

        return base64_encode($iv . $tag . $ciphertext);
    }

    public static function decrypt(string $payload): string
    {
        $key = self::getKey();
        $data = base64_decode($payload, true);
        $ivLen = openssl_cipher_iv_length(self::CIPHER);
        $tagLen = 16;

        if ($data === false || strlen($data) <= $ivLen + $tagLen) {
            throw new RuntimeException('Invalid encrypted payload.');
        }

        $iv = substr($data, 0, $ivLen);
        $tag = substr($data, $ivLen, $tagLen);
        $ciphertext = substr($data, $ivLen + $tagLen);

        $plaintext = openssl_decrypt($ciphertext, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($plaintext === false) {
            throw new RuntimeException('Decryption failed or payload tampered.');
        }

        return $plaintext;
    }

    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public static function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    public static function randomToken(int $bytes = 32): string
    {
        return bin2hex(random_bytes($bytes));
    }

    /**
     * Resolve a user-supplied path safely inside a base directory (prevents ../ traversal).
     */
    public static function safePath(string $baseDir, string $userPath): ?string
    {
        $realBase = realpath($baseDir);
        if ($realBase === false) {
            return null;
        }

        $cleaned = str_replace(["\0", '\\'], ['', '/'], $userPath);
        $target = realpath($realBase . DIRECTORY_SEPARATOR . ltrim($cleaned, '/'));

        if ($target === false) {
            return null;
        }

        $basePrefix = rtrim($realBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if ($target !== $realBase && !str_starts_with($target, $basePrefix)) {
            return null;
        }

        return $target;
    }

    /**
     * Validate an uploaded file ($_FILES['field']) by size and real MIME type.
     *
     * @return array{ok: bool, error?: string, mime?: string, extension?: string}
     */
    public static function validateUpload(array $file, array $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], int $maxBytes = 5242880): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'File upload failed.'];
        }

        $tmpPath = $file['tmp_name'] ?? '';
        if ($tmpPath === '' || !is_file($tmpPath)) {
            return ['ok' => false, 'error' => 'Temporary upload file not found.'];
        }

        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            return ['ok' => false, 'error' => "File size must be between 1 byte and {$maxBytes} bytes."];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$finfo->file($tmpPath);
        if (!in_array($mime, $allowedMimes, true)) {
            return ['ok' => false, 'error' => "Disallowed file type: $mime"];
        }

        $extMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            'application/pdf' => 'pdf',
            'text/plain' => 'txt',
            'text/csv' => 'csv',
        ];

        return [
            'ok' => true,
            'mime' => $mime,
            'extension' => $extMap[$mime] ?? pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION),
        ];
    }
}
