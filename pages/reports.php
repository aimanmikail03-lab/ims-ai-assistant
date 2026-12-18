<?php
// ============================================================
// IMS — Reports & Analytics
// Place: C:/xampp/htdocs/ims/pages/reports.php
// ============================================================
define('IMS_ROOT', dirname(__DIR__));
require_once IMS_ROOT . '/includes/security.php';
secureSessionStart();
$pageTitle = 'Reports';
require_once IMS_ROOT . '/includes/auth.php';
requireAdmin();
require_once IMS_ROOT . '/includes/db.php';

require_once IMS_ROOT . '/includes/report_data.php';

$report = getReportData($_GET['year'] ?? 'all', $_GET['district'] ?? 'all');
$yearFilter = $report['yearFilter'];
$years = $report['years'];
$districtFilter = $report['districtFilter'];
$districts = $report['districts'];
$kpi = $report['kpi'];
$passKpi = $report['passKpi'];
$passRate = $report['passRate'];
$byCourse = $report['byCourse'];
$bySector = $report['bySector'];
$byDistrict = $report['byDistrict'];
$adgeaByYear = $report['adgeaByYear'];
$moLabels = $report['moLabels'];
$moRegs = $report['moRegs'];
$moRev = $report['moRev'];

// JS arrays

$jsAdgeaYear = json_encode(array_column($adgeaByYear,'year'));
$jsAdgeaTotal = json_encode(array_column($adgeaByYear,'grand_total'));

$jsMonths   = json_encode($moLabels);
$jsMonthReg = json_encode($moRegs);
$jsMonthRev = json_encode($moRev);
$jsCourse   = json_encode(array_column($byCourse,'code'));
$jsCourseReg= json_encode(array_column($byCourse,'regs'));
$jsSec      = json_encode(array_column($bySector,'sector'));
$jsSecV     = json_encode(array_column($bySector,'cnt'));
$jsDist     = json_encode(array_column($byDistrict,'district'));
$jsDistV    = json_encode(array_column($byDistrict,'cnt'));

require_once IMS_ROOT . '/includes/header.php';
?>

<div class="admin-section-shell"><div class="admin-section-panel">

<style>
@keyframes rptFloat { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-12px)} }
@keyframes rptPulse { 0%,100%{opacity:.4} 50%{opacity:.8} }
@keyframes rptShimmer { 0%{transform:translateX(-100%)} 100%{transform:translateX(100%)} }
@keyframes rptCountUp { from{opacity:0;transform:translateY(10px)} to{opacity:1;transform:translateY(0)} }

.rpt-hero {
    background: linear-gradient(135deg,#1A1F3C 0%,#2D2A6E 40%,#1A1F3C 100%);
    border-radius:20px; padding:36px 40px;
    margin-bottom:28px; position:relative; overflow:hidden;
    display:flex; align-items:center; justify-content:space-between; gap:20px;
    border:1px solid rgba(232,93,4,.2);
}
.rpt-hero::before {
    content:''; position:absolute; inset:0;
    background: radial-gradient(ellipse 60% 80% at 20% 50%, rgba(232,93,4,.12) 0%, transparent 70%),
                radial-gradient(ellipse 40% 60% at 80% 20%, rgba(59,130,246,.08) 0%, transparent 60%);
    pointer-events:none;
}
.rpt-hero::after {
    content:''; position:absolute; top:-50%; right:-5%;
    width:30%; height:200%;
    background: repeating-linear-gradient(90deg,transparent,transparent 40px,rgba(255,255,255,.02) 40px,rgba(255,255,255,.02) 41px);
    pointer-events:none; transform:rotate(-20deg);
}
.rpt-hero .orb {
    position:absolute; border-radius:50%; pointer-events:none;
}
.rpt-hero .orb-1 { width:120px;height:120px; top:-30px;left:15%; background:radial-gradient(circle,rgba(232,93,4,.15),transparent 70%); animation:rptFloat 6s ease-in-out infinite; }
.rpt-hero .orb-2 { width:80px;height:80px; bottom:-20px;right:25%; background:radial-gradient(circle,rgba(59,130,246,.12),transparent 70%); animation:rptFloat 8s ease-in-out infinite reverse; }
.rpt-hero h1 { font-size:24px; font-weight:800; color:#fff; margin:0; position:relative;z-index:1; }
.rpt-hero h1 i { color:var(--orange); margin-right:10px; }
.rpt-hero p { font-size:13px; color:rgba(255,255,255,.55); margin:4px 0 0; position:relative;z-index:1; }
.rpt-export-btn {
    background:linear-gradient(135deg,#15803D,#22C55E);
    border:1px solid rgba(255,255,255,.25);
    color:#fff;
    box-shadow:0 4px 12px rgba(34,197,94,.25);
    flex-shrink:0;
    transition:transform .2s ease, box-shadow .2s ease;
}
.rpt-export-btn:hover { color:#fff; transform:translateY(-2px); box-shadow:0 8px 20px rgba(34,197,94,.35); }

/* Stats */
.rpt-stat-bar { display:grid; grid-template-columns:repeat(4,1fr); gap:16px; margin-bottom:28px; }
.rpt-stat-card {
    background:var(--surface); border-radius:16px; padding:22px 24px;
    display:flex; align-items:flex-start; gap:16px;
    transition:all .35s cubic-bezier(.4,0,.2,1);
    position:relative; overflow:hidden;
    box-shadow:0 1px 3px rgba(0,0,0,.06);
}
.rpt-stat-card::before {
    content:''; position:absolute; top:0; left:0; width:100%; height:3px;
}
.rpt-stat-card.reg::before { background:linear-gradient(90deg,#E85D04,#FF7A20); }
.rpt-stat-card.pax::before { background:linear-gradient(90deg,#3B82F6,#60A5FA); }
.rpt-stat-card.pass::before { background:linear-gradient(90deg,#10B981,#34D399); }
.rpt-stat-card.rev::before { background:linear-gradient(90deg,#F59E0B,#FBBF24); }
.rpt-stat-card:hover { transform:translateY(-4px); box-shadow:0 12px 35px rgba(0,0,0,.1); }

.rpt-stat-card .icon-wrap {
    width:48px; height:48px; border-radius:14px; flex-shrink:0;
    display:flex; align-items:center; justify-content:center; font-size:20px;
    transition:transform .3s ease;
}
.rpt-stat-card:hover .icon-wrap { transform:scale(1.08) rotate(-4deg); }
.rpt-stat-card.reg .icon-wrap { background:rgba(232,93,4,.1); color:#E85D04; }
.rpt-stat-card.pax .icon-wrap { background:rgba(59,130,246,.1); color:#3B82F6; }
.rpt-stat-card.pass .icon-wrap { background:rgba(16,185,129,.1); color:#10B981; }
.rpt-stat-card.rev .icon-wrap { background:rgba(245,158,11,.1); color:#F59E0B; }

.rpt-stat-card .info { flex:1; }
.rpt-stat-card .val { font-size:28px; font-weight:800; color:var(--navy); line-height:1.1; }
.rpt-stat-card .lbl { font-size:12px; color:var(--text-muted); margin-top:4px; font-weight:500; }
.rpt-stat-card .sub { font-size:11px; color:var(--text-light); margin-top:2px; }
.rpt-stat-card .trend {
    display:inline-flex; align-items:center; gap:3px;
    font-size:11px; font-weight:700; padding:2px 8px; border-radius:20px; margin-top:6px;
}
.rpt-stat-card .trend.up { background:rgba(16,185,129,.1); color:#059669; }
.rpt-stat-card .trend.down { background:rgba(239,68,68,.1); color:#DC2626; }

/* Progress ring for pass rate */
.rpt-ring { position:relative; width:52px; height:52px; flex-shrink:0; }
.rpt-ring svg { transform:rotate(-90deg); }
.rpt-ring .bg { fill:none; stroke:var(--border); stroke-width:5; }
.rpt-ring .fg { fill:none; stroke:var(--green); stroke-width:5; stroke-linecap:round; transition:stroke-dashoffset 1.5s cubic-bezier(.4,0,.2,1); }
.rpt-ring .center { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; font-size:14px; font-weight:800; color:var(--green); }

/* Chart cards */
.rpt-chart-card {
    background:var(--surface); border-radius:16px; overflow:hidden;
    box-shadow:0 1px 3px rgba(0,0,0,.06); border:1px solid var(--border);
    transition:box-shadow .3s;
}
.rpt-chart-card:hover { box-shadow:0 4px 16px rgba(0,0,0,.08); }
.rpt-chart-card .ch-head {
    display:flex; align-items:center; justify-content:space-between;
    padding:16px 20px 12px; border-bottom:1px solid var(--border);
}
.rpt-chart-card .ch-title { font-size:13px; font-weight:700; color:var(--navy); display:flex; align-items:center; gap:8px; }
.rpt-chart-card .ch-body { padding:16px 20px 20px; }
.rpt-chart-card .ch-bar { width:100%; height:4px; background:linear-gradient(90deg,var(--orange),rgba(232,93,4,.2)); }

/* Tables */
.rpt-tbl-card {
    border-radius:16px; overflow:hidden;
    border:1px solid var(--border); background:var(--surface);
    box-shadow:0 1px 3px rgba(0,0,0,.06); margin-bottom:24px;
}
.rpt-tbl-card .tbl-head {
    display:flex; align-items:center; justify-content:space-between;
    padding:16px 20px; border-bottom:1px solid var(--border);
    background:linear-gradient(135deg,var(--surface2),var(--surface));
}
.rpt-tbl-card .tbl-head .ttl { font-size:14px; font-weight:700; color:var(--navy); display:flex; align-items:center; gap:8px; }
.rpt-tbl-card .tbl-head .ttl i { color:var(--orange); }

.rpt-tbl { width:100%; border-collapse:separate; border-spacing:0; font-size:13px; }
.rpt-tbl thead th {
    background:linear-gradient(135deg,var(--surface2),var(--bg)); color:var(--text-muted);
    font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:.06em;
    padding:12px 14px; text-align:left; border-bottom:1px solid var(--border);
    position:sticky; top:0; z-index:1;
}
.rpt-tbl tbody tr { transition:all .2s; }
.rpt-tbl tbody tr:not(.total-row):hover { background:rgba(232,93,4,.04); }
.rpt-tbl tbody tr:not(.total-row):nth-child(even) { background:var(--surface2); }
.rpt-tbl tbody tr:not(.total-row):nth-child(even):hover { background:rgba(232,93,4,.08); }
.rpt-tbl td { padding:12px 14px; border-bottom:1px solid var(--border); vertical-align:middle; }
.rpt-tbl .total-row { background:linear-gradient(135deg,#1A1F3C,#141830); color:#fff; }
.rpt-tbl .total-row td { border-bottom:0; padding:14px; }

/* Section badge */
.rpt-sec-badge { display:inline-flex; align-items:center; gap:6px; font-size:11px; font-weight:600; padding:4px 12px; border-radius:20px; background:rgba(232,93,4,.08); color:var(--orange); }

@media (max-width:768px) {
    .rpt-stat-bar { grid-template-columns:repeat(2,1fr); }
}
</style>

<!-- Hero -->
<div class="rpt-hero reveal-y">
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div>
        <h1><i class="fa fa-chart-simple"></i>Reports & Analytics</h1>
        <p>ITOP performance overview — <?= $yearFilter === 'all' ? 'All Years Combined' : htmlspecialchars($yearFilter) ?></p>
    </div>
    <div style="display:flex;align-items:center;gap:10px;flex-shrink:0;position:relative;z-index:1">
        <form method="GET" class="d-flex align-center gap-8">
            <select name="district" class="form-control" style="width:170px;background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.15);color:#fff" onchange="this.form.submit()" title="Filter by district">
                <option value="all" <?= $districtFilter==='all'?'selected':'' ?> style="color:#333">All Districts</option>
                <?php foreach ($districts as $dst): ?>
                <option value="<?= htmlspecialchars($dst) ?>" <?= $dst===$districtFilter?'selected':'' ?> style="color:#333"><?= htmlspecialchars($dst) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="year" class="form-control" style="width:130px;background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.15);color:#fff" onchange="this.form.submit()">
                <option value="all" <?= $yearFilter==='all'?'selected':'' ?> style="color:#333">All Years</option>
                <?php foreach ($years as $y): ?>
                <option value="<?= $y ?>" <?= $y==$yearFilter?'selected':'' ?> style="color:#333"><?= $y ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn" style="background:rgba(232,93,4,.25);border:1px solid rgba(232,93,4,.3);color:#fff"><i class="fa fa-filter"></i></button>
        </form>
        <a class="btn rpt-export-btn" href="/ims/pages/export_report.php?year=<?= urlencode($yearFilter) ?>&district=<?= urlencode($districtFilter) ?>" title="Download report as Excel-readable CSV"><i class="fa fa-file-excel"></i> Export</a>
    </div>
</div>

<!-- Stats -->
<div class="rpt-stat-bar reveal-y delay-1">
    <div class="rpt-stat-card reg">
        <div class="icon-wrap"><i class="fa fa-file-signature"></i></div>
        <div class="info">
            <div class="val"><?= $kpi['total_reg'] ?></div>
            <div class="lbl">Total Registrations</div>
            <div class="sub"><?= $yearFilter === 'all' ? 'All Years' : $yearFilter ?></div>
        </div>
    </div>
    <div class="rpt-stat-card pax">
        <div class="icon-wrap"><i class="fa fa-users"></i></div>
        <div class="info">
            <div class="val"><?= $kpi['unique_pax'] ?></div>
            <div class="lbl">Unique Participants</div>
            <div class="trend up"><i class="fa fa-arrow-up"></i> across all courses</div>
        </div>
    </div>
    <div class="rpt-stat-card pass">
        <div class="icon-wrap"><i class="fa fa-percent"></i></div>
        <div class="info">
            <div class="val"><?= $passRate ?>%</div>
            <div class="lbl">Pass Rate</div>
            <div class="sub"><?= $passKpi ?> / <?= $kpi['enrolments'] ?> passed</div>
        </div>
        <div class="rpt-ring">
            <svg width="52" height="52" viewBox="0 0 52 52">
                <circle class="bg" cx="26" cy="26" r="20"/>
                <circle class="fg" cx="26" cy="26" r="20" stroke-dasharray="125.6" stroke-dashoffset="<?= 125.6 - (125.6 * $passRate / 100) ?>"/>
            </svg>
            <div class="center"><i class="fa fa-check" style="font-size:12px"></i></div>
        </div>
    </div>
    <div class="rpt-stat-card rev">
        <div class="icon-wrap"><i class="fa fa-money-bill-wave"></i></div>
        <div class="info">
            <div class="val">RM <?= number_format($kpi['revenue']??0,0) ?></div>
            <div class="lbl">Revenue Collected</div>
        </div>
    </div>
</div>

<!-- Charts -->
<div class="grid-2 mb-24 reveal-y delay-2">
    <div class="rpt-chart-card">
        <div class="ch-head">
            <div class="ch-title"><i class="fa fa-chart-line" style="color:#E85D04"></i> Monthly Registrations</div>
            <span class="rpt-sec-badge"><i class="fa fa-calendar"></i> <?= $yearFilter === 'all' ? 'All' : $yearFilter ?></span>
        </div>
        <div class="ch-bar"></div>
        <div class="ch-body"><div class="chart-wrap" style="height:220px"><canvas id="moRegChart"></canvas></div></div>
    </div>
    <div class="rpt-chart-card">
        <div class="ch-head">
            <div class="ch-title"><i class="fa fa-chart-bar" style="color:#10B981"></i> Monthly Revenue (RM)</div>
            <span class="rpt-sec-badge" style="background:rgba(16,185,129,.08);color:#059669"><i class="fa fa-circle-dollar"></i> Total</span>
        </div>
        <div class="ch-bar" style="background:linear-gradient(90deg,#10B981,rgba(16,185,129,.2))"></div>
        <div class="ch-body"><div class="chart-wrap" style="height:220px"><canvas id="moRevChart"></canvas></div></div>
    </div>
</div>

<div class="grid-2 mb-24 reveal-y delay-2">
    <div class="rpt-chart-card">
        <div class="ch-head">
            <div class="ch-title"><i class="fa fa-chart-pie" style="color:#3B82F6"></i> By Sector</div>
            <span class="rpt-sec-badge" style="background:rgba(59,130,246,.08);color:#2563EB"><?= count($bySector) ?> sectors</span>
        </div>
        <div class="ch-bar" style="background:linear-gradient(90deg,#3B82F6,rgba(59,130,246,.2))"></div>
        <div class="ch-body"><div class="chart-wrap" style="height:220px"><canvas id="secChart"></canvas></div></div>
    </div>
    <div class="rpt-chart-card">
        <div class="ch-head">
            <div class="ch-title"><i class="fa fa-map-location-dot" style="color:#1A1F3C"></i> By District (Top 8)</div>
            <span class="rpt-sec-badge" style="background:rgba(26,31,60,.06);color:var(--navy)">District</span>
        </div>
        <div class="ch-bar" style="background:linear-gradient(90deg,#1A1F3C,rgba(26,31,60,.2))"></div>
        <div class="ch-body"><div class="chart-wrap" style="height:220px"><canvas id="distChart"></canvas></div></div>
    </div>
</div>

<!-- Course Breakdown -->
<div class="rpt-tbl-card reveal-y delay-3">
    <div class="tbl-head">
        <div class="ttl"><i class="fa fa-table"></i> Course Breakdown</div>
        <?php if (!empty($byCourse)): ?>
        <span class="rpt-sec-badge"><?= count($byCourse) ?> courses</span>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="rpt-tbl">
            <thead><tr>
                <th style="width:36px">#</th>
                <th>Course</th>
                <th style="text-align:center">Reg</th>
                <th style="text-align:right">Revenue (RM)</th>
                <th style="text-align:center">Score</th>
                <th style="text-align:center">Passed</th>
                <th>Pass Rate</th>
            </tr></thead>
            <tbody>
            <?php if (empty($byCourse)): ?>
            <tr><td colspan="7" style="text-align:center;padding:30px;color:var(--text-muted)">No data for <?= $yearFilter ?></td></tr>
            <?php else: ?>
            <?php foreach ($byCourse as $i => $c): ?>
            <?php $pr = ($c['regs'] > 0) ? round(($c['passed']/$c['regs'])*100,0) : 0; ?>
            <tr>
                <td style="color:var(--text-light);font-size:12px;font-weight:500"><?= $i+1 ?></td>
                <td>
                    <span class="fw-600" style="color:var(--orange);font-size:13px"><?= htmlspecialchars($c['code']) ?></span>
                    <div class="fs-12 text-muted truncate" style="max-width:240px"><?= htmlspecialchars($c['title']) ?></div>
                </td>
                <td style="text-align:center"><span class="badge badge-blue"><?= $c['regs'] ?></span></td>
                <td style="text-align:right;font-weight:600;font-size:13px"><?= number_format($c['revenue']??0,2) ?></td>
                <td style="text-align:center;font-weight:600"><?= $c['avg_score'] ?? '—' ?></td>
                <td style="text-align:center"><span class="badge <?= $c['passed']>0?'badge-green':'badge-gray' ?>"><?= $c['passed'] ?></span></td>
                <td>
                    <div class="d-flex align-center gap-8" style="min-width:100px">
                        <div style="flex:1;height:6px;background:var(--border);border-radius:4px;overflow:hidden">
                            <div style="height:100%;width:<?= $pr ?>%;background:<?= $pr>=70?'#10B981':($pr>=40?'#F59E0B':'#EF4444') ?>;border-radius:4px;transition:width 1s ease"></div>
                        </div>
                        <span class="fs-12 fw-700" style="width:36px;text-align:right;color:<?= $pr>=70?'#10B981':($pr>=40?'#F59E0B':'#EF4444') ?>"><?= $pr ?>%</span>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ADGEA Yearly Totals -->
<div class="rpt-tbl-card reveal-y delay-4">
    <div class="tbl-head">
        <div class="ttl"><i class="fa fa-calendar-year"></i> ADGEA Programme Totals by Year</div>
        <?php if (!empty($adgeaByYear)): ?>
        <span class="rpt-sec-badge" style="background:rgba(232,93,4,.08);color:var(--orange)"><i class="fa fa-layer-group"></i> <?= array_sum(array_column($adgeaByYear,'programmes')) ?> programmes</span>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="rpt-tbl">
            <thead><tr>
                <th>Year</th>
                <th style="text-align:center">Programmes</th>
                <th style="text-align:center">Total Pax</th>
                <th style="text-align:right">Total Value (RM)</th>
                <th style="text-align:right">Grand Total (RM)</th>
            </tr></thead>
            <tbody>
            <?php if (empty($adgeaByYear)): ?>
            <tr><td colspan="5" style="text-align:center;padding:30px;color:var(--text-muted)">No ADGEA data</td></tr>
            <?php else: ?>
            <?php foreach ($adgeaByYear as $y): ?>
            <tr>
                <td class="fw-700" style="font-size:14px"><?= $y['year'] ?></td>
                <td style="text-align:center"><span class="badge badge-blue"><?= $y['programmes'] ?></span></td>
                <td style="text-align:center;font-weight:600"><?= $y['total_pax'] ?></td>
                <td style="text-align:right;font-weight:500"><?= number_format($y['total_value'], 2) ?></td>
                <td style="text-align:right;font-weight:700;font-size:14px;color:var(--orange)"><?= number_format($y['grand_total'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
            <tr class="total-row">
                <td style="font-weight:700;font-size:14px">Total</td>
                <td style="text-align:center"><span class="badge" style="background:rgba(255,255,255,.15);color:#fff"><?= array_sum(array_column($adgeaByYear,'programmes')) ?></span></td>
                <td style="text-align:center"><?= array_sum(array_column($adgeaByYear,'total_pax')) ?></td>
                <td style="text-align:right"><?= number_format(array_sum(array_column($adgeaByYear,'total_value')), 2) ?></td>
                <td style="text-align:right;font-weight:700;font-size:14px"><?= number_format(array_sum(array_column($adgeaByYear,'grand_total')), 2) ?></td>
            </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
const orange='#E85D04',navy=isDark?'#e8edf5':'#1A1F3C',green='#10B981',blue='#3B82F6',yellow='#F59E0B',red='#EF4444',muted=isDark?'#9ca3b8':'#9CA3AF',gridCol=isDark?'#2d3248':'#F0F2F8';
const base = {
    responsive:true,maintainAspectRatio:false,
    plugins:{legend:{display:false}},
    scales:{x:{grid:{display:false},ticks:{color:muted,font:{size:11}}},y:{grid:{color:gridCol},ticks:{color:muted,font:{size:11}}}}
};

new Chart(document.getElementById('moRegChart'),{
    type:'bar',
    data:{labels:<?= $jsMonths ?>,datasets:[{data:<?= $jsMonthReg ?>,backgroundColor:orange,borderRadius:6,barPercentage:0.6}]},
    options:{...base}
});
new Chart(document.getElementById('moRevChart'),{
    type:'line',
    data:{labels:<?= $jsMonths ?>,datasets:[{data:<?= $jsMonthRev ?>,borderColor:green,backgroundColor:'rgba(16,185,129,0.08)',fill:true,tension:0.4,pointBackgroundColor:green,pointRadius:4,pointHoverRadius:6}]},
    options:{...base}
});
new Chart(document.getElementById('secChart'),{
    type:'doughnut',
    data:{labels:<?= $jsSec ?>,datasets:[{data:<?= $jsSecV ?>,backgroundColor:[orange,navy,blue,green,yellow],borderWidth:0}]},
    options:{responsive:true,maintainAspectRatio:false,cutout:'62%',plugins:{legend:{position:'right',labels:{color:navy,font:{size:12},boxWidth:12,padding:12}}}}
});
new Chart(document.getElementById('distChart'),{
    type:'bar',
    data:{labels:<?= $jsDist ?>,datasets:[{data:<?= $jsDistV ?>,backgroundColor:navy,borderRadius:6,barPercentage:0.6}]},
    options:{...base,indexAxis:'y',scales:{x:{...base.scales.x,beginAtZero:true,grid:{color:gridCol},ticks:{color:muted,font:{size:11}}},y:{grid:{display:false},ticks:{color:muted,font:{size:11}}}}}
});
</script>
</div></div>
<?php require_once IMS_ROOT.'/includes/footer.php'; ?>
