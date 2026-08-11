<?php
/**
 * Exporter.php
 * Exports comparison results to Excel (.xlsx), CSV, or PDF, including a
 * summary page / header block.
 */

require_once BASE_PATH . '/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

class Exporter
{
    private array $summary;
    private array $results;
    private string $title;

    public function __construct(array $summary, array $results, string $title = 'Comparison Report')
    {
        $this->summary = $summary;
        $this->results = $results;
        $this->title = $title;
    }

    private function statusColor(string $status): string
    {
        return match ($status) {
            'matched' => 'C6EFCE',
            'modified' => 'FFEB9C',
            'missing_in_a', 'missing_in_b' => 'FFC7CE',
            'duplicate' => 'BDD7EE',
            default => 'FFFFFF',
        };
    }

    private function statusFontColor(string $status): string
    {
        return match ($status) {
            'matched' => '006100',
            'modified' => '9C6500',
            'missing_in_a', 'missing_in_b' => '9C0006',
            'duplicate' => '1F4E78',
            default => '000000',
        };
    }

    /**
     * Build the summary + result sheet for Excel export, return the Spreadsheet object.
     */
    private function buildSpreadsheet(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();

        // ---- Summary sheet ----
        $summarySheet = $spreadsheet->getActiveSheet();
        $summarySheet->setTitle('Summary');
        $summarySheet->setCellValue('A1', $this->title);
        $summarySheet->mergeCells('A1:B1');
        $summarySheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $summarySheet->setCellValue('A2', 'Generated: ' . date('Y-m-d H:i:s'));
        $summarySheet->mergeCells('A2:B2');

        $row = 4;
        $labels = [
            'Total Students in File A' => $this->summary['total_a'] ?? 0,
            'Total Students in File B' => $this->summary['total_b'] ?? 0,
            'Matched' => $this->summary['matched'] ?? 0,
            'Not Matched' => $this->summary['not_matched'] ?? 0,
            'Missing in File A' => $this->summary['missing_in_a'] ?? 0,
            'Missing in File B' => $this->summary['missing_in_b'] ?? 0,
            'Duplicate Records' => $this->summary['duplicate_records'] ?? 0,
            'Invalid Records' => $this->summary['invalid_records'] ?? 0,
            'Modified Records' => $this->summary['modified_records'] ?? 0,
            'Matching Percentage' => ($this->summary['matching_percentage'] ?? 0) . '%',
        ];
        foreach ($labels as $label => $value) {
            $summarySheet->setCellValue('A' . $row, $label);
            $summarySheet->setCellValue('B' . $row, $value);
            $summarySheet->getStyle('A' . $row)->getFont()->setBold(true);
            $row++;
        }
        $summarySheet->getColumnDimension('A')->setWidth(30);
        $summarySheet->getColumnDimension('B')->setWidth(20);

        // ---- Results sheet ----
        $resultsSheet = $spreadsheet->createSheet();
        $resultsSheet->setTitle('Results');
        $headers = ['No', 'Student Name A', 'Student Name B', 'IC A', 'IC B', 'Student ID A', 'Student ID B', 'Comparison Status', 'Difference', 'Remarks'];
        $resultsSheet->fromArray($headers, null, 'A1');
        $resultsSheet->getStyle('A1:J1')->getFont()->setBold(true);
        $resultsSheet->getStyle('A1:J1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('4472C4');
        $resultsSheet->getStyle('A1:J1')->getFont()->getColor()->setRGB('FFFFFF');

        $r = 2;
        foreach ($this->results as $row_) {
            $resultsSheet->fromArray([
                $row_['no'],
                $row_['name_a'],
                $row_['name_b'],
                $row_['ic_a'],
                $row_['ic_b'],
                $row_['student_id_a'],
                $row_['student_id_b'],
                strtoupper(str_replace('_', ' ', $row_['status'])),
                $row_['difference'],
                $row_['remarks'],
            ], null, 'A' . $r);

            $color = $this->statusColor($row_['status']);
            $font = $this->statusFontColor($row_['status']);
            $resultsSheet->getStyle('A' . $r . ':J' . $r)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($color);
            $resultsSheet->getStyle('A' . $r . ':J' . $r)->getFont()->getColor()->setRGB($font);
            $r++;
        }

        foreach (range('A', 'J') as $col) {
            $resultsSheet->getColumnDimension($col)->setAutoSize(true);
        }
        $resultsSheet->freezePane('A2');

        $spreadsheet->setActiveSheetIndex(0);
        return $spreadsheet;
    }

    public function toExcel(string $outputPath): string
    {
        $spreadsheet = $this->buildSpreadsheet();
        $writer = new Xlsx($spreadsheet);
        $writer->save($outputPath);
        return $outputPath;
    }

    public function toCsv(string $outputPath): string
    {
        $fh = fopen($outputPath, 'w');
        // BOM for Excel UTF-8 compatibility
        fwrite($fh, "\xEF\xBB\xBF");

        fputcsv($fh, ['Summary']);
        fputcsv($fh, ['Total Students in File A', $this->summary['total_a'] ?? 0]);
        fputcsv($fh, ['Total Students in File B', $this->summary['total_b'] ?? 0]);
        fputcsv($fh, ['Matched', $this->summary['matched'] ?? 0]);
        fputcsv($fh, ['Not Matched', $this->summary['not_matched'] ?? 0]);
        fputcsv($fh, ['Missing in File A', $this->summary['missing_in_a'] ?? 0]);
        fputcsv($fh, ['Missing in File B', $this->summary['missing_in_b'] ?? 0]);
        fputcsv($fh, ['Duplicate Records', $this->summary['duplicate_records'] ?? 0]);
        fputcsv($fh, ['Invalid Records', $this->summary['invalid_records'] ?? 0]);
        fputcsv($fh, ['Modified Records', $this->summary['modified_records'] ?? 0]);
        fputcsv($fh, ['Matching Percentage', ($this->summary['matching_percentage'] ?? 0) . '%']);
        fputcsv($fh, []);

        fputcsv($fh, ['No', 'Student Name A', 'Student Name B', 'IC A', 'IC B', 'Student ID A', 'Student ID B', 'Comparison Status', 'Difference', 'Remarks']);
        foreach ($this->results as $row_) {
            fputcsv($fh, [
                $row_['no'], $row_['name_a'], $row_['name_b'], $row_['ic_a'], $row_['ic_b'],
                $row_['student_id_a'], $row_['student_id_b'],
                strtoupper(str_replace('_', ' ', $row_['status'])), $row_['difference'], $row_['remarks'],
            ]);
        }
        fclose($fh);
        return $outputPath;
    }

    /**
     * Simple, dependency-free HTML-based "PDF" export.
     * If dompdf is available via composer it will be used for a true PDF;
     * otherwise falls back to a print-friendly HTML file with .pdf-style layout
     * that the browser can print/save as PDF.
     */
    public function toPdf(string $outputPath): string
    {
        $html = $this->buildHtmlReport();

        if (class_exists(\Dompdf\Dompdf::class)) {
            $dompdf = new \Dompdf\Dompdf(['isRemoteEnabled' => false]);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'landscape');
            $dompdf->render();
            file_put_contents($outputPath, $dompdf->output());
            return $outputPath;
        }

        // Fallback: save as .html with print styling; caller should name it .pdf.html
        // or instruct the user to print-to-PDF from the browser (see report.php print view).
        file_put_contents($outputPath, $html);
        return $outputPath;
    }

    public function buildHtmlReport(): string
    {
        ob_start();
        $summary = $this->summary;
        $results = $this->results;
        $title = $this->title;
        include BASE_PATH . '/templates/report_print.php';
        return ob_get_clean();
    }
}
