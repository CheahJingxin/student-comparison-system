<?php
/**
 * Language.php
 * Very small translation loader. Language files live in /languages/{code}.php
 * and return an associative array of key => translated string.
 */

class Language
{
    private static array $strings = [];
    private static string $current = 'en';

    public static function load(string $code): void
    {
        $code = preg_replace('/[^a-z_]/i', '', $code) ?: 'en';
        $file = LANG_PATH . '/' . $code . '.php';
        if (!file_exists($file)) {
            $file = LANG_PATH . '/en.php';
            $code = 'en';
        }
        self::$strings = require $file;
        self::$current = $code;
        $_SESSION['language'] = $code;
    }

    public static function get(string $key): string
    {
        return self::$strings[$key] ?? $key;
    }

    public static function current(): string
    {
        return self::$current;
    }
}

/** Shorthand translation helper for templates */
function __t(string $key): string
{
    return Language::get($key);
}
