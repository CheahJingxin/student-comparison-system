<?php
/**
 * UploadValidator.php
 * Validates uploaded files for size, extension, and MIME type, and stores
 * them safely outside of any web-executable naming scheme.
 */

class UploadValidator
{
    public static function validate(array $file): array
    {
        $errors = [];

        if (!isset($file['error']) || is_array($file['error'])) {
            $errors[] = 'Invalid file upload parameters.';
            return $errors;
        }

        switch ($file['error']) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $errors[] = 'File exceeds the maximum allowed upload size.';
                return $errors;
            case UPLOAD_ERR_NO_FILE:
                $errors[] = 'No file was uploaded.';
                return $errors;
            default:
                $errors[] = 'Upload failed with error code ' . $file['error'];
                return $errors;
        }

        $maxSize = (int) Settings::get('max_upload_size', MAX_UPLOAD_SIZE);
        if ($file['size'] > $maxSize) {
            $errors[] = 'File size exceeds the maximum allowed (' . self::humanSize($maxSize) . ').';
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedExt = array_map('trim', explode(',', (string) Settings::get('allowed_extensions', implode(',', ALLOWED_EXTENSIONS))));
        if (!in_array($ext, $allowedExt, true)) {
            $errors[] = 'File extension ".' . $ext . '" is not allowed. Allowed: ' . implode(', ', $allowedExt);
        }

        // Real MIME check (do not trust the browser-reported type)
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $csvMimeOk = ($ext === 'csv' && in_array($mime, ['text/plain', 'text/csv', 'application/csv'], true));
        $officeMimeOk = in_array($mime, ALLOWED_MIME_TYPES, true);
        // XLS/XLSX are actually ZIP archives / OLE compound docs; finfo often reports these:
        $zipLike = in_array($mime, ['application/zip', 'application/x-empty', 'application/octet-stream'], true) && in_array($ext, ['xlsx', 'xls'], true);

        if (!$csvMimeOk && !$officeMimeOk && !$zipLike) {
            $errors[] = 'File content does not match an allowed spreadsheet type (detected: ' . $mime . ').';
        }

        // Prevent PHP / script execution disguised as spreadsheet
        $forbiddenPatterns = ['/\.php[0-9]*$/i', '/\.phtml$/i', '/\.phar$/i', '/\.exe$/i', '/\.sh$/i'];
        foreach ($forbiddenPatterns as $pattern) {
            if (preg_match($pattern, $file['name'])) {
                $errors[] = 'File name is not permitted for security reasons.';
                break;
            }
        }

        return $errors;
    }

    /**
     * Store an uploaded file with a safe, random name inside UPLOAD_PATH.
     * Returns the full stored path.
     */
    public static function store(array $file, string $prefix = 'file'): string
    {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $safeName = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $destination = UPLOAD_PATH . '/' . $safeName;

        if (!is_dir(UPLOAD_PATH)) {
            mkdir(UPLOAD_PATH, 0750, true);
        }

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new RuntimeException('Failed to store uploaded file.');
        }
        chmod($destination, 0640);
        return $destination;
    }

    public static function humanSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        $size = $bytes;
        while ($size >= 1024 && $i < count($units) - 1) {
            $size /= 1024;
            $i++;
        }
        return round($size, 2) . ' ' . $units[$i];
    }
}
