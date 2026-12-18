<?php
define('IMS_ROOT', dirname(__DIR__));
require_once IMS_ROOT . '/includes/security.php';
secureSessionStart();
$pageTitle = 'Settings';
require_once IMS_ROOT . '/includes/auth.php';
requireParticipant();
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

require_once IMS_ROOT . '/includes/portal_header.php';
?>

<style>
.settings-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 22px 26px;
    margin-bottom: 18px;
}
.settings-card:last-child { margin-bottom: 0; }
.settings-card h3 {
    font-size: 15px; font-weight: 700; color: var(--navy);
    margin-bottom: 2px; display: flex; align-items: center; gap: 8px;
}
.settings-card h3 i { color: var(--orange); }
.settings-card .card-desc { font-size: 13px; color: var(--text-muted); margin-bottom: 16px; }
.settings-card .form-group { margin-bottom: 14px; }
.settings-card .form-group label {
    display: block; font-size: 12px; font-weight: 600;
    color: var(--text-muted); margin-bottom: 5px;
}
.settings-card .form-group .form-input {
    width: 100%; padding: 10px 12px; border: 1px solid var(--border);
    border-radius: var(--radius); font: inherit; font-size: 13px;
    transition: border-color 0.2s; background: var(--surface); box-sizing: border-box;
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
.toggle input:checked + .slider { background: var(--orange); }
[data-theme="dark"] .toggle .slider { background: #4b5563; }
[data-theme="dark"] .toggle input:checked + .slider { background: var(--orange); }
.toggle input:checked + .slider::before { transform: translateX(18px); }

.btn-primary { padding: 10px 24px; border-radius: var(--radius); background: var(--orange); color: #fff; border: 0; font-weight: 600; font-size: 13px; cursor: pointer; transition: all 0.2s; }
.btn-primary:hover { background: var(--orange-light); box-shadow: 0 4px 12px rgba(232,93,4,0.25); }
.save-bar { display: flex; align-items: center; gap: 12px; margin-top: 16px; }

@media (max-width: 700px) {
    .settings-card { padding: 16px 14px; }
    .settings-card .form-row { grid-template-columns: 1fr; }
}
</style>

<div class="portal-section-shell"><div class="portal-section-panel" style="padding:20px 24px 28px">

<div style="margin-bottom:18px">
    <h2 style="font-size:20px;font-weight:700;color:var(--navy);margin:0">Settings</h2>
    <p style="font-size:13px;color:var(--text-muted);margin:2px 0 0">Manage your preferences</p>
</div>

<div class="settings-card">
    <h3><i class="fa fa-user"></i> Profile</h3>
    <p class="card-desc">Manage your display information.</p>
    <div class="form-group" style="max-width:420px">
        <label>Display Name</label>
        <input class="form-input" type="text" value="<?= htmlspecialchars($_SESSION['display_name'] ?? '') ?>" placeholder="Your display name">
    </div>
    <div class="form-row" style="max-width:620px">
        <div class="form-group">
            <label>Username</label>
            <input class="form-input" type="text" value="<?= htmlspecialchars($_SESSION['username'] ?? '') ?>" disabled>
        </div>
        <div class="form-group">
            <label>Email</label>
            <input class="form-input" type="email" value="participant@example.com" placeholder="email@example.com">
        </div>
    </div>
    <div class="save-bar"><button class="btn-primary" onclick="showToast('Profile saved','success')">Save Changes</button></div>
</div>

<div class="settings-card">
    <h3><i class="fa fa-bell"></i> Notifications</h3>
    <p class="card-desc">Choose which alerts you'd like to receive.</p>
    <div style="max-width:480px">
        <div class="toggle-wrap"><div class="toggle-info"><div class="toggle-title">Email Notifications</div><div class="toggle-desc">Receive email alerts for account activity</div></div><label class="toggle"><input type="checkbox" checked><span class="slider"></span></label></div>
        <div class="toggle-wrap"><div class="toggle-info"><div class="toggle-title">Course Updates</div><div class="toggle-desc">Get notified when your course schedule changes</div></div><label class="toggle"><input type="checkbox" checked><span class="slider"></span></label></div>
        <div class="toggle-wrap"><div class="toggle-info"><div class="toggle-title">Certificate Alerts</div><div class="toggle-desc">Notify me when a new certificate is issued</div></div><label class="toggle"><input type="checkbox" checked><span class="slider"></span></label></div>
    </div>
    <div class="save-bar"><button class="btn-primary" onclick="showToast('Notification preferences saved','success')">Save Preferences</button></div>
</div>

<div class="settings-card">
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

<div class="settings-card">
    <h3><i class="fa fa-eye-slash"></i> Privacy</h3>
    <p class="card-desc">Control your visibility on the platform.</p>
    <div style="max-width:480px">
        <div class="toggle-wrap"><div class="toggle-info"><div class="toggle-title">Show email in student directory</div><div class="toggle-desc">Allow others to see your email</div></div><label class="toggle"><input type="checkbox"><span class="slider"></span></label></div>
        <div class="toggle-wrap"><div class="toggle-info"><div class="toggle-title">Show phone number in directory</div><div class="toggle-desc">Allow others to see your phone number</div></div><label class="toggle"><input type="checkbox"><span class="slider"></span></label></div>
    </div>
    <div class="save-bar"><button class="btn-primary" onclick="showToast('Privacy settings saved','success')">Save Preferences</button></div>
</div>

</div></div>

<script>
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

    ['themeLight','themeDark','themeSystem'].forEach(function(id) {
        document.getElementById(id).style.borderColor = 'var(--border)';
    });
    var el = document.getElementById('theme' + theme.charAt(0).toUpperCase() + theme.slice(1));
    if (el) el.style.borderColor = 'var(--orange)';

    var names = { light:'Light', dark:'Dark', system:'System Default' };
    document.getElementById('themeStatus').textContent = 'Current: ' + (names[theme] || theme);
    showToast('Theme set to ' + (names[theme] || theme), 'success');
}

(function(){
    var saved = localStorage.getItem('ims_theme') || 'light';
    var el = document.getElementById('theme' + saved.charAt(0).toUpperCase() + saved.slice(1));
    if (el) el.style.borderColor = 'var(--orange)';
    var names = { light:'Light', dark:'Dark', system:'System Default' };
    document.getElementById('themeStatus').textContent = 'Current: ' + (names[saved] || saved);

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
