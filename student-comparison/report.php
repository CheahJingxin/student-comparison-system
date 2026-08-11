<?php
require_once __DIR__ . '/includes/bootstrap.php';

$summary = null;
$title = 'Comparison Report';
$sessionId = isset($_GET['session_id']) ? (int) $_GET['session_id'] : null;

if ($sessionId) {
    try {
        $session = ComparisonSession::find($sessionId);
        if ($session) {
            $summary = [
                'total_a' => $session['total_a'], 'total_b' => $session['total_b'],
                'matched' => $session['matched'], 'not_matched' => $session['not_matched'],
                'missing_in_a' => $session['missing_in_a'], 'missing_in_b' => $session['missing_in_b'],
                'duplicate_records' => $session['duplicate_records'], 'invalid_records' => $session['invalid_records'],
                'modified_records' => $session['modified_records'], 'matching_percentage' => $session['matching_percentage'],
            ];
            $title = $session['session_name'];
        }
    } catch (Throwable $e) {
        // ignore, fall through to session cache
    }
} elseif (!empty($_SESSION['sdcs_last_result'])) {
    $summary = $_SESSION['sdcs_last_result']['summary'];
    $title = $_SESSION['sdcs_last_result']['session_name'];
}

$pageTitle = __t('nav_report');
include __DIR__ . '/includes/header.php';
?>

<?php if (!$summary): ?>
  <div class="alert alert-info">
    No comparison report available yet. <a href="index.php">Run a new comparison</a> or open one from
    <a href="history.php">history</a>.
  </div>
<?php else: ?>

  <h5 class="mb-3"><?= e($title) ?></h5>

  <div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
      <div class="card stat-card bg-grad-blue"><div class="card-body">
        <i class="fa-solid fa-users stat-icon"></i>
        <div class="small">Total A</div><h2><?= (int) $summary['total_a'] ?></h2>
      </div></div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card stat-card bg-grad-green"><div class="card-body">
        <i class="fa-solid fa-check-double stat-icon"></i>
        <div class="small">Matched</div><h2><?= (int) $summary['matched'] ?></h2>
      </div></div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card stat-card bg-grad-red"><div class="card-body">
        <i class="fa-solid fa-triangle-exclamation stat-icon"></i>
        <div class="small">Not Matched</div><h2><?= (int) $summary['not_matched'] ?></h2>
      </div></div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card stat-card bg-grad-purple"><div class="card-body">
        <i class="fa-solid fa-percent stat-icon"></i>
        <div class="small">Matching %</div><h2><?= e($summary['matching_percentage']) ?>%</h2>
      </div></div>
    </div>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-md-6">
      <div class="card shadow-sm"><div class="card-body"><canvas id="reportPie" height="240"></canvas></div></div>
    </div>
    <div class="col-md-6">
      <div class="card shadow-sm"><div class="card-body"><canvas id="reportBar" height="240"></canvas></div></div>
    </div>
  </div>

  <div class="d-flex gap-2 mb-4">
    <a href="ajax/export.php?format=excel<?= $sessionId ? '&session_id=' . $sessionId : '' ?>" class="btn btn-outline-success btn-sm"><i class="fa-solid fa-file-excel me-1"></i>Excel</a>
    <a href="ajax/export.php?format=csv<?= $sessionId ? '&session_id=' . $sessionId : '' ?>" class="btn btn-outline-primary btn-sm"><i class="fa-solid fa-file-csv me-1"></i>CSV</a>
    <a href="ajax/export.php?format=pdf<?= $sessionId ? '&session_id=' . $sessionId : '' ?>" class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-file-pdf me-1"></i>PDF</a>
  </div>

  <script>
    const reportSummary = <?= json_encode($summary) ?>;
  </script>

<?php endif; ?>

<?php
$extraScripts = '<script src="assets/js/report.js"></script>';
include __DIR__ . '/includes/footer.php';
