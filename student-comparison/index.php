<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = __t('nav_dashboard');
include __DIR__ . '/includes/header.php';
?>

<div id="wizardApp">

  <ol class="wizard-steps" id="wizardSteps">
    <li class="active" data-step="1"><i class="fa-solid fa-upload d-block mb-1"></i><?= e(__t('step_upload')) ?></li>
    <li data-step="2"><i class="fa-solid fa-table-list d-block mb-1"></i><?= e(__t('step_preview')) ?></li>
    <li data-step="3"><i class="fa-solid fa-arrows-left-right d-block mb-1"></i><?= e(__t('step_mapping')) ?></li>
    <li data-step="4"><i class="fa-solid fa-sliders d-block mb-1"></i><?= e(__t('step_rules')) ?></li>
    <li data-step="5"><i class="fa-solid fa-chart-simple d-block mb-1"></i><?= e(__t('step_result')) ?></li>
  </ol>

  <!-- STEP 1: UPLOAD -->
  <div class="wizard-pane" data-pane="1">
    <div class="row g-4">
      <div class="col-md-6">
        <div class="card shadow-sm">
          <div class="card-body">
            <h6 class="card-title"><?= e(__t('upload_file_a')) ?></h6>
            <div class="dropzone" id="dropzoneA">
              <i class="fa-solid fa-cloud-arrow-up fa-2x mb-2 text-primary"></i>
              <p class="mb-1">Drag &amp; drop File A here, or click to browse</p>
              <small class="text-muted">.xlsx, .xls, .csv &mdash; up to 100MB</small>
              <input type="file" id="fileA" class="d-none" accept=".xlsx,.xls,.csv">
            </div>
            <div class="mt-3 d-none" id="progressWrapA">
              <div class="progress progress-upload"><div class="progress-bar" id="progressA" style="width:0%"></div></div>
              <small id="fileAInfo" class="text-muted"></small>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="card shadow-sm">
          <div class="card-body">
            <h6 class="card-title"><?= e(__t('upload_file_b')) ?></h6>
            <div class="dropzone" id="dropzoneB">
              <i class="fa-solid fa-cloud-arrow-up fa-2x mb-2 text-primary"></i>
              <p class="mb-1">Drag &amp; drop File B here, or click to browse</p>
              <small class="text-muted">.xlsx, .xls, .csv &mdash; up to 100MB</small>
              <input type="file" id="fileB" class="d-none" accept=".xlsx,.xls,.csv">
            </div>
            <div class="mt-3 d-none" id="progressWrapB">
              <div class="progress progress-upload"><div class="progress-bar bg-success" id="progressB" style="width:0%"></div></div>
              <small id="fileBInfo" class="text-muted"></small>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="text-end mt-4">
      <button class="btn btn-primary" id="btnToStep2" disabled><?= e(__t('btn_next')) ?> <i class="fa-solid fa-arrow-right ms-1"></i></button>
    </div>
  </div>

  <!-- STEP 2: PREVIEW -->
  <div class="wizard-pane d-none" data-pane="2">
    <ul class="nav nav-tabs" id="previewTabs">
      <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#previewA">File A Preview</button></li>
      <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#previewB">File B Preview</button></li>
    </ul>
    <div class="tab-content border border-top-0 p-3">
      <div class="tab-pane fade show active" id="previewA"><div class="table-responsive" id="previewTableA"></div></div>
      <div class="tab-pane fade" id="previewB"><div class="table-responsive" id="previewTableB"></div></div>
    </div>
    <div class="d-flex justify-content-between mt-4">
      <button class="btn btn-outline-secondary" data-back="1"><i class="fa-solid fa-arrow-left me-1"></i><?= e(__t('btn_back')) ?></button>
      <button class="btn btn-primary" id="btnToStep3"><?= e(__t('btn_next')) ?> <i class="fa-solid fa-arrow-right ms-1"></i></button>
    </div>
  </div>

  <!-- STEP 3: MAPPING -->
  <div class="wizard-pane d-none" data-pane="3">
    <div class="card shadow-sm">
      <div class="card-body">
        <h6 class="card-title mb-3">Map columns from each file to a standard field</h6>
        <div class="table-responsive">
          <table class="table align-middle" id="mappingTable">
            <thead>
              <tr><th>Standard Field</th><th>Column in File A</th><th>Column in File B</th></tr>
            </thead>
            <tbody id="mappingBody"></tbody>
          </table>
        </div>
        <small class="text-muted">Leave a field as "-- Not Mapped --" to exclude it from comparison and reports.</small>
      </div>
    </div>
    <div class="d-flex justify-content-between mt-4">
      <button class="btn btn-outline-secondary" data-back="2"><i class="fa-solid fa-arrow-left me-1"></i><?= e(__t('btn_back')) ?></button>
      <button class="btn btn-primary" id="btnToStep4"><?= e(__t('btn_next')) ?> <i class="fa-solid fa-arrow-right ms-1"></i></button>
    </div>
  </div>

  <!-- STEP 4: RULES -->
  <div class="wizard-pane d-none" data-pane="4">
    <div class="row g-4">
      <div class="col-md-6">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <h6 class="card-title">Compare By</h6>
            <div class="form-check"><input class="form-check-input compareByOpt" type="checkbox" value="name" id="cbName" checked><label class="form-check-label" for="cbName">Student Name</label></div>
            <div class="form-check"><input class="form-check-input compareByOpt" type="checkbox" value="ic" id="cbIc" checked><label class="form-check-label" for="cbIc">IC Number</label></div>
            <div class="form-check"><input class="form-check-input compareByOpt" type="checkbox" value="student_id" id="cbSid"><label class="form-check-label" for="cbSid">Student ID</label></div>
            <div class="form-check"><input class="form-check-input compareByOpt" type="checkbox" value="email" id="cbEmail"><label class="form-check-label" for="cbEmail">Email</label></div>
            <div class="form-check"><input class="form-check-input compareByOpt" type="checkbox" value="phone" id="cbPhone"><label class="form-check-label" for="cbPhone">Phone</label></div>
            <hr>
            <small class="text-muted">Presets:</small><br>
            <div class="btn-group btn-group-sm mt-1 flex-wrap" role="group">
              <button class="btn btn-outline-secondary preset-btn" data-preset="name">Name only</button>
              <button class="btn btn-outline-secondary preset-btn" data-preset="ic">IC only</button>
              <button class="btn btn-outline-secondary preset-btn" data-preset="name,ic">Name + IC</button>
              <button class="btn btn-outline-secondary preset-btn" data-preset="name,student_id">Name + Student ID</button>
              <button class="btn btn-outline-secondary preset-btn" data-preset="ic,student_id">IC + Student ID</button>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <h6 class="card-title">Matching Engine</h6>
            <div class="form-check mb-2">
              <input class="form-check-input" type="radio" name="matchMode" id="modeSmart" value="smart" checked>
              <label class="form-check-label" for="modeSmart"><strong>Smart Match</strong> &mdash; ignores case, spacing, dashes, slashes, dots</label>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="radio" name="matchMode" id="modeExact" value="exact">
              <label class="form-check-label" for="modeExact"><strong>Exact Match</strong> &mdash; strict case-sensitive comparison</label>
            </div>
            <hr>
            <label class="form-label small">Session Name</label>
            <input type="text" class="form-control form-control-sm" id="sessionName" placeholder="e.g. Semester 1 Enrollment Check">
          </div>
        </div>
      </div>
    </div>
    <div class="d-flex justify-content-between mt-4">
      <button class="btn btn-outline-secondary" data-back="3"><i class="fa-solid fa-arrow-left me-1"></i><?= e(__t('btn_back')) ?></button>
      <button class="btn btn-success" id="btnRunCompare"><i class="fa-solid fa-play me-1"></i><?= e(__t('btn_start_compare')) ?></button>
    </div>
  </div>

  <!-- STEP 5: RESULTS -->
  <div class="wizard-pane d-none" data-pane="5">
    <div class="row g-3 mb-4" id="statCards"></div>

    <div class="row g-3 mb-4">
      <div class="col-md-6">
        <div class="card shadow-sm"><div class="card-body"><canvas id="pieChart" height="220"></canvas></div></div>
      </div>
      <div class="col-md-6">
        <div class="card shadow-sm"><div class="card-body"><canvas id="barChart" height="220"></canvas></div></div>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-body">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
          <div class="d-flex gap-2 flex-wrap">
            <select class="form-select form-select-sm" id="statusFilter" style="width:auto">
              <option value="">All Status</option>
              <option value="matched">Matched</option>
              <option value="modified">Modified</option>
              <option value="missing_in_a">Missing in File A</option>
              <option value="missing_in_b">Missing in File B</option>
            </select>
          </div>
          <div class="d-flex gap-2">
            <button class="btn btn-sm btn-outline-success" data-export="excel"><i class="fa-solid fa-file-excel me-1"></i>Excel</button>
            <button class="btn btn-sm btn-outline-primary" data-export="csv"><i class="fa-solid fa-file-csv me-1"></i>CSV</button>
            <button class="btn btn-sm btn-outline-danger" data-export="pdf"><i class="fa-solid fa-file-pdf me-1"></i>PDF</button>
            <button class="btn btn-sm btn-outline-secondary" id="btnPrint"><i class="fa-solid fa-print me-1"></i>Print</button>
          </div>
        </div>
        <div class="table-responsive">
          <table class="table table-striped table-hover" id="resultsTable" style="width:100%">
            <thead>
              <tr>
                <th>No</th><th>Name A</th><th>Name B</th><th>IC A</th><th>IC B</th>
                <th>ID A</th><th>ID B</th><th>Status</th><th>Difference</th><th>Remarks</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="text-end mt-3">
      <button class="btn btn-outline-secondary" id="btnNewComparison"><i class="fa-solid fa-rotate-left me-1"></i>Start New Comparison</button>
    </div>
  </div>

</div>

<div class="spinner-overlay" id="spinnerOverlay">
  <div class="text-center text-white">
    <div class="spinner-border mb-2" role="status"></div>
    <div id="spinnerText">Processing...</div>
  </div>
</div>

<?php
$extraScripts = '<script src="assets/js/wizard.js"></script>';
include __DIR__ . '/includes/footer.php';
