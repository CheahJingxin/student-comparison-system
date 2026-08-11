<?php
/**
 * ajax/upload.php
 * Handles a single file upload (File A or File B), validates it,
 * stores it safely, and returns a preview (first 20 rows) plus an
 * auto-detected column header mapping suggestion.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
csrf_require();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['file'])) {
    json_response(['success' => false, 'message' => __t('invalid_upload')], 400);
}

$slot = in_array($_POST['slot'] ?? '', ['A', 'B'], true) ? $_POST['slot'] : null;
if (!$slot) {
    json_response(['success' => false, 'message' => 'Invalid file slot.'], 400);
}

$file = $_FILES['file'];
$errors = UploadValidator::validate($file);
if (!empty($errors)) {
    json_response(['success' => false, 'message' => implode(' ', $errors)], 422);
}

try {
    $storedPath = UploadValidator::store($file, 'file_' . $slot);

    $_SESSION['sdcs_files'][$slot] = [
        'path' => $storedPath,
        'original_name' => $file['name'],
        'size' => $file['size'],
    ];

    $reader = new ExcelReader($storedPath);
    $previewRows = $reader->preview(21); // first row = header, next 20 = data preview

    if (empty($previewRows)) {
        json_response(['success' => false, 'message' => 'The uploaded file appears to be empty.'], 422);
    }

    $headerRow = array_shift($previewRows); // row 1
    $headers = array_map(fn($h) => trim((string) $h), $headerRow);

    $suggestedMapping = suggest_column_mapping($headers);

    // Approximate row count (excluding header)
    $totalRows = max(0, $reader->countRows() - 1);

    json_response([
        'success' => true,
        'slot' => $slot,
        'file_name' => $file['name'],
        'file_size' => format_bytes($file['size']),
        'headers' => $headers,
        'preview' => $previewRows,
        'suggested_mapping' => $suggestedMapping,
        'total_rows' => $totalRows,
    ]);
} catch (Throwable $e) {
    ErrorLogger::log('Upload processing failed: ' . $e->getMessage());
    json_response(['success' => false, 'message' => 'Failed to process the uploaded file. Please check the file format.'], 500);
}

/**
 * Fuzzy-match spreadsheet headers to canonical field names.
 */
function suggest_column_mapping(array $headers): array
{
    $patterns = [
        'name' => ['student name', 'name', 'full name', 'nama pelajar', 'nama'],
        'ic' => ['ic number', 'ic no', 'ic', 'nric', 'identity card', 'no kp'],
        'student_id' => ['student id', 'matric no', 'matric number', 'id', 'reg no', 'registration number'],
        'email' => ['email', 'e-mail', 'email address'],
        'phone' => ['phone', 'phone number', 'mobile', 'contact', 'tel'],
        'course' => ['course', 'programme', 'program'],
        'gender' => ['gender', 'sex'],
        'status' => ['status'],
    ];

    $mapping = [];
    foreach ($patterns as $field => $variants) {
        $bestIndex = null;
        foreach ($headers as $idx => $header) {
            $normalizedHeader = strtolower(trim((string) $header));
            if (in_array($normalizedHeader, $variants, true)) {
                $bestIndex = $idx;
                break;
            }
        }
        if ($bestIndex === null) {
            // partial match fallback
            foreach ($headers as $idx => $header) {
                $normalizedHeader = strtolower(trim((string) $header));
                foreach ($variants as $variant) {
                    if ($normalizedHeader !== '' && str_contains($normalizedHeader, $variant)) {
                        $bestIndex = $idx;
                        break 2;
                    }
                }
            }
        }
        $mapping[$field] = $bestIndex;
    }
    return $mapping;
}
