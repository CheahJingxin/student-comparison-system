<?php
/**
 * functions.php
 * Generic helper functions used across the application.
 */

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function json_response(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function sanitize_string(?string $value): string
{
    return trim(strip_tags((string) $value));
}

function current_theme(): string
{
    return $_SESSION['theme'] ?? Settings::get('theme', DEFAULT_THEME);
}

function status_badge_class(string $status): string
{
    return match ($status) {
        'matched' => 'success',
        'modified' => 'warning',
        'missing_in_a', 'missing_in_b' => 'danger',
        'duplicate' => 'info',
        default => 'secondary',
    };
}

function status_label(string $status): string
{
    return match ($status) {
        'matched' => 'Matched',
        'modified' => 'Modified',
        'missing_in_a' => 'Missing in File A',
        'missing_in_b' => 'Missing in File B',
        'duplicate' => 'Duplicate',
        default => ucfirst($status),
    };
}

/**
 * Recursively delete files under a directory older than N days (used for
 * uploads/exports cleanup - can be wired to a cron job).
 */
function cleanup_old_files(string $dir, int $daysOld = 7): void
{
    if (!is_dir($dir)) {
        return;
    }
    $cutoff = time() - ($daysOld * 86400);
    foreach (glob(rtrim($dir, '/') . '/*') as $file) {
        if (is_file($file) && filemtime($file) < $cutoff) {
            @unlink($file);
        }
    }
}

function format_bytes(int $bytes): string
{
    return UploadValidator::humanSize($bytes);
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}
