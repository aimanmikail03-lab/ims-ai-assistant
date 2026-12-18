<?php 
/**
 * @var array $profile
 * @var int|string $totalRegs
 * @var int|string $confirmed
 * @var int|string $certs
 * @var int|string $passed
 * @var array $recent
 * @var array $upcoming
 * @var array $pendingEvals
 * @var array $topCourses
 * @var int $completionRate
 */
require_once IMS_ROOT . '/includes/portal_header.php'; 

$greeting = match ((int)date('H')) {
    5,6,7,8,9,10,11 => 'Good morning',
    12,13,14,15,16 => 'Good afternoon',
    default => 'Good evening',
};
$firstName = htmlspecialchars(explode(' ', $profile['full_name'])[0]);
$org = htmlspecialchars($profile['organization'] ?? 'ITOP Participant');
$district = htmlspecialchars($profile['district'] ?? 'Sarawak');
?>

<!-- Hero -->
<div class="dash-hero">
    <div class="hero-greeting"><?= $greeting ?>, <span><?= $firstName ?></span>!</div>
    <div class="hero-sub"><?= $org ?> &middot; <?= $district ?></div>
    <div class="hero-badge"><i class="fa fa-trophy"></i> <?= $completionRate ?>% Course Completion Rate</div>
    <div class="hero-stats">
        <div class="hero-stat-card">
            <div class="hero-stat-icon glass-orange"><i class="fa fa-file-signature"></i></div>
            <div class="hero-stat-body">
                <div class="hero-stat-value count-up" data-target="<?= $totalRegs ?>">0</div>
                <div class="hero-stat-label">Registrations</div>
            </div>
        </div>
        <div class="hero-stat-card">
            <div class="hero-stat-icon glass-green"><i class="fa fa-circle-check"></i></div>
            <div class="hero-stat-body">
                <div class="hero-stat-value count-up" data-target="<?= $confirmed ?>">0</div>
                <div class="hero-stat-label">Confirmed</div>
            </div>
        </div>
        <div class="hero-stat-card">
            <div class="hero-stat-icon glass-blue"><i class="fa fa-certificate"></i></div>
            <div class="hero-stat-body">
                <div class="hero-stat-value count-up" data-target="<?= $certs ?>">0</div>
                <div class="hero-stat-label">Certificates</div>
            </div>
        </div>
        <div class="hero-stat-card">
            <div class="hero-stat-icon glass-purple"><i class="fa fa-star"></i></div>
            <div class="hero-stat-body">
                <div class="hero-stat-value count-up" data-target="<?= $passed ?>">0</div>
                <div class="hero-stat-label">Passed</div>
            </div>
        </div>
    </div>
</div>

<div class="portal-section-shell">
<div class="portal-section-panel">

<!-- Top Courses -->
<?php if (!empty($topCourses)): ?>
<div class="section-title reveal-y"><i class="fa fa-fire"></i> Top Courses This Month <div class="title-line"></div></div>
<div class="top-courses-grid reveal-y delay-1">
    <?php foreach ($topCourses as $i => $tc):
        require_once IMS_ROOT . '/includes/course_image.php';
        $courseImg = course_image_file($tc['code'], $tc['title']);
        $hasImg = $courseImg !== null;
    ?>
    <div class="course-trend-card" style="animation:fadeUp .5s ease <?= $i * 0.15 ?>s both;">
        <?php if ($hasImg): ?>
        <div class="course-trend-img">
            <img src="/ims/pic/imscourses/<?= rawurlencode($courseImg) ?>" alt="<?= htmlspecialchars($tc['title']) ?>" loading="lazy">
        </div>
        <?php endif; ?>
        <div class="course-trend-top">
            <span class="course-trend-cat"><i class="fa fa-tag"></i> <?= htmlspecialchars($tc['category']) ?></span>
            <span class="course-trend-rank">#<?= $i + 1 ?></span>
        </div>
        <div class="course-trend-body">
            <div class="course-trend-title"><?= htmlspecialchars($tc['title']) ?></div>
            <div class="course-trend-code"><?= htmlspecialchars($tc['code']) ?></div>
            <div class="course-trend-meta">
                <span><i class="fa fa-clock"></i> <?= $tc['duration'] ?> <?= htmlspecialchars($tc['duration_unit']) ?></span>
                <span><i class="fa fa-ring"></i> RM <?= number_format($tc['fee'], 0) ?></span>
            </div>
        </div>
        <div class="course-trend-footer">
            <span class="course-trend-reg"><i class="fa fa-users"></i> <strong><?= $tc['reg_count'] ?></strong> enrolled</span>
            <a href="/ims/portal/register_course.php?course_id=<?= $tc['id'] ?>" class="course-trend-btn">Register <i class="fa fa-arrow-right"></i></a>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Main grid -->
<div class="dash-grid reveal-y delay-2">
    <!-- Recent Courses (Prominent) -->
    <div class="recent-section">
        <div class="recent-section-header">
            <div class="recent-section-title">
                <i class="fa fa-graduation-cap"></i>
                <h2>My Courses</h2>
                <span class="recent-count"><?= count($recent) ?></span>
            </div>
            <a href="/ims/portal/my_courses.php" class="btn btn-primary btn-sm"><i class="fa fa-eye"></i> View All</a>
        </div>
        <?php if (empty($recent)): ?>
        <div class="empty-state" style="background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-lg);padding:50px 20px;">
            <i class="fa fa-graduation-cap"></i>
            <h3>No registrations yet</h3>
            <p><a href="/ims/portal/register_course.php" style="color:var(--orange);font-weight:600;">Register for a course &rarr;</a></p>
        </div>
        <?php else: ?>
        <div class="recent-cards">
            <?php foreach ($recent as $r): 
                $statusClass = $r['status'] === 'Confirmed' ? 'green' : 'yellow';
                $resultIcon = $r['result'] === 'Pass' ? 'fa-circle-check' : ($r['result'] === 'Fail' ? 'fa-circle-xmark' : 'fa-clock');
                $resultClass = $r['result'] === 'Pass' ? 'green' : ($r['result'] === 'Fail' ? 'red' : 'gray');
            ?>
            <div class="recent-card">
                <div class="recent-card-accent <?= $statusClass ?>"></div>
                <div class="recent-card-body">
                    <div class="recent-card-top">
                        <div class="recent-card-info">
                            <span class="recent-card-code"><?= htmlspecialchars($r['course_code']) ?></span>
                            <span class="recent-card-title"><?= htmlspecialchars($r['course_title']) ?></span>
                        </div>
                        <div class="recent-card-badges">
                            <span class="badge badge-<?= $statusClass ?>"><i class="fa fa-<?= $r['status']==='Confirmed'?'circle-check':'hourglass-half' ?>"></i> <?= $r['status'] ?></span>
                            <?php if ($r['result']): ?>
                            <span class="badge badge-<?= $resultClass ?>"><i class="fa <?= $resultIcon ?>"></i> <?= $r['result'] ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="recent-card-meta">
                        <span><i class="fa fa-calendar-day"></i> <?= date('d M Y', strtotime($r['intake_date'])) ?></span>
                        <span><i class="fa fa-credit-card"></i> <?= htmlspecialchars($r['payment_status']) ?></span>
                        <?php if ($r['reg_no']): ?>
                        <span><i class="fa fa-hashtag"></i> <?= htmlspecialchars($r['reg_no']) ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($r['result'] === 'Pass' && $r['cert_issued']): ?>
                    <div class="recent-card-cert">
                        <i class="fa fa-certificate"></i> Certificate issued
                        <?php if ($r['cert_no']): ?> &mdash; <?= htmlspecialchars($r['cert_no']) ?><?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Right sidebar -->
    <div class="dash-sidebar">
        <!-- Upcoming -->
        <div class="dash-card">
            <div class="dash-card-header">
                <h3><i class="fa fa-calendar-check"></i> Upcoming Intakes</h3>
            </div>
            <div class="dash-card-body">
                <?php if (empty($upcoming)): ?>
                <div class="empty-state" style="padding:20px">
                    <i class="fa fa-calendar" style="font-size:28px"></i>
                    <h3>No upcoming intakes</h3>
                    <p><a href="/ims/portal/register_course.php" style="color:var(--orange);font-weight:600;">Register now &rarr;</a></p>
                </div>
                <?php else: ?>
                <?php foreach ($upcoming as $u): ?>
                <div class="upcoming-item">
                    <div class="upcoming-date">
                        <span class="day"><?= date('d', strtotime($u['intake_date'])) ?></span>
                        <span class="mon"><?= date('M', strtotime($u['intake_date'])) ?></span>
                    </div>
                    <div class="upcoming-info">
                        <div class="code"><?= htmlspecialchars($u['code']) ?></div>
                        <div class="title"><?= htmlspecialchars($u['title']) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Pending evaluations -->
        <?php if (!empty($pendingEvals)): ?>
        <div class="dash-card eval-card">
            <div class="dash-card-header">
                <h3><i class="fa fa-star-half-stroke"></i> Pending Evaluations</h3>
                <span class="badge badge-orange"><?= count($pendingEvals) ?></span>
            </div>
            <div class="dash-card-body" style="padding-bottom:8px">
                <p class="fs-12 text-muted" style="margin-bottom:6px;">Please submit feedback for completed courses:</p>
                <?php foreach ($pendingEvals as $ev): ?>
                <div class="eval-item">
                    <div class="info">
                        <div class="code"><?= htmlspecialchars($ev['code']) ?></div>
                        <div class="title"><?= htmlspecialchars($ev['title']) ?></div>
                    </div>
                    <a href="/ims/portal/evaluation.php?reg_id=<?= $ev['reg_id'] ?>" class="btn btn-primary btn-sm">Submit</a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Quick Actions -->
        <div class="dash-card">
            <div class="dash-card-header">
                <h3><i class="fa fa-bolt"></i> Quick Actions</h3>
            </div>
            <div class="dash-card-body" style="padding:16px">
                <div class="quick-grid">
                    <a href="/ims/portal/register_course.php" class="quick-item">
                        <i class="fa fa-file-signature qi-orange"></i> Register
                    </a>
                    <a href="/ims/portal/certificate.php" class="quick-item">
                        <i class="fa fa-certificate qi-green"></i> Certificates
                    </a>
                    <a href="/ims/public/courses.php" class="quick-item">
                        <i class="fa fa-list qi-blue"></i> Browse
                    </a>
                    <a href="/ims/portal/evaluation.php" class="quick-item">
                        <i class="fa fa-star qi-purple"></i> Evaluate
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

</div><!-- /portal-section-panel -->
</div><!-- /portal-section-shell -->

<script>
(function() {
    const counters = document.querySelectorAll('.count-up');
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const el = entry.target;
                const target = parseInt(el.dataset.target);
                let current = 0;
                const step = Math.max(1, Math.floor(target / 40));
                const interval = setInterval(() => {
                    current += step;
                    if (current >= target) {
                        el.textContent = target;
                        clearInterval(interval);
                    } else {
                        el.textContent = current;
                    }
                }, 30);
                observer.unobserve(el);
            }
        });
    }, { threshold: 0.5 });
    counters.forEach(c => observer.observe(c));
})();
</script>

<?php require_once IMS_ROOT . '/includes/footer.php'; ?>
