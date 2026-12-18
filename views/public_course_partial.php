<?php
/**
 * Public courses — course grid + pagination partial.
 * Rendered server-side for both the full page and AJAX fetches (ajax=1).
 * @var array  $courses
 * @var string $search
 * @var string $catFilter
 * @var int    $p
 * @var int    $pages
 * @var int    $total
 * @var bool   $isLoggedIn
 */
?>
<div class="course-grid" data-total="<?= (int)$total ?>">
    <?php foreach ($courses as $c):
        require_once IMS_ROOT . '/includes/course_image.php';
        $courseImg = course_image_file($c['code'], $c['title']);
        $hasImg = $courseImg !== null;
    ?>
        <div class="course-card course-reveal"><div class="tilt-inner">
            <?php if ($hasImg): ?>
            <div class="course-img-wrap">
                <span class="course-cat course-cat-overlay"><i class="fa-solid fa-tag"></i> <?= htmlspecialchars($c['category']) ?></span>
                <img class="course-img" src="/ims/pic/imscourses/<?= rawurlencode($courseImg) ?>" alt="<?= htmlspecialchars($c['title']) ?>" loading="lazy">
            </div>
            <?php endif; ?>
            <div class="course-card-top">
                <?php if (!$hasImg): ?>
                <div class="course-cat"><i class="fa-solid fa-tag"></i> <?= htmlspecialchars($c['category']) ?></div>
                <?php endif; ?>
                <h3 class="course-title"><?= htmlspecialchars($c['title']) ?></h3>
                <div class="course-code"><?= htmlspecialchars($c['code']) ?></div>
                <ul class="course-meta">
                    <li><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($c['venue']) ?></li>
                    <li><i class="fa-regular fa-clock"></i> <?= htmlspecialchars($c['duration']) ?> <?= htmlspecialchars($c['duration_unit']) ?></li>
                    <li><i class="fa-regular fa-calendar"></i> <?= htmlspecialchars($c['dates']) ?></li>
                </ul>
            </div>
            <div class="course-footer">
                <div class="course-fee-wrap">
                    <?php if ($c['fee'] > 0): ?>
                        <div class="course-fee">RM <?= number_format($c['fee'], 2) ?> <span class="course-fee-total">/ pax</span></div>
                    <?php else: ?>
                        <div class="course-fee free">FREE</div>
                        <div class="course-fee-total free-total">No registration fee</div>
                    <?php endif; ?>
                </div>
                <?php if ($isLoggedIn): ?>
                    <a href="/ims/portal/register_course.php?course_id=<?= $c['id'] ?>" class="btn-card primary">Register Now</a>
                <?php else: ?>
                    <a href="/ims/login.php?next=<?= urlencode('/ims/portal/register_course.php?course_id='.$c['id']) ?>" class="btn-card primary">Register Now</a>
                <?php endif; ?>
            </div>
        </div></div>
    <?php endforeach; ?>
</div>
<?php if ($pages > 1): ?>
<div class="pagination">
    <?php for ($i=1; $i<=$pages; $i++): ?>
    <a href="?p=<?= $i ?>&q=<?= urlencode($search) ?>&cat=<?= urlencode($catFilter) ?>" class="page-link <?= $i===$p ? 'active' : '' ?>"><?= $i ?></a>
    <?php endfor; ?>
</div>
<?php endif; ?>
