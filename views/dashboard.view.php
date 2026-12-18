<?php
/**
 * @var int|string $totalCourses
 * @var int|string $totalParticipants
 * @var int|string $totalRegistrations
 * @var int|string $totalEnrolments
 * @var int|string $pendingReg
 * @var int|string $passCount
 * @var int|string $certIssued
 * @var float|string $totalRevenue
 * @var float|string $passRate
 * @var array $recentRegs
 * @var array $upcoming
 * @var array $topCourses
 * @var int|string $pendingConfirms
 * @var int|string $pendingEvals
 * @var int|string $todayIntakes
 * @var string $jsMonths
 * @var string $jsMonthV
 * @var string $jsCourse
 * @var string $jsCourseV
 * @var string $jsSector
 * @var string $jsSectorV
 * @var string $jsResult
 * @var string $jsResultV
 */
require_once IMS_ROOT . '/includes/header.php';
$greeting = (int)date('H') < 12 ? 'morning' : ((int)date('H') < 17 ? 'afternoon' : 'evening');
?>

<!-- HERO -->
<div class="admin-hero">
    <div class="admin-hero-top">
        <div>
            <h1>Good <?= $greeting ?>, Admin</h1>
            <p>ITOP Management System overview — <?= date('F Y') ?></p>
        </div>
        <a href="/ims/pages/reports.php" class="btn btn-primary" style="border-radius:10px;"><i class="fa fa-chart-bar"></i> View Reports</a>
    </div>
    <div class="admin-hero-stats">
        <div class="admin-stat-card">
            <div class="admin-stat-icon glass-orange"><i class="fa fa-book-open"></i></div>
            <div><div class="admin-stat-val count-up" data-target="<?= $totalCourses ?>">0</div><div class="admin-stat-lbl">Total Courses</div></div>
        </div>
        <div class="admin-stat-card">
            <div class="admin-stat-icon glass-blue"><i class="fa fa-users"></i></div>
            <div><div class="admin-stat-val count-up" data-target="<?= $totalParticipants ?>">0</div><div class="admin-stat-lbl">Participants</div></div>
        </div>
        <div class="admin-stat-card">
            <div class="admin-stat-icon glass-green"><i class="fa fa-file-signature"></i></div>
            <div><div class="admin-stat-val count-up" data-target="<?= $totalRegistrations ?>">0</div><div class="admin-stat-lbl">Registrations</div></div>
        </div>
        <div class="admin-stat-card">
            <div class="admin-stat-icon glass-purple"><i class="fa fa-graduation-cap"></i></div>
            <div><div class="admin-stat-val count-up" data-target="<?= $totalEnrolments ?>">0</div><div class="admin-stat-lbl">Enrolments</div></div>
        </div>
        <div class="admin-stat-card">
            <div class="admin-stat-icon glass-green"><i class="fa fa-certificate"></i></div>
            <div><div class="admin-stat-val count-up" data-target="<?= $certIssued ?>">0</div><div class="admin-stat-lbl">Certificates Issued</div></div>
        </div>
        <div class="admin-stat-card">
            <div class="admin-stat-icon glass-orange"><i class="fa fa-percent"></i></div>
            <div><div class="admin-stat-val"><?= $passRate ?>%</div><div class="admin-stat-lbl">Pass Rate</div></div>
        </div>
        <div class="admin-stat-card">
            <div class="admin-stat-icon glass-blue"><i class="fa fa-money-bill-wave"></i></div>
            <div><div class="admin-stat-val" style="font-size:16px;">RM <?= number_format($totalRevenue, 0) ?></div><div class="admin-stat-lbl">Revenue</div></div>
        </div>
        <div class="admin-stat-card">
            <div class="admin-stat-icon glass-purple"><i class="fa fa-hourglass-half"></i></div>
            <div><div class="admin-stat-val count-up" data-target="<?= $pendingReg ?>">0</div><div class="admin-stat-lbl">Pending</div></div>
        </div>
    </div>
</div>

<div class="admin-section-shell">
<div class="admin-section-panel">

<!-- Participant Statistics -->
    <div class="section-title reveal-y">
        <i class="fa fa-users"></i>
        Participant Statistics
        <div class="title-line"></div>
    </div>

    <p class="participant-description reveal-y">
        Overview of participant registration statistics.
    </p>

    <div class="admin-top-grid reveal-y">

        <div class="admin-top-card">
            <div class="rank"><i class="fa fa-calendar-day"></i> REGISTERED TODAY</div>
            <div class="code"><?= $todayParticipants ?></div>
            <div class="title">New registrations today</div>
        </div>

        <div class="admin-top-card">
            <div class="rank"><i class="fa fa-calendar-week"></i> REGISTERED THIS WEEK</div>
            <div class="code"><?= $weeklyParticipants ?></div>
            <div class="title">New registrations this week</div>
        </div>

        <div class="admin-top-card">
            <div class="rank"><i class="fa fa-graduation-cap"></i> ADGEA PARTICIPANTS</div>
            <div class="code"><?= $adgeaParticipants ?></div>
            <div class="title">ADGEA Participants</div>
        </div>

        <div class="admin-top-card">
            <div class="rank"><i class="fa fa-building"></i> REGISTERED COMPANIES</div>
            <div class="code"><?= count($companyStats) ?></div>
            <div class="title">Registered Companies</div>
        </div>

    </div>

<!-- Top Courses -->
<?php if (!empty($topCourses)): ?>
<div class="section-title reveal-y"><i class="fa fa-fire"></i> Top Courses by Enrollment <div class="title-line"></div></div>
<div class="admin-top-grid reveal-y delay-1">
    <?php foreach ($topCourses as $i => $tc): ?>
    <div class="admin-top-card" style="animation:fadeUp .5s ease <?= $i * 0.08 ?>s both;">
        <div class="rank">#<?= $i + 1 ?></div>
        <div class="code"><?= htmlspecialchars($tc['code']) ?></div>
        <div class="title"><?= htmlspecialchars($tc['title']) ?></div>
        <div class="enrolled"><i class="fa fa-users"></i> <?= $tc['enrolled'] ?> enrolled</div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="admin-chart-grid reveal-y">

        <div class="admin-card">

            <div class="admin-card-header">
                <h3>
                    <i class="fa fa-building"></i>
                    Participants by Company (Registered)
                </h3>
            </div>

            <div class="admin-card-body">
                <div class="chart-wrap" style="height:420px;">
                    <canvas id="companyChart"></canvas>
                </div>
            </div>

        </div>

        <div class="admin-card">

            <div class="admin-card-header">
                <h3>
                    <i class="fa fa-calendar-week"></i>
                    Participant Summary
                </h3>
            </div>

            <div class="admin-card-body">

                <table class="admin-table">

                    <thead>
                        <tr>
                            <th>Statistic</th>
                            <th>Total</th>
                        </tr>
                    </thead>

                    <tbody>

                        <tr>
                            <td>New registrations today</td>
                            <td><?= $todayParticipants ?></td>
                        </tr>

                        <tr>
                            <td>New registrations this week</td>
                            <td><?= $weeklyParticipants ?></td>
                        </tr>

                        <tr>
                            <td>ADGEA Participants</td>
                            <td><?= $adgeaParticipants ?></td>
                        </tr>

                        <tr>
                            <td>Registered Companies</td>
                            <td><?= count($companyStats) ?></td>
                        </tr>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

<!-- Charts Row -->
<div class="admin-chart-grid reveal-y delay-2">
    <div class="admin-card">
        <div class="admin-card-header">
            <h3><i class="fa fa-chart-line"></i> Registration Trend</h3>
            <span class="fs-12 text-muted">Last 12 months</span>
        </div>
        <div class="admin-card-body">
            <div class="chart-wrap"><canvas id="trendChart"></canvas></div>
        </div>
    </div>
    <div class="admin-card">
        <div class="admin-card-header">
            <h3><i class="fa fa-chart-pie"></i> Participant Sector</h3>
            <span class="fs-12 text-muted">By sector</span>
        </div>
        <div class="admin-card-body">
            <div class="chart-wrap"><canvas id="sectorChart"></canvas></div>
        </div>
    </div>
</div>

<div class="admin-chart-grid reveal-y delay-3">
    <div class="admin-card">
        <div class="admin-card-header">
            <h3><i class="fa fa-chart-bar"></i> Enrolments by Course</h3>
        </div>
        <div class="admin-card-body">
            <div class="chart-wrap"><canvas id="courseChart"></canvas></div>
        </div>
    </div>
    <div class="admin-card">
        <div class="admin-card-header">
            <h3><i class="fa fa-circle-check"></i> Result Breakdown</h3>
        </div>
        <div class="admin-card-body">
            <div class="chart-wrap"><canvas id="resultChart"></canvas></div>
        </div>
    </div>
</div>

<!-- Bottom grid -->
<div class="admin-grid reveal-y delay-4">
    <!-- Recent Registrations -->
    <div class="admin-card">
        <div class="admin-card-header">
            <h3><i class="fa fa-clock-rotate-left"></i> Recent Registrations</h3>
            <a href="/ims/pages/registrations.php" class="btn btn-secondary btn-sm"><i class="fa fa-eye"></i> View All</a>
        </div>
        <?php if (empty($recentRegs)): ?>
        <div class="admin-card-body"><div class="empty-state" style="padding:30px 10px"><i class="fa fa-file-signature" style="font-size:32px"></i><h3>No registrations yet</h3></div></div>
        <?php else: ?>
        <table class="admin-table">
            <thead><tr><th>Reg No.</th><th>Participant</th><th>Status</th><th>Payment</th></tr></thead>
            <tbody>
                <?php foreach ($recentRegs as $r): ?>
                <tr>
                    <td><span style="color:var(--orange);font-weight:600;"><?= htmlspecialchars($r['reg_no']) ?></span></td>
                    <td>
                        <div style="font-weight:600;"><?= htmlspecialchars($r['full_name']) ?></div>
                        <div style="font-size:12px;color:var(--text-muted);max-width:160px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($r['course']) ?></div>
                    </td>
                    <td><span class="badge <?= $r['status']==='Confirmed'?'badge-green':'badge-yellow' ?>"><?= htmlspecialchars($r['status']) ?></span></td>
                    <td><span class="badge <?= $r['payment_status']==='Paid'?'badge-green':'badge-orange' ?>"><?= htmlspecialchars($r['payment_status']) ?></span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <!-- Right sidebar -->
    <div style="display:flex;flex-direction:column;gap:20px;">
        <!-- Upcoming Intakes -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h3><i class="fa fa-calendar-days"></i> Upcoming Intakes</h3>
            </div>
            <div class="admin-card-body" style="padding:14px 20px;">
                <?php if (empty($upcoming)): ?>
                <div style="text-align:center;padding:16px;color:var(--text-muted);font-size:13px;">No upcoming intakes</div>
                <?php else: ?>
                <?php foreach ($upcoming as $u): ?>
                <div class="admin-upcoming-item">
                    <div class="date-badge"><?= date('d', strtotime($u['intake_date'])) ?><span class="mon"><?= date('M', strtotime($u['intake_date'])) ?></span></div>
                    <div class="info">
                        <div class="code"><?= htmlspecialchars($u['code']) ?></div>
                        <div class="title"><?= htmlspecialchars($u['title']) ?></div>
                    </div>
                    <span class="badge badge-blue"><?= $u['enrolled'] ?> pax</span>
                    <form method="POST" style="margin:0;padding:0;display:inline;" onsubmit="return confirm('Remove this upcoming intake?')">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="delete_upcoming">
                        <input type="hidden" name="course_id" value="<?= $u['course_id'] ?>">
                        <input type="hidden" name="intake_date" value="<?= $u['intake_date'] ?>">
                        <button type="submit" style="background:none;border:none;color:var(--red);cursor:pointer;padding:4px;font-size:14px;line-height:1;" title="Remove">&times;</button>
                    </form>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
                <hr style="border:none;border-top:1px solid var(--border);margin:8px 0 12px;">
                <form method="POST" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="add_upcoming">
                    <select name="course_id" required style="flex:1;min-width:180px;padding:11px 14px;border:1.5px solid var(--border);border-radius:10px;font-size:14px;background:var(--surface2);color:var(--text);">
                        <option value="">Select course…</option>
                        <?php foreach ($allCourses as $c): ?>
                        <option value="<?= $c['id'] ?>">[<?= htmlspecialchars($c['code']) ?>] <?= htmlspecialchars($c['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="date" name="intake_date" required style="flex:0 0 auto;padding:11px 14px;border:1.5px solid var(--border);border-radius:10px;font-size:14px;background:var(--surface2);color:var(--text);">
                    <button type="submit" class="btn btn-primary" style="padding:11px 20px;font-size:14px;border-radius:10px;white-space:nowrap;"><i class="fa fa-plus"></i> Add</button>
                </form>
            </div>
        </div>

        <!-- Pending Tasks -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h3><i class="fa fa-list-check"></i> Tasks</h3>
            </div>
            <div class="admin-card-body" style="padding:14px 16px;">
                <div class="task-chips">
                    <div class="task-chip">
                        <span class="status-dot orange"></span>
                        <span class="count"><?= $pendingConfirms ?></span>
                        <span class="label">Pending <strong>confirmations</strong></span>
                    </div>
                    <div class="task-chip">
                        <span class="status-dot green"></span>
                        <span class="count"><?= $pendingEvals ?></span>
                        <span class="label">Pending <strong>evaluations</strong></span>
                    </div>
                    <div class="task-chip">
                        <span class="status-dot blue"></span>
                        <span class="count"><?= $todayIntakes ?></span>
                        <span class="label">Intakes <strong>today</strong></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Links -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h3><i class="fa fa-bolt"></i> Quick Links</h3>
            </div>
            <div class="admin-card-body" style="padding:14px 16px;display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                <a href="/ims/pages/courses.php" style="display:flex;align-items:center;gap:8px;padding:10px 12px;background:var(--surface2);border:1px solid var(--border);border-radius:10px;font-size:12px;font-weight:600;color:var(--navy);text-decoration:none;transition:all var(--transition);">
                    <i class="fa fa-book-open" style="color:var(--orange)"></i> Courses
                </a>
                <a href="/ims/pages/participants.php" style="display:flex;align-items:center;gap:8px;padding:10px 12px;background:var(--surface2);border:1px solid var(--border);border-radius:10px;font-size:12px;font-weight:600;color:var(--navy);text-decoration:none;transition:all var(--transition);">
                    <i class="fa fa-users" style="color:var(--blue)"></i> Participants
                </a>
                <a href="/ims/pages/registrations.php" style="display:flex;align-items:center;gap:8px;padding:10px 12px;background:var(--surface2);border:1px solid var(--border);border-radius:10px;font-size:12px;font-weight:600;color:var(--navy);text-decoration:none;transition:all var(--transition);">
                    <i class="fa fa-file-signature" style="color:var(--green)"></i> Regs
                </a>
                <a href="/ims/pages/reports.php" style="display:flex;align-items:center;gap:8px;padding:10px 12px;background:var(--surface2);border:1px solid var(--border);border-radius:10px;font-size:12px;font-weight:600;color:var(--navy);text-decoration:none;transition:all var(--transition);">
                    <i class="fa fa-chart-bar" style="color:var(--purple)"></i> Reports
                </a>
            </div>
        </div>
    </div>
</div>
</div><!-- /admin-section-panel -->
</div><!-- /admin-section-shell -->

<!-- Chart JS -->
<script>
const orange='#E85D04', navy='#1A1F3C', green='#10B981', blue='#3B82F6', yellow='#F59E0B', red='#EF4444';
const muted='#9CA3AF';
const baseOpts = {
    responsive:true, maintainAspectRatio:false,
    plugins:{ legend:{ display:false }, tooltip:{ boxPadding:4 } },
    scales:{ x:{ grid:{display:false}, ticks:{color:muted,font:{size:11}} }, y:{ grid:{color:'#F0F2F8'}, ticks:{color:muted,font:{size:11}} } }
};

new Chart(document.getElementById('trendChart'), {
    type:'line',
    data:{ labels:<?= $jsMonths ?>, datasets:[{ data:<?= $jsMonthV ?>, borderColor:orange, backgroundColor:'rgba(232,93,4,0.08)', fill:true, tension:0.4, pointBackgroundColor:orange, pointRadius:4 }]},
    options:{...baseOpts}
});

new Chart(document.getElementById('sectorChart'), {
    type:'doughnut',
    data:{ labels:<?= $jsSector ?>, datasets:[{ data:<?= $jsSectorV ?>, backgroundColor:[orange,navy,blue,green,yellow], borderWidth:0 }]},
    options:{ responsive:true, maintainAspectRatio:false, plugins:{ legend:{ position:'right', labels:{ color:navy, font:{size:12}, boxWidth:12, padding:14 } } }, cutout:'65%' }
});

new Chart(document.getElementById('courseChart'), {
    type:'bar',
    data:{ labels:<?= $jsCourse ?>, datasets:[{ data:<?= $jsCourseV ?>, backgroundColor:orange, borderRadius:6 }]},
    options:{...baseOpts, indexAxis:'y', scales:{ x:{...baseOpts.scales.x}, y:{grid:{display:false}, ticks:{color:muted,font:{size:11}}} }}
});

new Chart(document.getElementById('resultChart'), {
    type:'pie',
    data:{ labels:<?= $jsResult ?>, datasets:[{ data:<?= $jsResultV ?>, backgroundColor:[green,red,yellow], borderWidth:0 }]},
    options:{ responsive:true, maintainAspectRatio:false, plugins:{ legend:{ position:'bottom', labels:{ color:navy, font:{size:12}, boxWidth:12, padding:14 } } } }
});

new Chart(document.getElementById('companyChart'), {

        type:'bar',

        data:{
            labels:<?= $jsCompany ?>,
            datasets:[{
                data:<?= $jsCompanyV ?>,
                backgroundColor:'#3B82F6',
                borderRadius:6
            }]
        },

       options:{
            indexAxis:'y',

            responsive:true,

            maintainAspectRatio:false,

            plugins:{
                legend:{
                    display:false
                },

                tooltip:{
                    callbacks:{
                        label:function(context){
                            return context.raw + " participants";
                        }
                    }
                }
            },

            scales:{

                x:{
                    beginAtZero:true,
                    ticks:{
                        precision:0
                    }
                },

                y:{
                    ticks:{
                        autoSkip:false
                    }
                }

            }

        }

    });

// Count-up animation
(function() {
    const els = document.querySelectorAll('.count-up');
    const obs = new IntersectionObserver((entries) => {
        entries.forEach(e => {
            if (e.isIntersecting) {
                const el = e.target;
                const t = parseInt(el.dataset.target);
                let c = 0;
                const s = Math.max(1, Math.floor(t / 40));
                const iv = setInterval(() => { c += s; if (c >= t) { el.textContent = t; clearInterval(iv); } else el.textContent = c; }, 30);
                obs.unobserve(el);
            }
        });
    }, { threshold: 0.5 });
    els.forEach(el => obs.observe(el));
})();
</script>

<?php require IMS_ROOT . '/includes/footer.php'; ?>
