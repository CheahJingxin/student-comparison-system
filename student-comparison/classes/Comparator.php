<?php
/**
 * Comparator.php
 * The matching engine. Compares two datasets (already mapped to a common
 * column schema) according to a configurable rule set and match mode.
 *
 * Rule options (passed in $rules['compareBy']):
 *   name, ic, student_id, email, phone, custom
 * (any combination, e.g. ['name','ic'])
 *
 * Match modes:
 *   'exact' - raw case-sensitive string equality
 *   'smart' - normalized comparison (see Normalizer)
 */

class Comparator
{
    private array $rules;
    private string $mode;

    /** @var array<string,array> index of File A rows keyed by composite match key */
    private array $indexA = [];
    /** @var array<string,array> index of File B rows keyed by composite match key */
    private array $indexB = [];

    private array $duplicatesA = [];
    private array $duplicatesB = [];

    public function __construct(array $rules, string $mode = 'smart')
    {
        $this->rules = $rules;
        $this->mode = in_array($mode, ['exact', 'smart'], true) ? $mode : 'smart';
    }

    /**
     * Build a comparison key for a row based on the active comparison rules.
     * $row is an associative array keyed by canonical field names:
     * name, ic, student_id, email, phone, custom (array of custom field values)
     */
    public function buildKey(array $row): string
    {
        $parts = [];
        foreach ($this->rules['compareBy'] as $field) {
            if ($field === 'custom') {
                foreach ($this->rules['customFields'] ?? [] as $cf) {
                    $parts[] = $this->normalizeField($cf, $row['custom'][$cf] ?? '');
                }
                continue;
            }
            $parts[] = $this->normalizeField($field, $row[$field] ?? '');
        }
        return implode('||', $parts);
    }

    private function normalizeField(string $field, $value): string
    {
        $value = (string) $value;
        if ($this->mode === 'exact') {
            return trim($value);
        }
        // smart mode
        switch ($field) {
            case 'ic':
                return Normalizer::normalizeIC($value);
            case 'name':
                return Normalizer::normalizeName($value);
            case 'email':
                return Normalizer::normalizeEmail($value);
            case 'phone':
                return Normalizer::normalizePhone($value);
            default:
                return Normalizer::normalizeGeneric($value);
        }
    }

    /**
     * Index a dataset (generator of rows) for File A or File B.
     * Also collects duplicate detection info as a side effect.
     *
     * @param iterable $rows associative rows already mapped to canonical fields
     * @param string $which 'A' or 'B'
     */
    public function indexDataset(iterable $rows, string $which): void
    {
        $target = ($which === 'A') ? $this->indexA : $this->indexB;
        $dupTarget = ($which === 'A') ? $this->duplicatesA : $this->duplicatesB;

        foreach ($rows as $rowNo => $row) {
            if (Normalizer::isEmptyRow($row)) {
                continue; // skip blank rows entirely
            }
            $key = $this->buildKey($row);
            $row['_row_no'] = $rowNo;

            if (isset($target[$key])) {
                // duplicate found
                $dupTarget[$key][] = $row;
                if (!isset($dupTarget[$key . '__first_recorded'])) {
                    // ensure the first occurrence is also included in the duplicate group
                    $dupTarget[$key][] = $target[$key];
                    $dupTarget[$key . '__first_recorded'] = true;
                }
            } else {
                $target[$key] = $row;
            }
        }

        if ($which === 'A') {
            $this->indexA = $target;
            $this->duplicatesA = $dupTarget;
        } else {
            $this->indexB = $target;
            $this->duplicatesB = $dupTarget;
        }
    }

    /**
     * Run the comparison across both indexed datasets and return a structured result set.
     */
    public function compare(): array
    {
        $results = [];
        $rowCounter = 0;

        $keysA = array_keys($this->indexA);
        $keysB = array_keys($this->indexB);
        $allKeys = array_unique(array_merge($keysA, $keysB));

        $summary = [
            'total_a' => count($this->indexA),
            'total_b' => count($this->indexB),
            'matched' => 0,
            'not_matched' => 0,
            'missing_in_a' => 0,
            'missing_in_b' => 0,
            'duplicate_records' => $this->countDuplicateGroups(),
            'invalid_records' => 0,
            'modified_records' => 0,
        ];

        foreach ($allKeys as $key) {
            $rowCounter++;
            $inA = isset($this->indexA[$key]);
            $inB = isset($this->indexB[$key]);
            $rowA = $inA ? $this->indexA[$key] : null;
            $rowB = $inB ? $this->indexB[$key] : null;

            if ($inA && !Normalizer::isEmptyRow($rowA) && !empty($rowA['ic']) && !Normalizer::isValidIC($rowA['ic'])) {
                $summary['invalid_records']++;
            }
            if ($inB && !Normalizer::isEmptyRow($rowB) && !empty($rowB['ic']) && !Normalizer::isValidIC($rowB['ic'])) {
                $summary['invalid_records']++;
            }

            if ($inA && $inB) {
                $diffFields = $this->diffOtherFields($rowA, $rowB);
                $status = empty($diffFields) ? 'matched' : 'modified';
                if ($status === 'matched') {
                    $summary['matched']++;
                } else {
                    $summary['modified_records']++;
                }
                $results[] = [
                    'no' => $rowCounter,
                    'name_a' => $rowA['name'] ?? '',
                    'name_b' => $rowB['name'] ?? '',
                    'ic_a' => $rowA['ic'] ?? '',
                    'ic_b' => $rowB['ic'] ?? '',
                    'student_id_a' => $rowA['student_id'] ?? '',
                    'student_id_b' => $rowB['student_id'] ?? '',
                    'status' => $status,
                    'difference' => implode(', ', $diffFields),
                    'remarks' => $status === 'matched' ? 'Identical' : 'Field differences: ' . implode(', ', $diffFields),
                    'row_a' => $rowA['_row_no'] ?? null,
                    'row_b' => $rowB['_row_no'] ?? null,
                ];
            } elseif ($inA && !$inB) {
                $summary['missing_in_b']++;
                $summary['not_matched']++;
                $results[] = [
                    'no' => $rowCounter,
                    'name_a' => $rowA['name'] ?? '',
                    'name_b' => '',
                    'ic_a' => $rowA['ic'] ?? '',
                    'ic_b' => '',
                    'student_id_a' => $rowA['student_id'] ?? '',
                    'student_id_b' => '',
                    'status' => 'missing_in_b',
                    'difference' => 'Not found in File B',
                    'remarks' => 'Extra in File A / Missing in File B',
                    'row_a' => $rowA['_row_no'] ?? null,
                    'row_b' => null,
                ];
            } else {
                $summary['missing_in_a']++;
                $summary['not_matched']++;
                $results[] = [
                    'no' => $rowCounter,
                    'name_a' => '',
                    'name_b' => $rowB['name'] ?? '',
                    'ic_a' => '',
                    'ic_b' => $rowB['ic'] ?? '',
                    'student_id_a' => '',
                    'student_id_b' => $rowB['student_id'] ?? '',
                    'status' => 'missing_in_a',
                    'difference' => 'Not found in File A',
                    'remarks' => 'Extra in File B / Missing in File A',
                    'row_a' => null,
                    'row_b' => $rowB['_row_no'] ?? null,
                ];
            }
        }

        $summary['matching_percentage'] = $summary['total_a'] > 0
            ? round(($summary['matched'] / max($summary['total_a'], 1)) * 100, 2)
            : 0.0;

        return [
            'summary' => $summary,
            'results' => $results,
            'duplicates' => $this->getDuplicateReport(),
        ];
    }

    /**
     * Compare non-key fields to detect "modified" records (e.g. matched by IC but name differs).
     */
    private function diffOtherFields(array $rowA, array $rowB): array
    {
        $diffs = [];
        $fieldsToCheck = ['name', 'ic', 'student_id', 'email', 'phone'];
        foreach ($fieldsToCheck as $field) {
            $valA = trim((string) ($rowA[$field] ?? ''));
            $valB = trim((string) ($rowB[$field] ?? ''));
            if ($valA === '' && $valB === '') {
                continue;
            }
            $normA = $this->normalizeField($field, $valA);
            $normB = $this->normalizeField($field, $valB);
            if ($normA !== $normB) {
                $diffs[] = ucfirst(str_replace('_', ' ', $field));
            }
        }
        return $diffs;
    }

    private function countDuplicateGroups(): int
    {
        $count = 0;
        foreach ($this->duplicatesA as $k => $v) {
            if (str_ends_with((string) $k, '__first_recorded')) {
                continue;
            }
            $count += count($v);
        }
        foreach ($this->duplicatesB as $k => $v) {
            if (str_ends_with((string) $k, '__first_recorded')) {
                continue;
            }
            $count += count($v);
        }
        return $count;
    }

    public function getDuplicateReport(): array
    {
        $report = ['file_a' => [], 'file_b' => []];
        foreach ($this->duplicatesA as $k => $rows) {
            if (str_ends_with((string) $k, '__first_recorded')) {
                continue;
            }
            $report['file_a'][] = ['key' => $k, 'count' => count($rows), 'rows' => $rows];
        }
        foreach ($this->duplicatesB as $k => $rows) {
            if (str_ends_with((string) $k, '__first_recorded')) {
                continue;
            }
            $report['file_b'][] = ['key' => $k, 'count' => count($rows), 'rows' => $rows];
        }
        return $report;
    }
}
