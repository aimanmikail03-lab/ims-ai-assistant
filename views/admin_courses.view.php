<?php 
/**
 * @var int $total
 * @var string $search
 * @var string $catFilter
 * @var string $statFilter
 * @var string $venueFilter
 * @var array $courses
 * @var int $pages
 * @var int $page
 * @var int $offset
 * @var int $editId
 * @var array|null $editRow
 * @var array $venues
 * @var float $grandTotal
 */
require_once IMS_ROOT . '/includes/header.php'; 
?>

<div class="admin-section-shell">
<div class="admin-section-panel">

<div class="breadcrumb reveal-y"><a href="/ims/index.php">Dashboard</a> <span class="sep">›</span> Courses</div>
<div class="page-header reveal-y delay-1">
    <div class="page-header-left">
        <h1>ADGEA Programme Records</h1>
        <p><?= $total ?> programme<?= $total!=1?'s':'' ?> · Grand Total: <strong>RM <?= number_format($grandTotal, 2) ?></strong></p>
    </div>
    <button class="btn btn-primary" data-modal-open="modalAdd">
        <i class="fa fa-plus"></i> Add Programme
    </button>
</div>

<!-- FILTER BAR -->
<div class="filter-bar reveal-y delay-2">
    <form method="GET" class="d-flex gap-8" style="flex:1;flex-wrap:wrap;align-items:center">
        <div class="search-wrap">
            <i class="fa fa-search"></i>
            <input type="text" name="q" class="form-control" placeholder="Search code, title, venue…" value="<?= htmlspecialchars($search) ?>">
        </div>
        <select name="cat" class="form-control" style="width:120px">
            <option value="">All Categories</option>
            <?php foreach (['ADGEA','ICT','Digital','Data','Dev','AI'] as $c): ?>
            <option value="<?= $c ?>" <?= $catFilter===$c?'selected':'' ?>><?= $c ?></option>
            <?php endforeach; ?>
        </select>
        <select name="venue" class="form-control" style="width:170px">
            <option value="">All Venues</option>
            <?php foreach ($venues as $v): ?>
            <option value="<?= htmlspecialchars($v) ?>" <?= $venueFilter===$v?'selected':'' ?>><?= htmlspecialchars($v) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="form-control" style="width:110px">
            <option value="">All Status</option>
            <option value="Active" <?= $statFilter==='Active'?'selected':'' ?>>Active</option>
            <option value="Inactive" <?= $statFilter==='Inactive'?'selected':'' ?>>Inactive</option>
        </select>
        <button type="submit" class="btn btn-secondary"><i class="fa fa-filter"></i> Filter</button>
        <?php if ($search||$catFilter||$statFilter||$venueFilter): ?>
        <a href="/ims/pages/courses.php" class="btn btn-secondary"><i class="fa fa-xmark"></i> Clear</a>
        <?php endif; ?>
    </form>
</div>

<!-- TABLE -->
<div class="card reveal-y delay-3">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th class="col-num">#</th>
                    <th>Code</th>
                    <th>Programme</th>
                    <th>Venue</th>
                    <th>Month/Year</th>
                    <th>Academy</th>
                    <th>Duration</th>
                    <th>Pax</th>
                    <th>Fee/Pax</th>
                    <th>Total (RM)</th>
                    <th>Status</th>
                    <th style="width:90px;text-align:center">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($courses)): ?>
            <tr><td colspan="12"><div class="empty-state"><i class="fa fa-flag"></i><h3>No programmes found</h3><p>Try adjusting your search or add a new programme.</p></div></td></tr>
            <?php else: ?>
            <?php foreach ($courses as $i => $c): ?>
            <tr>
                <td class="col-num"><?= $offset + $i + 1 ?></td>
                <td><span class="fw-600" style="color:var(--orange);"><?= htmlspecialchars($c['code']) ?></span></td>
                <td><div class="fw-600"><?= htmlspecialchars($c['title']) ?></div></td>
                <td><?= htmlspecialchars($c['venue'] ?: '—') ?></td>
                <td><?= htmlspecialchars($c['month_year'] ?: '—') ?></td>
                <td><span class="badge badge-blue"><?= htmlspecialchars($c['academy'] ?: 'ADGEA') ?></span></td>
                <td><?= $c['duration'] ?> <?= $c['duration_unit'] ?></td>
                <td><?= $c['capacity'] ?></td>
                <td><?= $c['fee'] > 0 ? number_format($c['fee'],2) : '<span class="text-muted">Free</span>' ?></td>
                <td class="fw-600"><?= number_format($c['total'], 2) ?></td>
                <td><span class="badge <?= $c['status']==='Active'?'badge-green':'badge-gray' ?>"><?= $c['status'] ?></span></td>
                <td style="text-align:center">
                    <div style="display:flex; gap:8px; justify-content:center;">
                        <button type="button" class="btn btn-icon btn-secondary" title="Edit"
                            onclick="openEdit(<?= htmlspecialchars(json_encode($c)) ?>)">
                            <i class="fa fa-pen"></i>
                        </button>
                        <form method="POST" onsubmit="return confirm('Delete this programme?')">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $c['id'] ?>">
                            <button type="submit" class="btn btn-icon btn-danger" title="Delete"><i class="fa fa-trash"></i></button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pages > 1): ?>
    <div class="card-body" style="padding-top:0">
        <div class="pagination">
            <?php for ($i=1; $i<=$pages; $i++): ?>
            <a href="?p=<?= $i ?>&q=<?= urlencode($search) ?>&cat=<?= urlencode($catFilter) ?>&venue=<?= urlencode($venueFilter) ?>&status=<?= urlencode($statFilter) ?>"
               class="page-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- ====== ADD MODAL ====== -->
<div class="modal-backdrop" id="modalAdd">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title"><i class="fa fa-plus" style="color:var(--orange);margin-right:8px"></i>Add New Programme</div>
            <button type="button" class="modal-close" data-modal-close><i class="fa fa-xmark"></i></button>
        </div>
        <form method="POST">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <?php include IMS_ROOT . '/includes/course_form.php'; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save Programme</button>
            </div>
        </form>
    </div>
</div>

<!-- ====== EDIT MODAL ====== -->
<div class="modal-backdrop" id="modalEdit">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title"><i class="fa fa-pen" style="color:var(--orange);margin-right:8px"></i>Edit Programme</div>
            <button type="button" class="modal-close" data-modal-close><i class="fa fa-xmark"></i></button>
        </div>
        <form method="POST" id="editForm">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editId">
            <div class="modal-body" id="editModalBody">
                <?php include IMS_ROOT . '/includes/course_form.php'; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Update Programme</button>
            </div>
        </form>
    </div>
</div>

<style>
.form-section-title {
    position: relative;
    padding-left: 14px;
    font-size:13px;font-weight:700;color:var(--navy);margin-bottom:14px;
}
.form-section-title::before {
    content:'';
    position:absolute;
    left:0;top:3px;bottom:3px;
    width:3px;
    background:var(--orange);
    border-radius:3px;
}
.form-grid { gap:18px; }
.form-group:focus-within label { color:var(--orange); transition:color .15s ease; }
</style>

<script>
function openEdit(data) {
    document.getElementById('editId').value = data.id;
    const form = document.getElementById('editForm');
    ['code','title','category','duration','duration_unit','capacity','fee','venue','academy','month_year','dates','year','total','status','evaluation_type'].forEach(f => {
        const el = form.querySelector(`[name="${f}"]`);
        if (el) el.value = data[f] ?? '';
    });
    document.getElementById('modalEdit').classList.add('open');
}

document.querySelectorAll('[data-modal-close]').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.modal-backdrop').forEach(m => m.classList.remove('open'));
    });
});
document.querySelectorAll('[data-modal-open]').forEach(btn => {
    btn.addEventListener('click', (e) => {
        const modalId = e.currentTarget.getAttribute('data-modal-open');
        document.getElementById(modalId).classList.add('open');
    });
});
</script>

</div><!-- /admin-section-panel -->
</div><!-- /admin-section-shell -->

<?php require_once IMS_ROOT . '/includes/footer.php'; ?>
