<?php 
/** 
 * Registration form partial 
 * @var array $allParticipants 
 * @var array $allCourses 
 */
?>
<div class="form-grid form-grid-2">
    <div class="form-group" style="grid-column:1/-1">
        <label>Participant <span class="req">*</span></label>
        <select name="participant_id" class="form-control" required>
            <option value="">— Select Participant —</option>
            <?php foreach ($allParticipants as $p): ?>
            <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['full_name']) ?> (<?= htmlspecialchars($p['ic_no']) ?>)</option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group" style="grid-column:1/-1">
        <label>Course <span class="req">*</span></label>
        <select name="course_id" class="form-control" required>
            <option value="">— Select Course —</option>
            <?php foreach ($allCourses as $co): ?>
            <option value="<?= $co['id'] ?>">[<?= htmlspecialchars($co['code']) ?>] <?= htmlspecialchars($co['title']) ?> — RM<?= number_format($co['fee'],2) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label>Intake Date <span class="req">*</span></label>
        <input type="date" name="intake_date" class="form-control" required value="<?= date('Y-m-d') ?>">
    </div>
    <div class="form-group">
        <label>Status</label>
        <select name="status" class="form-control">
            <option value="Registered">Registered</option>
            <option value="Confirmed">Confirmed</option>
            <option value="Cancelled">Cancelled</option>
        </select>
    </div>
    <div class="form-group">
        <label>Payment Status</label>
        <select name="payment_status" class="form-control">
            <option value="Pending">Pending</option>
            <option value="Paid">Paid</option>
            <option value="Waived">Waived</option>
        </select>
    </div>
    <div class="form-group">
        <label>Amount Paid (RM)</label>
        <input type="number" name="amount_paid" class="form-control" value="0" min="0" step="0.01">
        <span class="form-hint">Auto-fills when course is selected.</span>
    </div>
    <div class="form-group" style="grid-column:1/-1">
        <label>Notes</label>
        <textarea name="notes" class="form-control" rows="2" placeholder="Any remarks…" maxlength="300"></textarea>
    </div>
</div>
