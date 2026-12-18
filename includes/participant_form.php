<?php // Participant form partial ?>
<div class="form-grid form-grid-2">
    <div class="form-section-title" style="grid-column:1/-1">Personal Information</div>

    <div class="form-group">
        <label>IC No. (MyKad) <span class="req">*</span></label>
        <input type="text" name="ic_no" class="form-control" placeholder="e.g. 901201-13-1234" required maxlength="14" pattern="\d{6}-\d{2}-\d{4}">
        <span class="form-hint">Format: YYMMDD-SS-NNNN</span>
    </div>
    <div class="form-group">
        <label>Full Name (as per IC) <span class="req">*</span></label>
        <input type="text" name="full_name" class="form-control" placeholder="Full name" required maxlength="120">
    </div>
    <div class="form-group">
        <label>Email Address</label>
        <input type="email" name="email" class="form-control" placeholder="email@example.com" maxlength="100">
    </div>
    <div class="form-group">
        <label>Phone No.</label>
        <input type="text" name="phone" class="form-control" placeholder="01X-XXXXXXXX" maxlength="20">
    </div>

    <div class="form-section-title" style="grid-column:1/-1">Organisation & Location</div>

    <div class="form-group">
        <label>Organisation / Agency</label>
        <input type="text" name="organization" class="form-control" placeholder="e.g. JKE Sarawak" maxlength="120">
    </div>
    <div class="form-group">
        <label>Designation / Position</label>
        <input type="text" name="designation" class="form-control" placeholder="e.g. Engineer" maxlength="80">
    </div>
    <div class="form-group">
        <label>Sector <span class="req">*</span></label>
        <select name="sector" class="form-control" required>
            <option value="Government">Government</option>
            <option value="Private">Private</option>
            <option value="GLC">GLC</option>
            <option value="NGO">NGO</option>
            <option value="Individual">Individual</option>
        </select>
    </div>
    <div class="form-group">
        <label>District</label>
        <select name="district" class="form-control">
            <option value="">— Select District —</option>
            <?php foreach (['Kuching','Samarahan','Sri Aman','Betong','Sarikei','Sibu','Mukah','Kapit','Bintulu','Miri','Limbang','Lawas'] as $d): ?>
            <option value="<?= $d ?>"><?= $d ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label>State</label>
        <input type="text" name="state" class="form-control" value="Sarawak" maxlength="50">
    </div>
</div>
