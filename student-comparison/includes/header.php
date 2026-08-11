<!DOCTYPE html>
<html lang="<?= e(Language::current()) ?>" data-bs-theme="<?= e(current_theme()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e(__t('app_name')) ?></title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link href="https://cdn.datatables.net/1.13.11/css/dataTables.bootstrap5.min.css" rel="stylesheet">
<link href="assets/css/app.css" rel="stylesheet">
</head>
<body>
<div class="app-shell">
<?php include __DIR__ . '/sidebar.php'; ?>

<div class="app-content">
  <nav class="topbar d-flex align-items-center justify-content-between px-3 py-2 border-bottom">
    <button id="sidebarToggle" class="btn btn-sm btn-outline-secondary d-lg-none">
      <i class="fa-solid fa-bars"></i>
    </button>
    <h5 class="mb-0 d-none d-md-block"><?= e($pageTitle ?? __t('app_name')) ?></h5>
    <div class="d-flex align-items-center gap-2">
      <select id="languageSwitch" class="form-select form-select-sm" style="width:auto">
        <option value="en" <?= Language::current() === 'en' ? 'selected' : '' ?>>English</option>
        <option value="zh" <?= Language::current() === 'zh' ? 'selected' : '' ?>>中文</option>
        <option value="ms" <?= Language::current() === 'ms' ? 'selected' : '' ?>>Bahasa Melayu</option>
      </select>
      <button id="themeToggle" class="btn btn-sm btn-outline-secondary" title="Toggle dark/light mode">
        <i class="fa-solid <?= current_theme() === 'dark' ? 'fa-sun' : 'fa-moon' ?>"></i>
      </button>
    </div>
  </nav>
  <main class="p-3 p-md-4">
