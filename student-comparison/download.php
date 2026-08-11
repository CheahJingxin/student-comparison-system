<?php
/**
 * download.php
 * Serves a previously exported file from /exports safely (no directory
 * traversal, filename whitelist pattern only).
 */

require_once __DIR__ . '/includes/bootstrap.php';

$file = $_GET['file'] ?? '';
if (!preg_match('/^[A-Za-z0-9_\-]+\.(xlsx|csv|pdf|html)$/', $file)) {
    http_response_code(400);
    exit('Invalid file request.');
}

$path = EXPORT_PATH . '/' . $file;
if (!file_exists($path)) {
    http_response_code(404);
    exit('File not found.');
}

$mimeMap = [
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'csv' => 'text/csv',
    'pdf' => 'application/pdf',
    'html' => 'text/html',
];
$ext = pathinfo($path, PATHINFO_EXTENSION);

header('Content-Type: ' . ($mimeMap[$ext] ?? 'application/octet-stream'));
header('Content-Disposition: attachment; filename="' . basename($path) . '"');
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
readfile($path);
exit;
