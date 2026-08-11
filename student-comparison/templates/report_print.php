<?php
/**
 * templates/report_print.php
 * Standalone HTML used both for direct browser printing and as the
 * source markup for PDF generation (via dompdf when available).
 * Expects $summary, $results, $title in scope (see Exporter::buildHtmlReport()).
 */
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($title) ?></title>
<style>
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; color: #222; }
  h1 { font-size: 20px; margin-bottom: 0; }
  .meta { color: #666; margin-bottom: 16px; }
  table { width: 100%; border-collapse: collapse; margin-top: 10px; }
  th, td { border: 1px solid #ccc; padding: 5px 7px; text-align: left; }
  th { background: #4472C4; color: #fff; }
  .summary-table td:first-child { font-weight: bold; width: 60%; }
  .status-matched { background: #C6EFCE; color: #006100; }
  .status-modified { background: #FFEB9C; color: #9C6500; }
  .status-missing_in_a, .status-missing_in_b { background: #FFC7CE; color: #9C0006; }
  @media print {
    .no-print { display: none; }
  }
</style>
</head>
<body>
  <h1><?= htmlspecialchars($title) ?></h1>
  <div class="meta">Generated: <?= date('Y-m-d H:i:s') ?></div>

  <table class="summary-table">
    <tr><td>Total Students in File A</td><td><?= (int) ($summary['total_a'] ?? 0) ?></td></tr>
    <tr><td>Total Students in File B</td><td><?= (int) ($summary['total_b'] ?? 0) ?></td></tr>
    <tr><td>Matched</td><td><?= (int) ($summary['matched'] ?? 0) ?></td></tr>
    <tr><td>Not Matched</td><td><?= (int) ($summary['not_matched'] ?? 0) ?></td></tr>
    <tr><td>Missing in File A</td><td><?= (int) ($summary['missing_in_a'] ?? 0) ?></td></tr>
    <tr><td>Missing in File B</td><td><?= (int) ($summary['missing_in_b'] ?? 0) ?></td></tr>
    <tr><td>Duplicate Records</td><td><?= (int) ($summary['duplicate_records'] ?? 0) ?></td></tr>
    <tr><td>Invalid Records</td><td><?= (int) ($summary['invalid_records'] ?? 0) ?></td></tr>
    <tr><td>Modified Records</td><td><?= (int) ($summary['modified_records'] ?? 0) ?></td></tr>
    <tr><td>Matching Percentage</td><td><?= htmlspecialchars((string) ($summary['matching_percentage'] ?? 0)) ?>%</td></tr>
  </table>

  <button class="no-print" onclick="window.print()">Print / Save as PDF</button>

  <table>
    <thead>
      <tr>
        <th>No</th><th>Name A</th><th>Name B</th><th>IC A</th><th>IC B</th>
        <th>ID A</th><th>ID B</th><th>Status</th><th>Difference</th><th>Remarks</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach (($results ?? []) as $row): ?>
      <tr class="status-<?= htmlspecialchars($row['status']) ?>">
        <td><?= (int) $row['no'] ?></td>
        <td><?= htmlspecialchars($row['name_a']) ?></td>
        <td><?= htmlspecialchars($row['name_b']) ?></td>
        <td><?= htmlspecialchars($row['ic_a']) ?></td>
        <td><?= htmlspecialchars($row['ic_b']) ?></td>
        <td><?= htmlspecialchars($row['student_id_a']) ?></td>
        <td><?= htmlspecialchars($row['student_id_b']) ?></td>
        <td><?= htmlspecialchars(strtoupper(str_replace('_', ' ', $row['status']))) ?></td>
        <td><?= htmlspecialchars($row['difference']) ?></td>
        <td><?= htmlspecialchars($row['remarks']) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</body>
</html>
