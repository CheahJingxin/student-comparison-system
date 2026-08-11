<?php
/**
 * ExcelReader.php
 * Memory-safe reader for .xlsx / .xls / .csv files.
 *
 * - CSV is streamed line-by-line using fgetcsv() (constant memory).
 * - XLSX/XLS uses PhpSpreadsheet with a read filter so only one chunk of
 *   rows is materialized in memory at a time (generator-based iteration).
 *
 * Usage:
 *   $reader = new ExcelReader('/path/to/file.xlsx');
 *   foreach ($reader->rows() as $rowIndex => $rowArray) { ... }
 */

require_once BASE_PATH . '/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Reader\Csv as CsvReader;

class ExcelChunkFilter implements IReadFilter
{
    private int $startRow;
    private int $endRow;

    public function setRange(int $startRow, int $endRow): void
    {
        $this->startRow = $startRow;
        $this->endRow = $endRow;
    }

    public function readCell($column, $row, $worksheetName = ''): bool
    {
        return ($row >= $this->startRow && $row <= $this->endRow);
    }
}

class ExcelReader
{
    private string $filePath;
    private string $extension;

    public function __construct(string $filePath)
    {
        if (!file_exists($filePath)) {
            throw new RuntimeException("File not found: {$filePath}");
        }
        $this->filePath = $filePath;
        $this->extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    }

    /**
     * Returns total (approximate) row count without loading full content.
     */
    public function countRows(): int
    {
        if ($this->extension === 'csv') {
            $count = 0;
            $handle = fopen($this->filePath, 'r');
            if ($handle === false) {
                return 0;
            }
            while (fgets($handle) !== false) {
                $count++;
            }
            fclose($handle);
            return $count;
        }

        // For xlsx/xls, use PhpSpreadsheet to get highest row without loading all cell data
        $reader = IOFactory::createReaderForFile($this->filePath);
        $reader->setReadDataOnly(true);
        $info = $reader->listWorksheetInfo($this->filePath);
        return $info[0]['totalRows'] ?? 0;
    }

    /**
     * Generator yielding rows as plain arrays (0-indexed columns), memory-safe.
     * Row indices returned start at 1 (1-based, matches spreadsheet row numbers).
     */
    public function rows(): Generator
    {
        if ($this->extension === 'csv') {
            yield from $this->readCsvRows();
        } else {
            yield from $this->readSpreadsheetRows();
        }
    }

    /**
     * Preview first N rows (used by import wizard Step 3).
     */
    public function preview(int $limit = 20): array
    {
        $out = [];
        foreach ($this->rows() as $i => $row) {
            $out[] = $row;
            if (count($out) >= $limit) {
                break;
            }
        }
        return $out;
    }

    // -------------------------------------------------------------
    // CSV streaming
    // -------------------------------------------------------------
    private function readCsvRows(): Generator
    {
        $handle = fopen($this->filePath, 'r');
        if ($handle === false) {
            throw new RuntimeException('Unable to open CSV file.');
        }

        // Detect BOM and strip it
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        // Try to auto-detect delimiter from first line
        $firstLine = fgets($handle);
        rewind($handle);
        if ($bom === "\xEF\xBB\xBF") {
            fseek($handle, 3);
        }
        $delimiter = $this->detectDelimiter($firstLine ?: '');

        $rowIndex = 0;
        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rowIndex++;
            // Skip fully-null single-column blank lines
            if (count($data) === 1 && ($data[0] === null || trim((string) $data[0]) === '')) {
                yield $rowIndex => [];
                continue;
            }
            yield $rowIndex => $data;
        }
        fclose($handle);
    }

    private function detectDelimiter(string $line): string
    {
        $candidates = [',', ';', "\t", '|'];
        $best = ',';
        $bestCount = 0;
        foreach ($candidates as $d) {
            $count = substr_count($line, $d);
            if ($count > $bestCount) {
                $bestCount = $count;
                $best = $d;
            }
        }
        return $best;
    }

    // -------------------------------------------------------------
    // XLSX / XLS chunked reading
    // -------------------------------------------------------------
    private function readSpreadsheetRows(): Generator
    {
        $reader = IOFactory::createReaderForFile($this->filePath);
        $reader->setReadDataOnly(true);

        $info = $reader->listWorksheetInfo($this->filePath);
        $totalRows = $info[0]['totalRows'] ?? 0;

        $chunkSize = READ_CHUNK_SIZE;
        $filter = new ExcelChunkFilter();
        $reader->setReadFilter($filter);

        for ($start = 1; $start <= $totalRows; $start += $chunkSize) {
            $end = min($start + $chunkSize - 1, $totalRows);
            $filter->setRange($start, $end);

            $spreadsheet = $reader->load($this->filePath);
            $sheet = $spreadsheet->getActiveSheet();

            foreach ($sheet->getRowIterator($start, $end) as $row) {
                $rowIndex = $row->getRowIndex();
                $cellIterator = $row->getCellIterator();
                $cellIterator->setIterateOnlyExistingCells(false);
                $rowData = [];
                foreach ($cellIterator as $cell) {
                    $rowData[] = $cell->getFormattedValue();
                }
                yield $rowIndex => $rowData;
            }

            // Free memory aggressively between chunks
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet, $sheet);
        }
    }
}
