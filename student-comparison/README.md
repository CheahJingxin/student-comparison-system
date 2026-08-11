# Student Data Comparison System

A framework-free PHP 8.2+ application that lets you upload two Excel/CSV
files of student records and compare them for matches, mismatches,
duplicates, invalid IC numbers, and modified records — with a full
Bootstrap 5 admin dashboard, DataTables results grid, Chart.js reporting,
and Excel/CSV/PDF export.

## 1. Requirements

- PHP 8.2 or later, with extensions: `pdo_mysql`, `mbstring`, `fileinfo`, `zip`, `gd`
- MySQL 5.7+/MariaDB 10.3+ (used for settings, history, and results storage)
- Composer
- A web server (Apache with `mod_rewrite`/`mod_headers`, or Nginx + PHP-FPM)

## 2. Installation

```bash
# 1. Install PHP dependencies (PhpSpreadsheet + optional dompdf for true PDF export)
composer install

# 2. Create the database and tables
mysql -u root -p < sql/schema.sql

# 3. Configure the database connection.
#    Either edit includes/config.php directly, or set environment variables:
export SDCS_DB_HOST=127.0.0.1
export SDCS_DB_NAME=student_comparison
export SDCS_DB_USER=root
export SDCS_DB_PASS=yourpassword

# 4. Make sure these folders are writable by the web server user:
chmod -R 750 uploads exports logs

# 5. Point your web server's document root at this folder, or run PHP's
#    built-in server for local testing:
php -S localhost:8000
```

Then open `http://localhost:8000/index.php`.

> **Note:** The application works even without a configured database — you
> can still upload, compare, view results, and export. Only the
> **History** feature (saved comparison sessions) requires the database.

## 3. Folder Structure

```
/assets           CSS, JS, images
/classes          Core PHP classes (Comparator, ExcelReader, Normalizer, ...)
/includes         Bootstrap, config, header/sidebar/footer templates, helpers
/ajax             AJAX endpoints (upload, compare, export, preferences)
/uploads          Uploaded files (never web-executable, see .htaccess)
/exports          Generated Excel/CSV/PDF exports
/logs             Application error/activity logs
/languages         Translation files (en, zh, ms)
/templates        Shared print/report HTML template
/sql              Database schema
index.php         Import wizard + live results dashboard
settings.php      Admin configuration page
history.php       Comparison history (requires DB)
report.php        Standalone report/chart view
download.php      Secure export download handler
```

## 4. How It Works

1. **Upload** File A and File B (.xlsx, .xls, .csv, up to 100MB, 100,000+ rows).
2. **Preview** the first 20 rows of each file; headers are auto-detected.
3. **Map columns** from each file to standard fields (Name, IC, Student ID, Email, Phone).
4. **Choose comparison rules**: which fields to compare by (Name, IC, Student ID,
   Email, Phone, or a preset combination), and the matching engine:
   - **Exact Match** — strict, case-sensitive.
   - **Smart Match** — ignores case, extra/leading/trailing spaces, dashes,
     slashes, dots, and other punctuation; also normalizes IC numbers
     (e.g. `010101-01-5555`, `010101 01 5555`, and `010101015555` are treated
     as identical).
5. **Results dashboard**: colorful summary cards, pie/bar charts, and a
   searchable/filterable DataTables grid highlighting Matched (green),
   Modified (yellow), Missing (red) records.
6. **Export** to Excel, CSV, or PDF (PDF uses dompdf if installed, otherwise
   falls back to a print-friendly HTML page), or print directly.
7. Comparisons are saved to **History** (if the database is configured) so
   you can reopen or re-export them later.

## 5. Performance & Large Files

- CSV files are streamed row-by-row with `fgetcsv()` (constant memory).
- XLSX/XLS files are read in chunks via a custom PhpSpreadsheet
  `IReadFilter`, so only a few thousand rows are held in memory at once —
  the workbook is never fully loaded, supporting 100,000+ row files.
- The comparison engine builds normalized lookup indexes (O(n)) rather
  than doing row-by-row nested scans.

## 6. Security

- Upload validation checks real file MIME type (via `finfo`), extension
  whitelist, and file size, and rejects disguised script uploads.
- Uploaded/exported files are stored with randomized names outside of any
  publicly-guessable path, and `/uploads`, `/exports`, `/logs` all deny
  script execution via `.htaccess`.
- All state-changing AJAX requests require a CSRF token
  (`includes/csrf.php`).
- All database access uses PDO prepared statements.
- User-supplied output is escaped with `htmlspecialchars()` throughout.

## 7. Multi-language

English, Chinese (Simplified), and Bahasa Malaysia are included under
`/languages`. Add a new language by copying `languages/en.php` and
translating the values; then add it to the `<select>` in
`includes/header.php` and the validation list in `settings.php`.

## 8. Customization

- Default settings (upload size, allowed extensions, match mode, language,
  theme, timezone) are editable from **Settings** and persisted to the
  `settings` table.
- Add more standard comparison fields by extending `STANDARD_FIELDS` in
  `assets/js/wizard.js` and the canonical field handling in
  `classes/Comparator.php`, `classes/Normalizer.php`, and
  `ajax/compare.php`.
