/**
 * report.js
 * Renders pie/bar charts on report.php using the summary data embedded
 * server-side as `reportSummary`.
 */
(function () {
  if (typeof reportSummary === 'undefined') return;
  const s = reportSummary;

  const pieCtx = document.getElementById('reportPie');
  const barCtx = document.getElementById('reportBar');
  if (pieCtx) {
    new Chart(pieCtx.getContext('2d'), {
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
  }
  if (barCtx) {
    new Chart(barCtx.getContext('2d'), {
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
})();
