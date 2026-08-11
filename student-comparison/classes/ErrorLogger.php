<?php
/**
 * ErrorLogger.php
 * Simple file-based error / activity logger.
 */

class ErrorLogger
{
    public static function log(string $message, string $level = 'ERROR'): void
    {
        $line = sprintf(
            "[%s] [%s] %s%s",
            date('Y-m-d H:i:s'),
            strtoupper($level),
            $message,
            PHP_EOL
        );
        $file = LOG_PATH . '/app_' . date('Y-m-d') . '.log';
        @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
    }

    public static function info(string $message): void
    {
        self::log($message, 'INFO');
    }

    public static function warning(string $message): void
    {
        self::log($message, 'WARNING');
    }
}
