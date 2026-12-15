<?php
declare(strict_types=1);

// CSV download of the applications matching the list filters (same query string as applications.php).
const PANEL = 'admin';
require __DIR__ . '/../app/bootstrap.php';
require_once APP_PATH . '/models/application.php';

require_admin('applications.export');
$filters = application_filters($_GET);
$rows    = application_export($filters);

// The file holds personal data, so record who took it.
$used = http_build_query(array_filter($filters, static fn(string $v): bool => $v !== ''));
log_activity('application.export', 'applications', null, count($rows) . ' rows' . ($used !== '' ? ", filters: $used" : ''));

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="applications-' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");   // BOM: Excel then reads the Bangla text correctly
if ($rows) {
    fputcsv($out, array_keys($rows[0]), ',', '"', '');
    foreach ($rows as $row) {
        fputcsv($out, array_map('csv_cell', array_values($row)), ',', '"', '');
    }
}
fclose($out);
