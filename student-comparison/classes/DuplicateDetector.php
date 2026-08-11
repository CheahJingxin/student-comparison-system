<?php
/**
 * DuplicateDetector.php
 * Standalone utility to detect duplicate rows within a single dataset,
 * independent of the cross-file Comparator (used e.g. for a quick
 * "check this file for duplicates" feature before comparison).
 */

class DuplicateDetector
{
    private array $rules;
    private string $mode;

    public function __construct(array $rules, string $mode = 'smart')
    {
        $this->rules = $rules;
        $this->mode = $mode;
    }

    /**
     * @param iterable $rows associative rows (canonical field names)
     * @return array{count:int, groups: array<int, array{key:string, rows: array}>}
     */
    public function detect(iterable $rows): array
    {
        $seen = [];
        $groups = [];

        foreach ($rows as $rowNo => $row) {
            if (Normalizer::isEmptyRow($row)) {
                continue;
            }
            $key = $this->buildKey($row);
            $row['_row_no'] = $rowNo;

            if (isset($seen[$key])) {
                if (!isset($groups[$key])) {
                    $groups[$key] = [$seen[$key]];
                }
                $groups[$key][] = $row;
            } else {
                $seen[$key] = $row;
            }
        }

        $out = [];
        $totalDuplicateRows = 0;
        foreach ($groups as $key => $rows) {
            $totalDuplicateRows += count($rows);
            $out[] = ['key' => $key, 'count' => count($rows), 'rows' => $rows];
        }

        return ['count' => $totalDuplicateRows, 'groups' => $out];
    }

    private function buildKey(array $row): string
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
}
