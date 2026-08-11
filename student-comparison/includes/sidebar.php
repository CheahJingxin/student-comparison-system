<?php $current = basename($_SERVER['SCRIPT_NAME']); ?>
<aside class="sidebar" id="appSidebar">
  <div class="sidebar-brand d-flex align-items-center gap-2 px-3 py-3">
    <i class="fa-solid fa-users-rectangle fa-lg"></i>
    <span class="fw-bold">SDCS</span>
  </div>
  <ul class="nav flex-column px-2">
    <li class="nav-item">
      <a class="nav-link <?= $current === 'index.php' ? 'active' : '' ?>" href="index.php">
        <i class="fa-solid fa-gauge-high me-2"></i><?= e(__t('nav_dashboard')) ?>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $current === 'index.php' ? '' : '' ?>" href="index.php?new=1">
        <i class="fa-solid fa-file-circle-plus me-2"></i><?= e(__t('nav_new_comparison')) ?>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $current === 'history.php' ? 'active' : '' ?>" href="history.php">
        <i class="fa-solid fa-clock-rotate-left me-2"></i><?= e(__t('nav_history')) ?>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $current === 'report.php' ? 'active' : '' ?>" href="report.php">
        <i class="fa-solid fa-chart-pie me-2"></i><?= e(__t('nav_report')) ?>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $current === 'settings.php' ? 'active' : '' ?>" href="settings.php">
        <i class="fa-solid fa-gear me-2"></i><?= e(__t('nav_settings')) ?>
      </a>
    </li>
  </ul>
</aside>
