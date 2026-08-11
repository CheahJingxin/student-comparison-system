<?php
/**
 * ajax/compare.php
 * Runs the full comparison between File A and File B using the mapping
 * and rules supplied by the wizard, persists the session to history
 * (if the database is available), and returns the summary + results.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
csrf_require();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Invalid request method.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    json_response(['success' => false, 'message' => 'Invalid request payload.'], 400);
}

$mappingA = $input['mapping_a'] ?? [];
$mappingB = $input['mapping_b'] ?? [];
$compareBy = $input['compare_by'] ?? ['name', 'ic'];
$matchMode = in_array($input['match_mode'] ?? 'smart', ['smart', 'exact'], true) ? $input['match_mode'] : 'smart';
$sessionName = sanitize_string($input['session_name'] ?? '') ?: ('Comparison ' . date('Y-m-d H:i'));

if (empty($_SESSION['sdcs_files']['A']) || empty($_SESSION['sdcs_files']['B'])) {
    json_response(['success' => false, 'message' => 'Please upload both File A and File B first.'], 422);
}
if (empty($compareBy)) {
    json_response(['success' => false, 'message' => 'Select at least one field to compare by.'], 422);
}

try {
    $pathA = $_SESSION['sdcs_files']['A']['path'];
    $pathB = $_SESSION['sdcs_files']['B']['path'];

    $readerA = new ExcelReader($pathA);
    $readerB = new ExcelReader($pathB);

    $mappedRowsA = map_rows_generator($readerA, $mappingA);
    $mappedRowsB = map_rows_generator($readerB, $mappingB);

    $rules = ['compareBy' => $compareBy, 'customFields' => []];
    $comparator = new Comparator($rules, $matchMode);
    $comparator->indexDataset($mappedRowsA, 'A');
    $comparator->indexDataset($mappedRowsB, 'B');

    $output = $comparator->compare();

    // Cache full results in session for export/print (avoid re-reading files each export)
    $_SESSION['sdcs_last_result'] = [
        'summary' => $output['summary'],
        'results' => $output['results'],
        'session_name' => $sessionName,
        'file_a_name' => $_SESSION['sdcs_files']['A']['original_name'],
        'file_b_name' => $_SESSION['sdcs_files']['B']['original_name'],
    ];

    $sessionId = null;
    try {
        $sessionId = ComparisonSession::create([
            'session_name' => $sessionName,
            'file_a_name' => $_SESSION['sdcs_files']['A']['original_name'],
            'file_b_name' => $_SESSION['sdcs_files']['B']['original_name'],
            'mapping' => ['a' => $mappingA, 'b' => $mappingB],
            'rules' => $rules,
            'match_mode' => $matchMode,
            'summary' => $output['summary'],
            'results' => $output['results'],
        ]);
        $_SESSION['sdcs_last_result']['session_id'] = $sessionId;
    } catch (Throwable $dbEx) {
        // History persistence is best-effort; comparison still succeeds without DB.
        ErrorLogger::log('Could not persist comparison session (DB may be unavailable): ' . $dbEx->getMessage());
    }

    json_response([
        'success' => true,
        'session_id' => $sessionId,
        'summary' => $output['summary'],
        'results' => $output['results'],
        'duplicates' => $output['duplicates'],
    ]);
} catch (Throwable $e) {
    ErrorLogger::log('Comparison failed: ' . $e->getMessage());
    json_response(['success' => false, 'message' => 'Comparison failed: ' . $e->getMessage()], 500);
}

/**
 * Generator that reads raw spreadsheet rows and maps them into the
 * canonical associative structure expected by Comparator, based on the
 * column-index mapping chosen in the wizard.
 *
 * @param ExcelReader $reader
 * @param array $mapping ['name'=>colIndex, 'ic'=>colIndex, 'student_id'=>colIndex, 'email'=>colIndex, 'phone'=>colIndex]
 */
function map_rows_generator(ExcelReader $reader, array $mapping): Generator
{
    $isFirstRow = true;
    foreach ($reader->rows() as $rowNo => $row) {
        if ($isFirstRow) {
            $isFirstRow = false; // skip header row
            continue;
        }
        $mapped = [
            'name' => isset($mapping['name']) && $mapping['name'] !== null ? ($row[$mapping['name']] ?? '') : '',
            'ic' => isset($mapping['ic']) && $mapping['ic'] !== null ? ($row[$mapping['ic']] ?? '') : '',
            'student_id' => isset($mapping['student_id']) && $mapping['student_id'] !== null ? ($row[$mapping['student_id']] ?? '') : '',
            'email' => isset($mapping['email']) && $mapping['email'] !== null ? ($row[$mapping['email']] ?? '') : '',
            'phone' => isset($mapping['phone']) && $mapping['phone'] !== null ? ($row[$mapping['phone']] ?? '') : '',
            'custom' => [],
        ];
        yield $rowNo => $mapped;
    }
}
