<?php
define('IMS_ROOT', dirname(__DIR__));
require_once IMS_ROOT . '/includes/security.php';
secureSessionStart();
$pageTitle = 'My Profile';
require_once IMS_ROOT . '/includes/auth.php';
requireAdmin();
require_once IMS_ROOT . '/includes/db.php';

$db = getDB();
$uid = currentUserId();
$stmt = $db->prepare("SELECT * FROM users WHERE id=?");
$stmt->execute([$uid]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        csrfValidate();
        $email = trim($_POST['email'] ?? '');
        $display = trim($_POST['display_name'] ?? '');
        $db->prepare("UPDATE users SET email=?, display_name=? WHERE id=?")->execute([$email, $display, $uid]);
        $_SESSION['display_name'] = $display;
        logActivity('UPDATE_PROFILE', 'users', $uid, 'Profile updated');
        setFlash('success', 'Profile updated successfully.');
        header('Location: profile.php'); exit;
    }

    if ($action === 'change_password') {
        csrfValidate();
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (!password_verify($current, $user['password_hash'])) {
            setFlash('error', 'Current password is incorrect.');
        } elseif (strlen($new) < 6) {
            setFlash('error', 'New password must be at least 6 characters.');
        } elseif ($new !== $confirm) {
            setFlash('error', 'Passwords do not match.');
        } else {
            $db->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
            logActivity('CHANGE_PASSWORD', 'users', $uid, 'Password changed');
            setFlash('success', 'Password changed successfully.');
        }
        header('Location: profile.php'); exit;
    }
}

$stmt = $db->prepare("SELECT * FROM users WHERE id=?");
$stmt->execute([$uid]);
$user = $stmt->fetch();
require_once IMS_ROOT . '/includes/header.php';
?>

<div class="admin-section-shell"><div class="admin-section-panel" style="padding:24px 32px 32px">

<div class="breadcrumb" style="margin-bottom:20px"><a href="/ims/index.php">Dashboard</a> <span class="sep">›</span> My Profile</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px">
    <div style="background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-lg);padding:24px">
        <h3 style="font-size:15px;font-weight:700;color:var(--navy);margin-bottom:16px;display:flex;align-items:center;gap:8px"><i class="fa fa-user" style="color:var(--orange)"></i> Profile Information</h3>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="update_profile">
            <div style="display:grid;gap:14px">
                <div>
                    <label style="display:block;font-size:12px;font-weight:600;color:var(--text-muted);margin-bottom:4px">Username</label>
                    <input type="text" value="<?= htmlspecialchars($user['username']) ?>" disabled style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:var(--radius);font:inherit;font-size:13px;background:var(--surface2);color:var(--text-muted)">
                </div>
                <div>
                    <label style="display:block;font-size:12px;font-weight:600;color:var(--text-muted);margin-bottom:4px">Display Name</label>
                    <input type="text" name="display_name" value="<?= htmlspecialchars($user['display_name'] ?? '') ?>" required style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:var(--radius);font:inherit;font-size:13px;background:var(--surface);color:var(--text);transition:border-color 0.2s" onfocus="this.style.borderColor='var(--orange)'" onblur="this.style.borderColor='var(--border)'">
                </div>
                <div>
                    <label style="display:block;font-size:12px;font-weight:600;color:var(--text-muted);margin-bottom:4px">Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:var(--radius);font:inherit;font-size:13px;background:var(--surface);color:var(--text);transition:border-color 0.2s" onfocus="this.style.borderColor='var(--orange)'" onblur="this.style.borderColor='var(--border)'">
                </div>
                <div>
                    <label style="display:block;font-size:12px;font-weight:600;color:var(--text-muted);margin-bottom:4px">Role</label>
                    <input type="text" value="<?= htmlspecialchars($user['role']) ?>" disabled style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:var(--radius);font:inherit;font-size:13px;background:var(--surface2);color:var(--text-muted)">
                </div>
            </div>
            <button type="submit" style="margin-top:18px;padding:10px 20px;border-radius:var(--radius);background:var(--orange);color:#fff;border:0;font-weight:600;font-size:13px;cursor:pointer;transition:all 0.2s" onmouseover="this.style.background='var(--orange-light)'" onmouseout="this.style.background='var(--orange)'">Save Changes</button>
        </form>
    </div>

    <div style="background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-lg);padding:24px">
        <h3 style="font-size:15px;font-weight:700;color:var(--navy);margin-bottom:16px;display:flex;align-items:center;gap:8px"><i class="fa fa-lock" style="color:var(--orange)"></i> Change Password</h3>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="change_password">
            <div style="display:grid;gap:14px">
                <div>
                    <label style="display:block;font-size:12px;font-weight:600;color:var(--text-muted);margin-bottom:4px">Current Password</label>
                    <input type="password" name="current_password" required style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:var(--radius);font:inherit;font-size:13px;background:var(--surface);color:var(--text);transition:border-color 0.2s" onfocus="this.style.borderColor='var(--orange)'" onblur="this.style.borderColor='var(--border)'">
                </div>
                <div>
                    <label style="display:block;font-size:12px;font-weight:600;color:var(--text-muted);margin-bottom:4px">New Password</label>
                    <input type="password" name="new_password" required minlength="6" style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:var(--radius);font:inherit;font-size:13px;background:var(--surface);color:var(--text);transition:border-color 0.2s" onfocus="this.style.borderColor='var(--orange)'" onblur="this.style.borderColor='var(--border)'">
                </div>
                <div>
                    <label style="display:block;font-size:12px;font-weight:600;color:var(--text-muted);margin-bottom:4px">Confirm New Password</label>
                    <input type="password" name="confirm_password" required minlength="6" style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:var(--radius);font:inherit;font-size:13px;background:var(--surface);color:var(--text);transition:border-color 0.2s" onfocus="this.style.borderColor='var(--orange)'" onblur="this.style.borderColor='var(--border)'">
                </div>
            </div>
            <button type="submit" style="margin-top:18px;padding:10px 20px;border-radius:var(--radius);background:#1A1F3C;color:#fff;border:0;font-weight:600;font-size:13px;cursor:pointer;transition:all 0.2s" onmouseover="this.style.background='#252B4A'" onmouseout="this.style.background='#1A1F3C'">Update Password</button>
        </form>
    </div>
</div>

</div></div>
<?php require_once IMS_ROOT . '/includes/footer.php'; ?>
