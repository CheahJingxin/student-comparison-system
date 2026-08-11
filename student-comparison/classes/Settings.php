<?php
/**
 * Settings.php
 * Reads/writes key-value application settings stored in the `settings` table.
 * Falls back to config.php defaults when a key is not yet stored.
 */

class Settings
{
    private static ?array $cache = null;

    private static function loadAll(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        self::$cache = [];
        try {
            $db = Database::getInstance();
            $stmt = $db->query('SELECT setting_key, setting_value FROM settings');
            foreach ($stmt->fetchAll() as $row) {
                self::$cache[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Throwable $e) {
            ErrorLogger::log('Settings::loadAll failed: ' . $e->getMessage());
        }
        return self::$cache;
    }

    public static function get(string $key, $default = null)
    {
        $all = self::loadAll();
        if (isset($all[$key])) {
            return $all[$key];
        }
        $defaults = [
            'max_upload_size' => MAX_UPLOAD_SIZE,
            'allowed_extensions' => implode(',', ALLOWED_EXTENSIONS),
            'default_match_mode' => DEFAULT_MATCH_MODE,
            'default_language' => DEFAULT_LANGUAGE,
            'theme' => DEFAULT_THEME,
            'timezone' => DEFAULT_TIMEZONE,
        ];
        return $defaults[$key] ?? $default;
    }

    public static function set(string $key, string $value): bool
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare(
                'INSERT INTO settings (setting_key, setting_value) VALUES (:k, :v)
                 ON DUPLICATE KEY UPDATE setting_value = :v2'
            );
            $stmt->execute(['k' => $key, 'v' => $value, 'v2' => $value]);
            self::$cache[$key] = $value;
            return true;
        } catch (Throwable $e) {
            ErrorLogger::log('Settings::set failed: ' . $e->getMessage());
            return false;
        }
    }

    public static function setMany(array $pairs): bool
    {
        $ok = true;
        foreach ($pairs as $k => $v) {
            $ok = self::set($k, (string) $v) && $ok;
        }
        return $ok;
    }
}
