<?php
// ============================================================
// IMS — Shared report data + CSV builder  |  includes/report_data.php
// Single source of truth for Reports & Analytics queries,
// reused by pages/reports.php (dashboard) and the Excel export.
// ============================================================
require_once __DIR__ . '/db.php';

function getReportData(?string $year = 'all', ?string $district = 'all'): array {
    $db = getDB();
    $yearFilter     = ($year ?? 'all') === '' ? 'all' : $year;
    $districtFilter = ($district ?? 'all') === '' ? 'all' : $district;

    $years = $db->query("
        SELECT DISTINCT y FROM (
            SELECT CAST(strftime('%Y', intake_date) AS INTEGER) AS y
            FROM registrations WHERE intake_date IS NOT NULL
            UNION
            SELECT year AS y FROM courses WHERE year > 0
        ) WHERE y IS NOT NULL ORDER BY y DESC
    ")->fetchAll(PDO::FETCH_COLUMN);

    $districts = $db->query("SELECT DISTINCT district FROM participants WHERE district IS NOT NULL AND district != '' ORDER BY district")->fetchAll(PDO::FETCH_COLUMN);

    $whereParts = [];
    if ($yearFilter !== 'all')     $whereParts[] = "strftime('%Y',r.intake_date)=" . $db->quote($yearFilter);
    if ($districtFilter !== 'all') $whereParts[] = "p.district=" . $db->quote($districtFilter);
    $whereSql        = empty($whereParts) ? '' : 'WHERE ' . implode(' AND ', $whereParts);
    $joinParticipant = $districtFilter !== 'all' ? 'JOIN participants p ON p.id=r.participant_id' : '';

    // ── KPIs ───────────────────────────────────
    $kpi = $db->query("
        SELECT
            COUNT(DISTINCT r.id) AS total_reg,
            COUNT(DISTINCT r.participant_id) AS unique_pax,
            SUM(r.amount_paid) AS revenue,
            COUNT(DISTINCT e.id) AS enrolments
        FROM registrations r
        LEFT JOIN enrolments e ON e.registration_id=r.id
        $joinParticipant
        $whereSql
    ")->fetch();

    $passKpi = $db->query("SELECT COUNT(*) FROM enrolments e JOIN registrations r ON r.id=e.registration_id $joinParticipant WHERE e.result='Pass'" . (empty($whereParts) ? '' : ' AND ' . implode(' AND ', $whereParts)))->fetchColumn();
    $passRate = $kpi['enrolments'] > 0 ? round(($passKpi/$kpi['enrolments'])*100,1) : 0;

    // ── Monthly trend ───────────────────────────
    $monthly = $db->query("
        SELECT strftime('%m',r.intake_date) AS mo, COUNT(*) AS cnt, SUM(r.amount_paid) AS rev
        FROM registrations r
        $joinParticipant
        $whereSql
        GROUP BY mo ORDER BY mo
    ")->fetchAll();
    $moLabels=['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    $moRegs = array_fill(0,12,0); $moRev = array_fill(0,12,0);
    foreach ($monthly as $m) { $moRegs[(int)$m['mo']-1]=$m['cnt']; $moRev[(int)$m['mo']-1]=round($m['rev'],2); }

    // ── By course ─────────────────────────────
    $byCourse = $db->query("
        SELECT c.code, c.title, COUNT(r.id) AS regs,
               SUM(r.amount_paid) AS revenue,
               ROUND(AVG(e.score),1) AS avg_score,
               SUM(CASE WHEN e.result='Pass' THEN 1 ELSE 0 END) AS passed
        FROM registrations r
        JOIN courses c ON c.id=r.course_id
        LEFT JOIN enrolments e ON e.registration_id=r.id
        $joinParticipant
        $whereSql
        GROUP BY c.id ORDER BY regs DESC
    ")->fetchAll();

    // ── By sector ─────────────────────────────
    $bySector = $db->query("
        SELECT p.sector, COUNT(DISTINCT r.participant_id) AS cnt
        FROM registrations r JOIN participants p ON p.id=r.participant_id
        $whereSql
        GROUP BY p.sector ORDER BY cnt DESC
    ")->fetchAll();

    // ── By district ────────────────────────────
    $distWhere = $yearFilter !== 'all' ? "WHERE strftime('%Y',r.intake_date)=" . $db->quote($yearFilter) . " AND p.district!=''" : "WHERE p.district!=''";
    $byDistrict = $db->query("
        SELECT p.district, COUNT(DISTINCT r.participant_id) AS cnt
        FROM registrations r JOIN participants p ON p.id=r.participant_id
        $distWhere
        GROUP BY p.district ORDER BY cnt DESC LIMIT 8
    ")->fetchAll();

    // ── ADGEA per-year totals ──────────────────────────────
    $adgeaByYear = $db->query("
        SELECT year,
               COUNT(*) AS programmes,
               SUM(capacity) AS total_pax,
               SUM(fee * capacity) AS total_value,
               SUM(total) AS grand_total
        FROM courses
        WHERE category='ADGEA'
        GROUP BY year
        ORDER BY year DESC
    ")->fetchAll();

    return [
        'yearFilter'     => $yearFilter,
        'years'          => $years,
        'districtFilter' => $districtFilter,
        'districts'      => $districts,
        'kpi'            => $kpi,
        'passKpi'      => (int)$passKpi,
        'passRate'     => $passRate,
        'monthly'      => $monthly,
        'moLabels'     => $moLabels,
        'moRegs'       => $moRegs,
        'moRev'        => $moRev,
        'byCourse'     => $byCourse,
        'bySector'     => $bySector,
        'byDistrict'   => $byDistrict,
        'adgeaByYear'  => $adgeaByYear,
    ];
}

/**
 * Stream an Excel-friendly CSV (sections + headers) to an open stream.
 * Assumes callers already emitted a UTF-8 BOM if desired.
 */
function buildReportCsv($out, array $d): void {
    $row = function (array $r) use ($out) { fputcsv($out, $r); };
    $empty = function () use ($out) { fputcsv($out, []); };

    $kpi = $d['kpi'];
    $row(['CENTEXS ITOP IMS — Reports & Analytics']);
    $row(['Period', $d['yearFilter'] === 'all' ? 'All Years Combined' : 'Year ' . $d['yearFilter']]);
    $row(['District', $d['districtFilter'] === 'all' ? 'All Districts' : $d['districtFilter']]);
    $row(['Generated', date('Y-m-d H:i:s')]);
    $empty();

    // KPI summary
    $row(['KPI SUMMARY']);
    $row(['Metric', 'Value']);
    $row(['Total Registrations', (int)$kpi['total_reg']]);
    $row(['Unique Participants', (int)$kpi['unique_pax']]);
    $row(['Enrolments', (int)$kpi['enrolments']]);
    $row(['Pass Rate', $d['passRate'] . '% (' . $d['passKpi'] . ' / ' . (int)$kpi['enrolments'] . ' passed)']);
    $row(['Revenue Collected (RM)', number_format($kpi['revenue'] ?? 0, 2)]);
    $empty();

    // Monthly trend
    $row(['MONTHLY TREND']);
    $row(['Month', 'Registrations', 'Revenue (RM)']);
    foreach ($d['moLabels'] as $i => $label) {
        $row([$label, $d['moRegs'][$i], number_format($d['moRev'][$i], 2)]);
    }
    $empty();

    // Course breakdown
    $row(['COURSE BREAKDOWN']);
    $row(['No', 'Course Code', 'Course Title', 'Registrations', 'Revenue (RM)', 'Avg Score', 'Passed', 'Pass Rate']);
    if (empty($d['byCourse'])) {
        $row(['No course data for this period']);
    }
    foreach ($d['byCourse'] as $i => $c) {
        $regs = (int)$c['regs'];
        $pr = $regs > 0 ? round(($c['passed'] / $regs) * 100, 1) : 0;
        $row([$i + 1, $c['code'], $c['title'], $regs, number_format($c['revenue'] ?? 0, 2), $c['avg_score'] ?? '', $c['passed'], $pr . '%']);
    }
    $empty();

    // By sector
    $row(['BY SECTOR']);
    $row(['Sector', 'Participants']);
    if (empty($d['bySector'])) {
        $row(['No sector data for this period']);
    }
    foreach ($d['bySector'] as $s) $row([$s['sector'], (int)$s['cnt']]);
    $empty();

    // By district
    $row(['BY DISTRICT (TOP 8)']);
    $row(['District', 'Participants']);
    if (empty($d['byDistrict'])) {
        $row(['No district data for this period']);
    }
    foreach ($d['byDistrict'] as $d_) $row([$d_['district'], (int)$d_['cnt']]);
    $empty();

    // ADGEA yearly totals
    $row(['ADGEA PROGRAMME TOTALS BY YEAR']);
    $row(['Year', 'Programmes', 'Total Pax', 'Total Value (RM)', 'Grand Total (RM)']);
    $tProg = $tPax = $tVal = $tTot = 0;
    if (empty($d['adgeaByYear'])) {
        $row(['No ADGEA data']);
    }
    foreach ($d['adgeaByYear'] as $y) {
        $tProg += (int)$y['programmes'];
        $tPax += (int)$y['total_pax'];
        $tVal += $y['total_value'];
        $tTot += $y['grand_total'];
        $row([$y['year'], (int)$y['programmes'], (int)$y['total_pax'], number_format($y['total_value'], 2), number_format($y['grand_total'], 2)]);
    }
    if (!empty($d['adgeaByYear'])) {
        $row(['TOTAL', $tProg, $tPax, number_format($tVal, 2), number_format($tTot, 2)]);
    }
}