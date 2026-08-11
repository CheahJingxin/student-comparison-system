<?php
require_once __DIR__ . '/includes/bootstrap.php';

$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $message = 'Invalid security token. Please try again.';
        $messageType = 'danger';
    } else {
        $maxUploadMb = max(1, (int) ($_POST['max_upload_mb'] ?? 100));
        $allowedExt = sanitize_string($_POST['allowed_extensions'] ?? 'xlsx,xls,csv');
        $defaultMode = in_array($_POST['default_match_mode'] ?? 'smart', ['smart', 'exact'], true) ? $_POST['default_match_mode'] : 'smart';
        $defaultLang = in_array($_POST['default_language'] ?? 'en', ['en', 'zh', 'ms'], true) ? $_POST['default_language'] : 'en';
        $theme = in_array($_POST['theme'] ?? 'light', ['light', 'dark'], true) ? $_POST['theme'] : 'light';
        $timezone = sanitize_string($_POST['timezone'] ?? DEFAULT_TIMEZONE);

        Settings::setMany([
            'max_upload_size' => $maxUploadMb * 1024 * 1024,
            'allowed_extensions' => $allowedExt,
            'default_match_mode' => $defaultMode,
            'default_language' => $defaultLang,
            'theme' => $theme,
            'timezone' => $timezone,
        ]);

        $message = __t('settings_saved');
        $messageType = 'success';
    }
}

$currentMaxMb = round(((int) Settings::get('max_upload_size', MAX_UPLOAD_SIZE)) / (1024 * 1024));
$currentExt = Settings::get('allowed_extensions', implode(',', ALLOWED_EXTENSIONS));
$currentMode = Settings::get('default_match_mode', DEFAULT_MATCH_MODE);
$currentLang = Settings::get('default_language', DEFAULT_LANGUAGE);
$currentTheme = Settings::get('theme', DEFAULT_THEME);
$currentTz = Settings::get('timezone', DEFAULT_TIMEZONE);

$pageTitle = __t('nav_settings');
include __DIR__ . '/includes/header.php';
?>

<?php if ($message): ?>
<div class="alert alert-<?= e($messageType) ?> alert-dismissible fade show"><?= e($message) ?>
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="card shadow-sm">
  <div class="card-body">
    <h6 class="card-title mb-4"><i class="fa-solid fa-gear me-1"></i> System Settings</h6>
    <form method="post" class="row g-3">
      <?= csrf_field() ?>

      <div class="col-md-6">
        <label class="form-label">Maximum Upload Size (MB)</label>
        <input type="number" min="1" max="500" class="form-control" name="max_upload_mb" value="<?= e($currentMaxMb) ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Allowed Extensions</label>
        <input type="text" class="form-control" name="allowed_extensions" value="<?= e($currentExt) ?>" placeholder="xlsx,xls,csv">
      </div>

      <div class="col-md-6">
        <label class="form-label">Default Comparison Mode</label>
        <select class="form-select" name="default_match_mode">
          <option value="smart" <?= $currentMode === 'smart' ? 'selected' : '' ?>>Smart Match</option>
          <option value="exact" <?= $currentMode === 'exact' ? 'selected' : '' ?>>Exact Match</option>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Default Language</label>
        <select class="form-select" name="default_language">
          <option value="en" <?= $currentLang === 'en' ? 'selected' : '' ?>>English</option>
          <option value="zh" <?= $currentLang === 'zh' ? 'selected' : '' ?>>中文 (Chinese)</option>
          <option value="ms" <?= $currentLang === 'ms' ? 'selected' : '' ?>>Bahasa Melayu</option>
        </select>
      </div>

      <div class="col-md-6">
        <label class="form-label">Theme</label>
        <select class="form-select" name="theme">
          <option value="light" <?= $currentTheme === 'light' ? 'selected' : '' ?>>Light</option>
          <option value="dark" <?= $currentTheme === 'dark' ? 'selected' : '' ?>>Dark</option>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Timezone</label>
        <input type="text" class="form-control" name="timezone" value="<?= e($currentTz) ?>" placeholder="Asia/Kuala_Lumpur">
      </div>

      <div class="col-12 text-end">
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i> Save Settings</button>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
