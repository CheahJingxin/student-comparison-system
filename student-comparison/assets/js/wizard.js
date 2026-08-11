/**
 * wizard.js
 * Drives the multi-step import wizard on index.php: upload -> preview ->
 * column mapping -> comparison rules -> run comparison -> results dashboard.
 */
(function () {
  const STANDARD_FIELDS = [
    { key: 'name', label: 'Student Name' },
    { key: 'ic', label: 'IC Number' },
    { key: 'student_id', label: 'Student ID' },
    { key: 'email', label: 'Email' },
    { key: 'phone', label: 'Phone' },
  ];

  const state = {
    A: null, // { headers, preview, suggested_mapping, total_rows, file_name }
    B: null,
    dataTable: null,
  };

  const spinner = document.getElementById('spinnerOverlay');
  const spinnerText = document.getElementById('spinnerText');
  function showSpinner(text) {
    spinnerText.textContent = text || 'Processing...';
    spinner.classList.add('show');
  }
  function hideSpinner() {
    spinner.classList.remove('show');
  }

  function goToStep(step) {
    document.querySelectorAll('.wizard-pane').forEach((p) => p.classList.add('d-none'));
    document.querySelector(`.wizard-pane[data-pane="${step}"]`).classList.remove('d-none');
    document.querySelectorAll('#wizardSteps li').forEach((li) => {
      const s = parseInt(li.dataset.step, 10);
      li.classList.remove('active', 'done');
      if (s === step) li.classList.add('active');
      else if (s < step) li.classList.add('done');
    });
  }

  document.querySelectorAll('[data-back]').forEach((btn) => {
    btn.addEventListener('click', () => goToStep(parseInt(btn.dataset.back, 10)));
  });

  // ---------------------------------------------------------------
  // STEP 1: Upload
  // ---------------------------------------------------------------
  function setupDropzone(zoneId, inputId, slot, progressWrapId, progressId, infoId) {
    const zone = document.getElementById(zoneId);
    const input = document.getElementById(inputId);
    zone.addEventListener('click', () => input.click());
    zone.addEventListener('dragover', (e) => { e.preventDefault(); zone.classList.add('dragover'); });
    zone.addEventListener('dragleave', () => zone.classList.remove('dragover'));
    zone.addEventListener('drop', (e) => {
      e.preventDefault();
      zone.classList.remove('dragover');
      if (e.dataTransfer.files.length) {
        input.files = e.dataTransfer.files;
        uploadFile(input.files[0], slot, progressWrapId, progressId, infoId);
      }
    });
    input.addEventListener('change', () => {
      if (input.files.length) uploadFile(input.files[0], slot, progressWrapId, progressId, infoId);
    });
  }

  function uploadFile(file, slot, progressWrapId, progressId, infoId) {
    const progressWrap = document.getElementById(progressWrapId);
    const progressBar = document.getElementById(progressId);
    const info = document.getElementById(infoId);
    progressWrap.classList.remove('d-none');
    progressBar.style.width = '0%';
    info.textContent = 'Uploading...';

    const formData = new FormData();
    formData.append('file', file);
    formData.append('slot', slot);
    formData.append('csrf_token', window.CSRF_TOKEN);

    const xhr = new XMLHttpRequest();
    xhr.open('POST', 'ajax/upload.php');
    xhr.upload.addEventListener('progress', (e) => {
      if (e.lengthComputable) {
        const pct = Math.round((e.loaded / e.total) * 100);
        progressBar.style.width = pct + '%';
      }
    });
    xhr.onload = () => {
      let res;
      try { res = JSON.parse(xhr.responseText); } catch (e) {
        info.textContent = 'Upload failed: invalid server response.';
        return;
      }
      if (!res.success) {
        info.textContent = 'Error: ' + res.message;
        progressBar.classList.add('bg-danger');
        Swal.fire('Upload Failed', res.message, 'error');
        return;
      }
      state[slot] = res;
      info.textContent = `${res.file_name} (${res.file_size}) - ~${res.total_rows} rows`;
      checkBothUploaded();
    };
    xhr.onerror = () => { info.textContent = 'Upload failed due to a network error.'; };
    xhr.send(formData);
  }

  function checkBothUploaded() {
    document.getElementById('btnToStep2').disabled = !(state.A && state.B);
  }

  setupDropzone('dropzoneA', 'fileA', 'A', 'progressWrapA', 'progressA', 'fileAInfo');
  setupDropzone('dropzoneB', 'fileB', 'B', 'progressWrapB', 'progressB', 'fileBInfo');

  document.getElementById('btnToStep2').addEventListener('click', () => {
    renderPreview('A', 'previewTableA');
    renderPreview('B', 'previewTableB');
    goToStep(2);
  });

  function renderPreview(slot, containerId) {
    const data = state[slot];
    const container = document.getElementById(containerId);
    if (!data) { container.innerHTML = '<p class="text-muted">No data.</p>'; return; }
    let html = '<table class="table table-sm table-bordered"><thead><tr>';
    data.headers.forEach((h) => { html += `<th>${escapeHtml(h || '(blank)')}</th>`; });
    html += '</tr></thead><tbody>';
    data.preview.forEach((row) => {
      html += '<tr>';
      data.headers.forEach((_, i) => { html += `<td>${escapeHtml(row[i] ?? '')}</td>`; });
      html += '</tr>';
    });
    html += '</tbody></table>';
    container.innerHTML = html;
  }

  function escapeHtml(v) {
    return String(v).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  }

  // ---------------------------------------------------------------
  // STEP 3: Column mapping
  // ---------------------------------------------------------------
  document.getElementById('btnToStep3').addEventListener('click', () => {
    buildMappingTable();
    goToStep(3);
  });

  function buildMappingTable() {
    const body = document.getElementById('mappingBody');
    body.innerHTML = '';
    STANDARD_FIELDS.forEach((field) => {
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td><strong>${field.label}</strong></td>
        <td>${buildHeaderSelect('map_a_' + field.key, state.A.headers, state.A.suggested_mapping[field.key])}</td>
        <td>${buildHeaderSelect('map_b_' + field.key, state.B.headers, state.B.suggested_mapping[field.key])}</td>
      `;
      body.appendChild(tr);
    });
  }

  function buildHeaderSelect(id, headers, selectedIndex) {
    let html = `<select class="form-select form-select-sm" id="${id}"><option value="">-- Not Mapped --</option>`;
    headers.forEach((h, i) => {
      const sel = (selectedIndex !== null && selectedIndex !== undefined && parseInt(selectedIndex, 10) === i) ? 'selected' : '';
      html += `<option value="${i}" ${sel}>${escapeHtml(h || '(blank col ' + (i + 1) + ')')}</option>`;
    });
    html += '</select>';
    return html;
  }

  function collectMapping(prefix) {
    const mapping = {};
    STANDARD_FIELDS.forEach((field) => {
      const el = document.getElementById(prefix + field.key);
      mapping[field.key] = el.value !== '' ? parseInt(el.value, 10) : null;
    });
    return mapping;
  }

  // ---------------------------------------------------------------
  // STEP 4: Rules
  // ---------------------------------------------------------------
  document.getElementById('btnToStep4').addEventListener('click', () => goToStep(4));

  document.querySelectorAll('.preset-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      const fields = btn.dataset.preset.split(',');
      document.querySelectorAll('.compareByOpt').forEach((cb) => {
        cb.checked = fields.includes(cb.value);
      });
    });
  });

  // ---------------------------------------------------------------
  // Run comparison
  // ---------------------------------------------------------------
  document.getElementById('btnRunCompare').addEventListener('click', async () => {
    const compareBy = Array.from(document.querySelectorAll('.compareByOpt:checked')).map((cb) => cb.value);
    if (compareBy.length === 0) {
      Swal.fire('Select Fields', 'Please select at least one field to compare by.', 'warning');
      return;
    }
    const matchMode = document.querySelector('input[name="matchMode"]:checked').value;
    const sessionName = document.getElementById('sessionName').value.trim();

    const payload = {
      mapping_a: collectMapping('map_a_'),
      mapping_b: collectMapping('map_b_'),
      compare_by: compareBy,
      match_mode: matchMode,
      session_name: sessionName,
    };

    showSpinner('Comparing student records...');
    try {
      const res = await fetch('ajax/compare.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.CSRF_TOKEN },
        body: JSON.stringify(payload),
      });
      const data = await res.json();
      hideSpinner();
      if (!data.success) {
        Swal.fire('Comparison Failed', data.message, 'error');
        return;
      }
      renderResults(data.summary, data.results);
      goToStep(5);
      Swal.fire({ icon: 'success', title: 'Comparison Complete', timer: 1400, showConfirmButton: false });
    } catch (e) {
      hideSpinner();
      Swal.fire('Error', 'Something went wrong while comparing files.', 'error');
    }
  });

  // ---------------------------------------------------------------
  // STEP 5: Results rendering
  // ---------------------------------------------------------------
  function renderResults(summary, results) {
    renderStatCards(summary);
    renderCharts(summary);
    renderTable(results);
  }

  function renderStatCards(s) {
    const cards = [
      { label: 'Total A', value: s.total_a, icon: 'fa-users', cls: 'bg-grad-blue' },
      { label: 'Total B', value: s.total_b, icon: 'fa-users', cls: 'bg-grad-blue' },
      { label: 'Matched', value: s.matched, icon: 'fa-check-double', cls: 'bg-grad-green' },
      { label: 'Not Matched', value: s.not_matched, icon: 'fa-xmark', cls: 'bg-grad-red' },
      { label: 'Missing in A', value: s.missing_in_a, icon: 'fa-person-circle-question', cls: 'bg-grad-red' },
      { label: 'Missing in B', value: s.missing_in_b, icon: 'fa-person-circle-question', cls: 'bg-grad-red' },
      { label: 'Duplicates', value: s.duplicate_records, icon: 'fa-copy', cls: 'bg-grad-cyan' },
      { label: 'Invalid Records', value: s.invalid_records, icon: 'fa-triangle-exclamation', cls: 'bg-grad-yellow' },
      { label: 'Modified', value: s.modified_records, icon: 'fa-pen', cls: 'bg-grad-yellow' },
      { label: 'Matching %', value: s.matching_percentage + '%', icon: 'fa-percent', cls: 'bg-grad-purple' },
    ];
    const container = document.getElementById('statCards');
    container.innerHTML = cards.map((c) => `
      <div class="col-6 col-md-3 col-lg-2-4">
        <div class="card stat-card ${c.cls} h-100">
          <div class="card-body">
            <i class="fa-solid ${c.icon} stat-icon"></i>
            <div class="small">${c.label}</div>
            <h2 class="mb-0">${c.value}</h2>
          </div>
        </div>
      </div>`).join('');
  }

  let pieChartInstance = null;
  let barChartInstance = null;
  function renderCharts(s) {
    const pieCtx = document.getElementById('pieChart').getContext('2d');
    const barCtx = document.getElementById('barChart').getContext('2d');
    if (pieChartInstance) pieChartInstance.destroy();
    if (barChartInstance) barChartInstance.destroy();

    pieChartInstance = new Chart(pieCtx, {
      type: 'pie',
      data: {
        labels: ['Matched', 'Modified', 'Missing in A', 'Missing in B'],
        datasets: [{
          data: [s.matched, s.modified_records, s.missing_in_a, s.missing_in_b],
          backgroundColor: ['#1cc88a', '#f6c23e', '#e74a3b', '#c0392b'],
        }],
      },
      options: { plugins: { title: { display: true, text: 'Comparison Breakdown' } } },
    });

    barChartInstance = new Chart(barCtx, {
      type: 'bar',
      data: {
        labels: ['Total A', 'Total B', 'Matched', 'Duplicates', 'Invalid'],
        datasets: [{
          label: 'Count',
          data: [s.total_a, s.total_b, s.matched, s.duplicate_records, s.invalid_records],
          backgroundColor: '#4472C4',
        }],
      },
      options: { plugins: { title: { display: true, text: 'Statistics Overview' } }, scales: { y: { beginAtZero: true } } },
    });
  }

  function renderTable(results) {
    if (state.dataTable) {
      state.dataTable.destroy();
      document.querySelector('#resultsTable tbody').innerHTML = '';
    }
    const tbody = document.querySelector('#resultsTable tbody');
    results.forEach((r) => {
      const tr = document.createElement('tr');
      tr.dataset.status = r.status;
      tr.innerHTML = `
        <td>${r.no}</td><td>${escapeHtml(r.name_a)}</td><td>${escapeHtml(r.name_b)}</td>
        <td>${escapeHtml(r.ic_a)}</td><td>${escapeHtml(r.ic_b)}</td>
        <td>${escapeHtml(r.student_id_a)}</td><td>${escapeHtml(r.student_id_b)}</td>
        <td><span class="badge status-badge-${r.status.includes('missing') ? 'missing' : r.status}">${r.status.replace(/_/g, ' ').toUpperCase()}</span></td>
        <td>${escapeHtml(r.difference)}</td><td>${escapeHtml(r.remarks)}</td>`;
      tbody.appendChild(tr);
    });
    state.dataTable = $('#resultsTable').DataTable({ pageLength: 25, order: [[0, 'asc']] });

    document.getElementById('statusFilter').onchange = function () {
      const val = this.value;
      state.dataTable.column(7).search(val ? val.replace(/_/g, ' ').toUpperCase() : '').draw();
    };
  }

  // ---------------------------------------------------------------
  // Export & print
  // ---------------------------------------------------------------
  document.querySelectorAll('[data-export]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const format = btn.dataset.export;
      showSpinner('Preparing export...');
      try {
        const res = await fetch(`ajax/export.php?format=${format}`);
        const data = await res.json();
        hideSpinner();
        if (data.success) {
          window.location.href = data.download_url;
        } else {
          Swal.fire('Export Failed', data.message, 'error');
        }
      } catch (e) {
        hideSpinner();
        Swal.fire('Error', 'Export request failed.', 'error');
      }
    });
  });

  document.getElementById('btnPrint').addEventListener('click', () => window.print());

  document.getElementById('btnNewComparison').addEventListener('click', () => window.location.reload());
})();
