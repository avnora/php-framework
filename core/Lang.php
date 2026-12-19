<?php

declare(strict_types=1);

namespace core;

/**
 * AvnoraPHP Framework Core - Internationalization (i18n)
 */
class Lang
{
    private static string $locale = 'en';
    /** @var array<string, array<string, string>> */
    private static array $loaded = [];

    public static function setLocale(string $locale): void
    {
        self::$locale = $locale;
    }

    public static function getLocale(): string
    {
        return self::$locale;
    }

    public static function get(string $key, array $replace = [], ?string $locale = null): string
    {
        $loc = $locale ?? self::$locale;
        if (!isset(self::$loaded[$loc])) {
            $file = Application::$ROOT_DIR . "/resources/lang/{$loc}.php";
            self::$loaded[$loc] = is_file($file) ? (array)(require $file) : [];
        }

        $text = self::$loaded[$loc][$key] ?? $key;
        foreach ($replace as $k => $v) {
            $text = str_replace(':' . $k, (string)$v, $text);
        }
        return $text;
    }
}
