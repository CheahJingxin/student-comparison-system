<?php
/**
 * ajax/export.php
 * Exports the last comparison result (or a given history session) to
 * Excel, CSV, or PDF and returns a download URL.
 */

require_once __DIR__ . '/../includes/bootstrap.php';

$format = $_GET['format'] ?? $_POST['format'] ?? 'excel';
$sessionId = isset($_GET['session_id']) ? (int) $_GET['session_id'] : null;

if (!in_array($format, ['excel', 'csv', 'pdf'], true)) {
    json_response(['success' => false, 'message' => 'Invalid export format.'], 400);
}

$summary = null;
$results = null;
$title = 'Comparison Report';

if ($sessionId) {
    $session = ComparisonSession::find($sessionId);
    if (!$session) {
        json_response(['success' => false, 'message' => 'Session not found.'], 404);
    }
    $rawResults = ComparisonSession::getResults($sessionId);
    $results = array_map(fn($r) => [
        'no' => $r['row_no'], 'name_a' => $r['name_a'], 'name_b' => $r['name_b'],
        'ic_a' => $r['ic_a'], 'ic_b' => $r['ic_b'], 'student_id_a' => $r['student_id_a'],
        'student_id_b' => $r['student_id_b'], 'status' => $r['status'],
        'difference' => $r['difference'], 'remarks' => $r['remarks'],
    ], $rawResults);
    $summary = [
        'total_a' => $session['total_a'], 'total_b' => $session['total_b'],
        'matched' => $session['matched'], 'not_matched' => $session['not_matched'],
        'missing_in_a' => $session['missing_in_a'], 'missing_in_b' => $session['missing_in_b'],
        'duplicate_records' => $session['duplicate_records'], 'invalid_records' => $session['invalid_records'],
        'modified_records' => $session['modified_records'], 'matching_percentage' => $session['matching_percentage'],
    ];
    $title = $session['session_name'];
} elseif (!empty($_SESSION['sdcs_last_result'])) {
    $summary = $_SESSION['sdcs_last_result']['summary'];
    $results = $_SESSION['sdcs_last_result']['results'];
    $title = $_SESSION['sdcs_last_result']['session_name'];
} else {
    json_response(['success' => false, 'message' => 'No comparison result available to export.'], 422);
}

try {
    $exporter = new Exporter($summary, $results, $title);
    $safeTitle = preg_replace('/[^A-Za-z0-9_\-]+/', '_', $title);
    $filename = $safeTitle . '_' . date('Ymd_His');

    if (!is_dir(EXPORT_PATH)) {
        mkdir(EXPORT_PATH, 0750, true);
    }

    switch ($format) {
        case 'excel':
            $path = EXPORT_PATH . '/' . $filename . '.xlsx';
            $exporter->toExcel($path);
            break;
        case 'csv':
            $path = EXPORT_PATH . '/' . $filename . '.csv';
            $exporter->toCsv($path);
            break;
        case 'pdf':
            $path = EXPORT_PATH . '/' . $filename . '.pdf';
            $exporter->toPdf($path);
            break;
    }

    json_response([
        'success' => true,
        'download_url' => 'download.php?file=' . urlencode(basename($path)),
    ]);
} catch (Throwable $e) {
    ErrorLogger::log('Export failed: ' . $e->getMessage());
    json_response(['success' => false, 'message' => 'Export failed: ' . $e->getMessage()], 500);
}
