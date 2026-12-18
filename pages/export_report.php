<?php
// ============================================================
// IMS — Export Reports to Excel-readable CSV
// Place: C:/xampp/htdocs/ims/pages/export_report.php
// ============================================================
define('IMS_ROOT', dirname(__DIR__));
require_once IMS_ROOT . '/includes/security.php';
secureSessionStart();
$pageTitle = 'Export Report';
require_once IMS_ROOT . '/includes/auth.php';
requireAdmin();
require_once IMS_ROOT . '/includes/report_data.php';

$year = $_GET['year'] ?? 'all';
if ($year !== 'all' && !preg_match('/^\d{4}$/', $year)) {
    $year = 'all';
}

$district = $_GET['district'] ?? 'all';
if ($district !== 'all' && !preg_match('/^[A-Za-z0-9 _-]{1,100}$/', $district)) {
    $district = 'all';
}

$report = getReportData($year, $district);

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="IMS_Report_' . ($year === 'all' ? 'ALL' : $year) . ($district === 'all' ? '' : '_' . str_replace(' ', '_', $district)) . '_' . date('Y-m-d') . '.csv"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel renders unicode correctly
buildReportCsv($out, $report);
fclose($out);

logActivity('export_report', 'reports', 0, "Exported report CSV (period: $year, district: $district)");
exit;
