<?php // Course form fields partial — used in both Add and Edit modals ?>
<div class="form-grid form-grid-3">
    <div class="form-section-title" style="grid-column:1/-1">Programme Details</div>

    <div class="form-group">
        <label>Programme Code <span class="req">*</span></label>
        <input type="text" name="code" class="form-control" placeholder="e.g. ADGEA-024" required maxlength="30">
        <span class="form-hint">e.g. ADGEA-001</span>
    </div>
    <div class="form-group">
        <label>Academy</label>
        <input type="text" name="academy" class="form-control" value="ADGEA" placeholder="e.g. ADGEA">
    </div>
    <div class="form-group">
        <label>Category</label>
        <select name="category" class="form-control">
            <option value="ADGEA">ADGEA</option>
            <option value="ICT">ICT</option>
            <option value="Digital">Digital</option>
            <option value="Data">Data</option>
            <option value="Dev">Development</option>
            <option value="AI">AI / Machine Learning</option>
        </select>
    </div>

    <div class="form-group" style="grid-column:1/-1">
        <label>Programme Title <span class="req">*</span></label>
        <input type="text" name="title" class="form-control" placeholder="Full programme name" required maxlength="150">
    </div>

    <div class="form-group">
        <label>Venue</label>
        <input type="text" name="venue" class="form-control" placeholder="e.g. CENTEXS Kuching">
    </div>
    <div class="form-group">
        <label>Month / Year</label>
        <input type="text" name="month_year" class="form-control" placeholder="e.g. November 2018">
    </div>
    <div class="form-group">
        <label>Dates</label>
        <input type="text" name="dates" class="form-control" placeholder="e.g. 26 November 2018">
    </div>
    <div class="form-group">
        <label>Year</label>
        <input type="number" name="year" class="form-control" placeholder="e.g. 2018">
    </div>

    <div class="form-group">
        <label>Duration <span class="req">*</span></label>
        <input type="number" name="duration" class="form-control" value="1" min="1" max="999" required>
    </div>
    <div class="form-group">
        <label>Duration Unit</label>
        <select name="duration_unit" class="form-control">
            <option value="days">Day(s)</option>
            <option value="hours">Hour(s)</option>
            <option value="weeks">Week(s)</option>
            <option value="months">Month(s)</option>
        </select>
    </div>

    <div class="form-group">
        <label>No. of Pax <span class="req">*</span></label>
        <input type="number" name="capacity" class="form-control" value="30" min="1" max="999" required>
    </div>
    <div class="form-group">
        <label>Fee Per Pax (RM)</label>
        <input type="number" name="fee" class="form-control" value="0" min="0" step="0.01">
    </div>
    <div class="form-group">
        <label>Total (RM)</label>
        <input type="number" name="total" class="form-control" value="0" min="0" step="0.01">
    </div>

    <div class="form-group">
        <label>Status</label>
        <select name="status" class="form-control">
            <option value="Active">Active</option>
            <option value="Inactive">Inactive</option>
        </select>
    </div>

    <div class="form-group">
        <label>Evaluation Type</label>
        <select name="evaluation_type" class="form-control">
            <option value="Competency">Competency (grading + attendance)</option>
            <option value="Industry">Industry (attendance only)</option>
        </select>
        <span class="form-hint">Industry courses lock grading &amp; certificate fields.</span>
    </div>
</div>
