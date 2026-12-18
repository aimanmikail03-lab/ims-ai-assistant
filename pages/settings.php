<?php
define('IMS_ROOT', dirname(__DIR__));
require_once IMS_ROOT . '/includes/security.php';
secureSessionStart();
$pageTitle = 'Settings';
require_once IMS_ROOT . '/includes/auth.php';
requireAdmin();
require_once IMS_ROOT . '/includes/db.php';

$db = getDB();
$uid = currentUserId();

$stmt = $db->prepare("SELECT settings FROM users WHERE id=?");
$stmt->execute([$uid]);
$savedSettings = json_decode($stmt->fetchColumn() ?: '{}', true) ?: [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_settings') {
    csrfValidate();
    $db->prepare("UPDATE users SET settings=? WHERE id=?")->execute([json_encode($_POST['prefs'] ?? []), $uid]);
    logActivity('UPDATE_SETTINGS', 'users', $uid, 'Settings updated');
    setFlash('success', 'Settings saved successfully.');
    header('Location: settings.php'); exit;
}

require_once IMS_ROOT . '/includes/header.php';
$realRole = $_SESSION['user_role'] ?? 'admin';
?>

<style>
.settings-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 24px 28px;
    margin-bottom: 20px;
}
.settings-card:last-child { margin-bottom: 0; }
.settings-card h3 {
    font-size: 15px; font-weight: 700; color: var(--navy);
    margin-bottom: 2px; display: flex; align-items: center; gap: 8px;
}
.settings-card h3 i { color: var(--orange); }
.settings-card .card-desc { font-size: 13px; color: var(--text-muted); margin-bottom: 18px; }
.settings-card .form-group { margin-bottom: 16px; }
.settings-card .form-group label {
    display: block; font-size: 12px; font-weight: 600;
    color: var(--text-muted); margin-bottom: 5px;
}
.settings-card .form-group .form-input {
    width: 100%; padding: 10px 12px; border: 1px solid var(--border);
    border-radius: var(--radius); font: inherit; font-size: 13px;
    transition: border-color 0.2s; background: var(--surface);
    box-sizing: border-box;
}
.settings-card .form-group .form-input:focus { border-color: var(--orange); outline: none; }
.settings-card .form-group .form-input:disabled { background: var(--surface2); color: var(--text-muted); }
.settings-card .form-group .form-select {
    width: 100%; padding: 10px 12px; border: 1px solid var(--border);
    border-radius: var(--radius); font: inherit; font-size: 13px;
    background: var(--surface); cursor: pointer; box-sizing: border-box;
}
.settings-card .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }

.toggle-wrap {
    display: flex; align-items: center; justify-content: space-between;
    padding: 12px 0; border-bottom: 1px solid var(--border); gap: 16px;
}
.toggle-wrap:last-child { border-bottom: none; }
.toggle-info .toggle-title { font-size: 13px; font-weight: 600; color: var(--navy); }
.toggle-info .toggle-desc { font-size: 12px; color: var(--text-muted); margin-top: 1px; }
.toggle { position: relative; width: 40px; height: 22px; flex-shrink: 0; cursor: pointer; }
.toggle input { opacity: 0; width: 0; height: 0; }
.toggle .slider { position: absolute; inset: 0; background: #d1d5db; border-radius: 22px; transition: 0.25s; }
.toggle .slider::before { content: ''; position: absolute; left: 3px; top: 3px; width: 16px; height: 16px; background: #fff; border-radius: 50%; transition: 0.25s; }
[data-theme="dark"] .toggle .slider { background: #4b5563; }
[data-theme="dark"] .toggle input:checked + .slider { background: var(--orange); }
.toggle input:checked + .slider { background: var(--orange); }
.toggle input:checked + .slider::before { transform: translateX(18px); }

.avatar-upload {
    display: flex; align-items: center; gap: 18px;
    margin-bottom: 20px; padding-bottom: 20px;
    border-bottom: 1px solid var(--border);
}
.avatar-upload .avatar-preview {
    width: 64px; height: 64px; border-radius: 50%;
    background: linear-gradient(135deg, var(--orange), var(--orange-light));
    display: flex; align-items: center; justify-content: center;
    font-size: 22px; font-weight: 700; color: #fff; flex-shrink: 0;
}
.avatar-upload .upload-btn {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 7px 14px; border-radius: var(--radius);
    background: var(--surface2); border: 1px solid var(--border);
    font-size: 12px; font-weight: 600; color: var(--navy);
    cursor: pointer; transition: all 0.2s;
}
.avatar-upload .upload-btn:hover { background: var(--surface); border-color: var(--orange); }
.avatar-upload .upload-hint { font-size: 11px; color: var(--text-light); margin-top: 4px; }

.btn-primary { padding: 10px 24px; border-radius: var(--radius); background: var(--orange); color: #fff; border: 0; font-weight: 600; font-size: 13px; cursor: pointer; transition: all 0.2s; }
.btn-primary:hover { background: var(--orange-light); box-shadow: 0 4px 12px rgba(232,93,4,0.25); }
.btn-outline { padding: 10px 20px; border-radius: var(--radius); background: var(--surface); color: var(--navy); border: 1px solid var(--border); font-weight: 600; font-size: 13px; cursor: pointer; transition: all 0.2s; }
.btn-outline:hover { background: var(--surface2); border-color: var(--orange); }
.btn-danger { padding: 10px 20px; border-radius: var(--radius); background: var(--surface); color: #EF4444; border: 1px solid #fca5a5; font-weight: 600; font-size: 13px; cursor: pointer; transition: all 0.2s; }
.btn-danger:hover { background: #FEF2F2; }
[data-theme="dark"] .btn-danger { border-color: rgba(239,68,68,0.35); }
[data-theme="dark"] .btn-danger:hover { background: rgba(239,68,68,0.12); }
.save-bar { display: flex; align-items: center; gap: 12px; margin-top: 18px; }

.role-switcher {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 6px 12px 6px 16px; border-radius: 999px;
    background: var(--surface2); border: 1px solid var(--border);
    font-size: 12px; font-weight: 600; color: var(--text-muted);
}
.role-switcher select {
    border: 0; background: transparent; font: inherit; font-size: 12px;
    font-weight: 700; color: var(--navy); outline: none; cursor: pointer;
    padding: 4px 8px 4px 4px; border-radius: 6px;
}
.role-badge {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 3px 10px; border-radius: 999px;
    font-size: 10px; font-weight: 700; text-transform: uppercase;
    letter-spacing: 0.06em;
}
.role-badge.admin { background: rgba(232,93,4,0.12); color: var(--orange); }
.role-badge.student { background: rgba(16,185,129,0.12); color: var(--green); }

.api-key-display {
    display: flex; align-items: center; gap: 8px;
    padding: 10px 14px; background: var(--surface2);
    border: 1px solid var(--border); border-radius: var(--radius);
    font-family: 'Courier New', monospace; font-size: 13px;
    color: var(--text-muted); word-break: break-all;
}
.copy-btn {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 7px 14px; border-radius: var(--radius);
    background: var(--surface2); border: 1px solid var(--border);
    font-size: 12px; font-weight: 600; color: var(--navy);
    cursor: pointer; transition: all 0.2s;
}
.copy-btn:hover { background: var(--surface); border-color: var(--orange); }
.copy-btn.copied { background: rgba(16,185,129,0.12); border-color: var(--green); color: var(--green); }

.alert-high { padding: 12px 16px; background: rgba(239,68,68,0.08); border: 1px solid rgba(239,68,68,0.2); border-radius: var(--radius); font-size: 12px; color: #DC2626; display: flex; align-items: center; gap: 8px; margin-top: 12px; }
.status-dot { display: inline-block; width: 6px; height: 6px; border-radius: 50%; margin-right: 6px; }
.status-dot.connected { background: var(--green); }
.settings-section { scroll-margin-top: 80px; }

.mgmt-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.mgmt-table th { text-align: left; padding: 10px 12px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--text-muted); border-bottom: 2px solid var(--border); }
.mgmt-table td { padding: 10px 12px; border-bottom: 1px solid var(--border); color: var(--text); vertical-align: middle; }
.mgmt-table tr:hover td { background: var(--surface2); }
.mgmt-table .mgmt-select { padding: 5px 8px; border: 1px solid var(--border); border-radius: 6px; font: inherit; font-size: 12px; background: var(--surface); cursor: pointer; }
.mgmt-table .user-avatar-sm { width: 28px; height: 28px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 700; color: #fff; margin-right: 8px; }
.role-tag { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; }
.role-tag.admin { background: rgba(232,93,4,0.12); color: var(--orange); }
.role-tag.faculty { background: rgba(59,130,246,0.12); color: #2563EB; }
.role-tag.student { background: rgba(16,185,129,0.12); color: var(--green); }

.role-vis { display: none; }
.role-vis.show { display: block; }

@media (max-width: 700px) {
    .settings-card .form-row { grid-template-columns: 1fr; }
    .settings-card { padding: 18px 16px; }
}
</style>

<div class="admin-section-shell"><div class="admin-section-panel" style="padding:20px 24px 28px">

<div class="breadcrumb" style="margin-bottom:16px"><a href="/ims/index.php">Dashboard</a> <span class="sep">›</span> Settings</div>

<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:20px">
    <div>
        <h2 style="font-size:20px;font-weight:700;color:var(--navy);margin:0">Settings</h2>
        <p style="font-size:13px;color:var(--text-muted);margin:2px 0 0">Manage your account, preferences, and system configuration</p>
    </div>
    <div class="role-switcher">
        <i class="fa fa-shield-halved" style="color:var(--orange)"></i>
        <span>Testing as</span>
        <select id="roleSwitcher">
            <option value="admin" <?= $realRole === 'admin' ? 'selected' : '' ?>>Admin</option>
            <option value="student" <?= $realRole === 'student' ? 'selected' : '' ?>>Student</option>
        </select>
        <span class="role-badge <?= $realRole ?>" id="roleBadge"><?= $realRole ?></span>
    </div>
</div>

<!-- ── Profile ── -->
<div class="settings-card settings-section">
    <h3><i class="fa fa-user"></i> Profile</h3>
    <p class="card-desc">Manage your public profile information.</p>
    <div class="avatar-upload">
        <div class="avatar-preview">A</div>
        <div>
            <button class="upload-btn" onclick="document.getElementById('avatarInput').click()"><i class="fa fa-cloud-arrow-up"></i> Upload Photo</button>
            <input type="file" id="avatarInput" accept="image/*" style="display:none">
            <div class="upload-hint">JPG or PNG. Max 2MB.</div>
        </div>
    </div>
    <div class="form-group">
        <label>Full Name</label>
        <input class="form-input" type="text" value="Admin User" placeholder="Your full name" style="max-width:420px">
    </div>
    <div class="form-row" style="max-width:620px">
        <div class="form-group">
            <label>Email Address</label>
            <input class="form-input" type="email" value="admin@centexs.gov.my" placeholder="email@example.com">
        </div>
        <div class="form-group">
            <label>Pronouns</label>
            <select class="form-select">
                <option value="">Prefer not to say</option>
                <option>He / Him</option>
                <option>She / Her</option>
                <option>They / Them</option>
            </select>
        </div>
    </div>
    <div class="save-bar">
        <button class="btn-primary" onclick="showToast('Profile saved','success')">Save Changes</button>
        <button class="btn-outline">Reset</button>
    </div>
</div>

<!-- ── Security ── -->
<div class="settings-card settings-section">
    <h3><i class="fa fa-lock"></i> Security</h3>
    <p class="card-desc">Keep your account secure with a strong password and two-factor authentication.</p>
    <div style="margin-bottom:20px;padding-bottom:20px;border-bottom:1px solid var(--border)">
        <h4 style="font-size:13px;font-weight:700;color:var(--navy);margin-bottom:12px">Change Password</h4>
        <div class="form-group" style="max-width:360px">
            <label>Current Password</label>
            <input class="form-input" type="password" placeholder="Enter current password">
        </div>
        <div class="form-row" style="max-width:620px">
            <div class="form-group">
                <label>New Password</label>
                <input class="form-input" type="password" placeholder="Min. 6 characters">
            </div>
            <div class="form-group">
                <label>Confirm New Password</label>
                <input class="form-input" type="password" placeholder="Re-enter new password">
            </div>
        </div>
        <button class="btn-outline" onclick="showToast('Password updated','success')">Update Password</button>
    </div>
    <div class="toggle-wrap" style="max-width:520px">
        <div class="toggle-info">
            <div class="toggle-title">Two-Factor Authentication (2FA)</div>
            <div class="toggle-desc">Add an extra layer of security to your account</div>
        </div>
        <label class="toggle">
            <input type="checkbox" onchange="showToast(this.checked?'2FA enabled':'2FA disabled','success')">
            <span class="slider"></span>
        </label>
    </div>
</div>

<!-- ── Notifications ── -->
<div class="settings-card settings-section">
    <h3><i class="fa fa-bell"></i> Notifications</h3>
    <p class="card-desc">Choose which alerts you'd like to receive and through which channel.</p>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:16px">
        <div style="background:var(--surface2);border-radius:var(--radius);padding:4px 16px 10px">
            <h4 style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:var(--text-muted);padding-top:12px;margin-bottom:2px"><i class="fa fa-envelope" style="margin-right:4px"></i> Email</h4>
            <div class="toggle-wrap"><div class="toggle-info"><div class="toggle-title">System Alerts</div><div class="toggle-desc">Critical system notifications</div></div><label class="toggle"><input type="checkbox" checked><span class="slider"></span></label></div>
            <div class="toggle-wrap"><div class="toggle-info"><div class="toggle-title">Messages</div><div class="toggle-desc">Direct messages from users</div></div><label class="toggle"><input type="checkbox" checked><span class="slider"></span></label></div>
            <div class="toggle-wrap"><div class="toggle-info"><div class="toggle-title">Weekly Digest</div><div class="toggle-desc">Activity summary every Monday</div></div><label class="toggle"><input type="checkbox"><span class="slider"></span></label></div>
        </div>
        <div style="background:var(--surface2);border-radius:var(--radius);padding:4px 16px 10px">
            <h4 style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:var(--text-muted);padding-top:12px;margin-bottom:2px"><i class="fa fa-mobile" style="margin-right:4px"></i> SMS</h4>
            <div class="toggle-wrap"><div class="toggle-info"><div class="toggle-title">Security Alerts</div><div class="toggle-desc">Login attempts &amp; password changes</div></div><label class="toggle"><input type="checkbox" checked><span class="slider"></span></label></div>
            <div class="toggle-wrap"><div class="toggle-info"><div class="toggle-title">Registration Confirmation</div><div class="toggle-desc">Course registration confirmed</div></div><label class="toggle"><input type="checkbox"><span class="slider"></span></label></div>
        </div>
        <div style="background:var(--surface2);border-radius:var(--radius);padding:4px 16px 10px">
            <h4 style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:var(--text-muted);padding-top:12px;margin-bottom:2px"><i class="fa fa-browser" style="margin-right:4px"></i> Push</h4>
            <div class="toggle-wrap"><div class="toggle-info"><div class="toggle-title">Browser Notifications</div><div class="toggle-desc">Real-time on-platform alerts</div></div><label class="toggle"><input type="checkbox" checked><span class="slider"></span></label></div>
            <div class="toggle-wrap"><div class="toggle-info"><div class="toggle-title">Course Reminders</div><div class="toggle-desc">Upcoming class &amp; deadline alerts</div></div><label class="toggle"><input type="checkbox" checked><span class="slider"></span></label></div>
        </div>
    </div>
    <div class="save-bar"><button class="btn-primary" onclick="showToast('Notification preferences saved','success')">Save Preferences</button></div>
</div>

<!-- ── Appearance ── -->
<div class="settings-card settings-section">
    <h3><i class="fa fa-palette"></i> Appearance</h3>
    <p class="card-desc">Customise the look and feel of your dashboard.</p>
    <div class="form-group" style="max-width:360px">
        <label>Theme</label>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
            <label style="flex:1;min-width:100px;cursor:pointer;padding:12px 16px;border:2px solid var(--border);border-radius:var(--radius);text-align:center;transition:all 0.2s;background:var(--surface)" id="themeLight" onclick="setTheme('light')">
                <div style="font-size:22px;margin-bottom:6px"><i class="fa fa-sun"></i></div>
                <div style="font-size:12px;font-weight:600;color:var(--text)">Light</div>
            </label>
            <label style="flex:1;min-width:100px;cursor:pointer;padding:12px 16px;border:2px solid var(--border);border-radius:var(--radius);text-align:center;transition:all 0.2s;background:#1a1d27" id="themeDark" onclick="setTheme('dark')">
                <div style="font-size:22px;margin-bottom:6px;color:#e8edf5"><i class="fa fa-moon"></i></div>
                <div style="font-size:12px;font-weight:600;color:#e8edf5">Dark</div>
            </label>
            <label style="flex:1;min-width:100px;cursor:pointer;padding:12px 16px;border:2px solid var(--border);border-radius:var(--radius);text-align:center;transition:all 0.2s;background:var(--surface)" id="themeSystem" onclick="setTheme('system')">
                <div style="font-size:22px;margin-bottom:6px"><i class="fa fa-desktop"></i></div>
                <div style="font-size:12px;font-weight:600;color:var(--text)">System</div>
            </label>
        </div>
    </div>
    <div style="font-size:12px;color:var(--text-muted);margin-top:4px" id="themeStatus">Current: Light</div>
</div>

<!-- ── Student sections ── -->
<div id="studentSections" class="role-vis <?= $realRole === 'student' ? 'show' : '' ?>">

<div class="settings-card settings-section">
    <h3><i class="fa fa-graduation-cap"></i> Academic Preferences</h3>
    <p class="card-desc">Configure how your academic dashboard behaves.</p>
    <div class="form-group" style="max-width:320px">
        <label>Default Dashboard View</label>
        <select class="form-select">
            <option value="schedule">Current Schedule</option>
            <option value="progress">Degree Progress</option>
        </select>
    </div>
    <div class="save-bar"><button class="btn-primary" onclick="showToast('Academic preferences saved','success')">Save Preferences</button></div>
</div>

<div class="settings-card settings-section">
    <h3><i class="fa fa-eye-slash"></i> Privacy</h3>
    <p class="card-desc">Control what information is visible to other students and faculty.</p>
    <div style="max-width:480px">
        <div class="toggle-wrap"><div class="toggle-info"><div class="toggle-title">Show email in student directory</div><div class="toggle-desc">Allow others to see your email address</div></div><label class="toggle"><input type="checkbox"><span class="slider"></span></label></div>
        <div class="toggle-wrap"><div class="toggle-info"><div class="toggle-title">Show phone number in directory</div><div class="toggle-desc">Allow others to see your phone number</div></div><label class="toggle"><input type="checkbox"><span class="slider"></span></label></div>
    </div>
    <div class="save-bar"><button class="btn-primary" onclick="showToast('Privacy settings saved','success')">Save Preferences</button></div>
</div>

<div class="settings-card settings-section">
    <h3><i class="fa fa-calendar-plus"></i> Integrations</h3>
    <p class="card-desc">Sync your schedule with external calendar apps.</p>
    <div class="form-group" style="max-width:600px">
        <label>Calendar Sync URL</label>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
            <code class="api-key-display" style="flex:1;min-width:200px">https://ims.centexs.gov.my/ical/abc123def456</code>
            <button class="copy-btn" onclick="copyUrl(this)"><i class="fa fa-copy"></i> Copy</button>
        </div>
    </div>
    <p style="font-size:12px;color:var(--text-muted);margin-top:4px">Paste this URL into Google Calendar, Apple Calendar, or Outlook to see your course schedule automatically.</p>
</div>

</div>

<!-- ── Admin sections ── -->
<div id="adminSections" class="role-vis <?= $realRole === 'admin' ? 'show' : '' ?>">

<div class="settings-card settings-section">
    <h3><i class="fa fa-cogs"></i> System Configuration</h3>
    <p class="card-desc">Define academic terms and global system settings.</p>
    <h4 style="font-size:13px;font-weight:700;color:var(--navy);margin-bottom:12px">Current Academic Term</h4>
    <div class="form-row" style="max-width:420px">
        <div class="form-group">
            <label>Start Date</label>
            <input class="form-input" type="date" value="2026-01-15">
        </div>
        <div class="form-group">
            <label>End Date</label>
            <input class="form-input" type="date" value="2026-06-30">
        </div>
    </div>
    <div style="margin-top:20px;padding-top:18px;border-top:1px solid var(--border);max-width:520px">
        <div class="toggle-wrap">
            <div class="toggle-info">
                <div class="toggle-title" style="color:#EF4444">Maintenance Mode</div>
                <div class="toggle-desc">When enabled, only admins can access the platform.</div>
            </div>
            <label class="toggle">
                <input type="checkbox" onchange="document.getElementById('maintenanceAlert').style.display=this.checked?'flex':'none'">
                <span class="slider" style="background:#fca5a5"></span>
            </label>
        </div>
        <div class="alert-high" id="maintenanceAlert" style="display:none"><i class="fa fa-triangle-exclamation"></i> Maintenance mode is active. Regular users will be blocked.</div>
    </div>
    <div class="save-bar"><button class="btn-primary" onclick="showToast('System configuration saved','success')">Save Configuration</button></div>
</div>

<div class="settings-card settings-section">
    <h3><i class="fa fa-users-gear"></i> User Management</h3>
    <p class="card-desc">View and manage platform users and their roles.</p>
    <div style="overflow-x:auto">
    <table class="mgmt-table">
        <thead><tr><th>User</th><th>Email</th><th>Current Role</th><th>Change Role</th></tr></thead>
        <tbody>
            <tr><td><span class="user-avatar-sm" style="background:var(--orange)">A</span>Admin User</td><td>admin@centexs.gov.my</td><td><span class="role-tag admin">Admin</span></td><td><select class="mgmt-select" disabled><option selected>Admin</option></select></td></tr>
            <tr><td><span class="user-avatar-sm" style="background:#3B82F6">S</span>Sarah Johnson</td><td>sarah.j@example.com</td><td><span class="role-tag faculty">Faculty</span></td><td><select class="mgmt-select"><option>Student</option><option selected>Faculty</option><option>Admin</option></select></td></tr>
            <tr><td><span class="user-avatar-sm" style="background:var(--green)">M</span>Michael Chen</td><td>m.chen@example.com</td><td><span class="role-tag student">Student</span></td><td><select class="mgmt-select"><option selected>Student</option><option>Faculty</option><option>Admin</option></select></td></tr>
            <tr><td><span class="user-avatar-sm" style="background:#8B5CF6">E</span>Emily Rodriguez</td><td>emily.r@example.com</td><td><span class="role-tag student">Student</span></td><td><select class="mgmt-select"><option selected>Student</option><option>Faculty</option><option>Admin</option></select></td></tr>
            <tr><td><span class="user-avatar-sm" style="background:#F59E0B">D</span>David Kumar</td><td>d.kumar@example.com</td><td><span class="role-tag faculty">Faculty</span></td><td><select class="mgmt-select"><option>Student</option><option selected>Faculty</option><option>Admin</option></select></td></tr>
        </tbody>
    </table>
    </div>
    <div class="save-bar"><button class="btn-primary" onclick="showToast('User roles updated','success')">Save Changes</button></div>
</div>

<div class="settings-card settings-section">
    <h3><i class="fa fa-plug"></i> API &amp; Webhooks</h3>
    <p class="card-desc">Manage API integrations and external service connections.</p>
    <div class="form-group" style="max-width:600px">
        <label>LMS API Key</label>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
            <code class="api-key-display" style="flex:1;min-width:200px">sk_live_centexs_<?= substr(md5($uid.'secret'),0,16) ?></code>
            <button class="copy-btn" onclick="copyUrl(this)"><i class="fa fa-copy"></i> Copy</button>
        </div>
    </div>
    <div class="form-group">
        <label>API Status</label>
        <div style="display:flex;align-items:center;gap:12px;font-size:13px;color:var(--text)">
            <span><span class="status-dot connected"></span>Connected</span>
            <span style="color:var(--text-muted)">Last checked: <?= date('d M Y, H:i') ?></span>
        </div>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:8px">
        <button class="btn-primary" onclick="showToast('Connection test successful!','success')"><i class="fa fa-circle-nodes"></i> Test Connection</button>
        <button class="btn-danger"><i class="fa fa-rotate"></i> Regenerate Key</button>
    </div>
</div>

</div>

</div></div>

<script>
(function(){
    var role = '<?= $realRole ?>';
    var switcher = document.getElementById('roleSwitcher');
    var badge = document.getElementById('roleBadge');

    function applyRole(r) {
        role = r;
        badge.textContent = r;
        badge.className = 'role-badge ' + r;
        document.getElementById('studentSections').className = 'role-vis' + (r === 'student' ? ' show' : '');
        document.getElementById('adminSections').className = 'role-vis' + (r === 'admin' ? ' show' : '');
    }

    switcher.addEventListener('change', function() {
        applyRole(this.value);
        showToast('Switched to ' + this.options[this.selectedIndex].text + ' view', 'info');
    });
})();

function copyUrl(btn) {
    var code = btn.parentElement.querySelector('code');
    if (!code) return;
    var text = code.textContent;
    if (navigator.clipboard) {
        navigator.clipboard.writeText(text).then(function() {
            btn.classList.add('copied');
            btn.innerHTML = '<i class="fa fa-check"></i> Copied';
            setTimeout(function() {
                btn.classList.remove('copied');
                btn.innerHTML = '<i class="fa fa-copy"></i> Copy';
            }, 2000);
        });
    }
}

var toastContainer = document.getElementById('toast-container') || (function(){
    var c = document.createElement('div');
    c.id = 'toast-container';
    c.style.cssText = 'position:fixed;bottom:20px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:8px';
    document.body.appendChild(c);
    return c;
})();

function showToast(msg, type) {
    var t = document.createElement('div');
    t.className = 'toast ' + type;
    var i = document.createElement('i');
    i.className = 'fa fa-' + (type === 'success' ? 'circle-check' : 'circle-info');
    t.appendChild(i);
    t.appendChild(document.createTextNode(' ' + msg));
    toastContainer.appendChild(t);
    setTimeout(function(){ t.remove(); }, 3000);
}

function setTheme(theme) {
    var root = document.documentElement;
    if (theme === 'dark') {
        root.setAttribute('data-theme', 'dark');
    } else if (theme === 'system') {
        root.removeAttribute('data-theme');
        if (window.matchMedia('(prefers-color-scheme:dark)').matches) {
            root.setAttribute('data-theme', 'dark');
        }
    } else {
        root.removeAttribute('data-theme');
    }
    localStorage.setItem('ims_theme', theme);

    // highlight the selected card
    ['themeLight','themeDark','themeSystem'].forEach(function(id) {
        document.getElementById(id).style.borderColor = 'var(--border)';
    });
    var el = document.getElementById('theme' + theme.charAt(0).toUpperCase() + theme.slice(1));
    if (el) el.style.borderColor = 'var(--orange)';

    var names = { light:'Light', dark:'Dark', system:'System Default' };
    document.getElementById('themeStatus').textContent = 'Current: ' + (names[theme] || theme);
    showToast('Theme set to ' + (names[theme] || theme), 'success');
}

// init theme picker highlight on load
(function(){
    var saved = localStorage.getItem('ims_theme') || 'light';
    var el = document.getElementById('theme' + saved.charAt(0).toUpperCase() + saved.slice(1));
    if (el) el.style.borderColor = 'var(--orange)';
    var names = { light:'Light', dark:'Dark', system:'System Default' };
    document.getElementById('themeStatus').textContent = 'Current: ' + (names[saved] || saved);

    // listen for system changes
    window.matchMedia('(prefers-color-scheme:dark)').addEventListener('change', function() {
        if (localStorage.getItem('ims_theme') === 'system') {
            if (this.matches) {
                document.documentElement.setAttribute('data-theme', 'dark');
            } else {
                document.documentElement.removeAttribute('data-theme');
            }
        }
    });
})();
</script>

<?php require_once IMS_ROOT . '/includes/footer.php'; ?>
