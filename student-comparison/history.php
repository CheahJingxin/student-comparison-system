<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (isset($_GET['delete'])) {
    if (csrf_verify($_GET['csrf_token'] ?? '')) {
        ComparisonSession::delete((int) $_GET['delete']);
    }
    redirect('history.php');
}

$sessions = [];
$dbError = null;
try {
    $sessions = ComparisonSession::listRecent(50);
} catch (Throwable $e) {
    $dbError = 'History is unavailable: the database has not been configured yet. See sql/schema.sql.';
}

$pageTitle = __t('nav_history');
include __DIR__ . '/includes/header.php';
?>

<?php if ($dbError): ?>
<div class="alert alert-warning"><?= e($dbError) ?></div>
<?php endif; ?>

<div class="card shadow-sm">
  <div class="card-body">
    <h6 class="card-title mb-3"><i class="fa-solid fa-clock-rotate-left me-1"></i> Recently Compared Files</h6>
    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>Session</th><th>File A</th><th>File B</th><th>Matched</th>
            <th>Match %</th><th>Mode</th><th>Date</th><th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php if (empty($sessions)): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">No comparison history yet. Run a comparison to see it here.</td></tr>
        <?php endif; ?>
        <?php foreach ($sessions as $s): ?>
          <tr>
            <td><?= e($s['session_name']) ?></td>
            <td><?= e($s['file_a_name']) ?></td>
            <td><?= e($s['file_b_name']) ?></td>
            <td><span class="badge bg-success"><?= (int) $s['matched'] ?></span></td>
            <td><?= e($s['matching_percentage']) ?>%</td>
            <td><span class="badge bg-secondary text-uppercase"><?= e($s['match_mode']) ?></span></td>
            <td><?= e(date('d M Y, H:i', strtotime($s['created_at']))) ?></td>
            <td class="text-end">
              <a href="report.php?session_id=<?= (int) $s['id'] ?>" class="btn btn-sm btn-outline-primary" title="Re-open">
                <i class="fa-solid fa-folder-open"></i>
              </a>
              <a href="ajax/export.php?format=excel&session_id=<?= (int) $s['id'] ?>" class="btn btn-sm btn-outline-success" title="Export Excel">
                <i class="fa-solid fa-file-excel"></i>
              </a>
              <a href="history.php?delete=<?= (int) $s['id'] ?>&csrf_token=<?= e(csrf_token()) ?>"
                 class="btn btn-sm btn-outline-danger" title="Delete"
                 onclick="return confirm('Delete this comparison session permanently?');">
                <i class="fa-solid fa-trash"></i>
              </a>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
