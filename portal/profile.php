<?php
define('IMS_ROOT', dirname(__DIR__));
require_once IMS_ROOT . '/includes/security.php';
secureSessionStart();
$pageTitle = 'My Profile';
require_once IMS_ROOT . '/includes/auth.php';
requireParticipant();
require_once IMS_ROOT . '/includes/db.php';

$db = getDB();
$pid = currentParticipantId();
$uid = currentUserId();
$participant = $db->prepare("SELECT * FROM participants WHERE id=?");
$participant->execute([$pid]);
$participant = $participant->fetch();

$userStmt = $db->prepare("SELECT * FROM users WHERE id=?");
$userStmt->execute([$uid]);
$user = $userStmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        csrfValidate();
        $data = [
            ':name'   => trim($_POST['full_name'] ?? ''),
            ':email'  => trim($_POST['email'] ?? ''),
            ':phone'  => trim($_POST['phone'] ?? ''),
            ':org'    => trim($_POST['organization'] ?? ''),
            ':desig'  => trim($_POST['designation'] ?? ''),
            ':sector' => validateEnum($_POST['sector'] ?? '', ['Government','Private','GLC','NGO','Individual'], 'Government'),
            ':dist'   => trim($_POST['district'] ?? ''),
            ':state'  => trim($_POST['state'] ?? 'Sarawak'),
            ':id'     => $pid,
        ];
        $db->prepare("UPDATE participants SET full_name=:name,email=:email,phone=:phone,organization=:org,designation=:desig,sector=:sector,district=:dist,state=:state WHERE id=:id")->execute($data);
        $_SESSION['display_name'] = $data[':name'];
        logActivity('UPDATE_PROFILE', 'participants', $pid, 'Profile updated');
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

$participant = $db->prepare("SELECT * FROM participants WHERE id=?");
$participant->execute([$pid]);
$participant = $participant->fetch();

require_once IMS_ROOT . '/includes/portal_header.php';
?>

<div class="portal-section-shell"><div class="portal-section-panel" style="padding:24px 32px 32px">

<div style="margin-bottom:20px">
    <h2 style="font-size:18px;font-weight:700;color:var(--navy)">My Profile</h2>
    <p style="font-size:13px;color:var(--text-muted);margin-top:4px">Manage your personal information and account settings</p>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px">
    <div style="background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-lg);padding:24px">
        <h3 style="font-size:15px;font-weight:700;color:var(--navy);margin-bottom:16px;display:flex;align-items:center;gap:8px"><i class="fa fa-user" style="color:var(--orange)"></i> Personal Information</h3>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="update_profile">
            <div style="display:grid;gap:14px">
                <div>
                    <label style="display:block;font-size:12px;font-weight:600;color:var(--text-muted);margin-bottom:4px">IC Number</label>
                    <input type="text" value="<?= htmlspecialchars($participant['ic_no']) ?>" disabled style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:var(--radius);font:inherit;font-size:13px;background:var(--surface2);color:var(--text-muted)">
                </div>
                <div>
                    <label style="display:block;font-size:12px;font-weight:600;color:var(--text-muted);margin-bottom:4px">Full Name</label>
                    <input type="text" name="full_name" value="<?= htmlspecialchars($participant['full_name']) ?>" required style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:var(--radius);font:inherit;font-size:13px;background:var(--surface);color:var(--text);transition:border-color 0.2s" onfocus="this.style.borderColor='var(--orange)'" onblur="this.style.borderColor='var(--border)'">
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                    <div>
                        <label style="display:block;font-size:12px;font-weight:600;color:var(--text-muted);margin-bottom:4px">Email</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($participant['email'] ?? '') ?>" style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:var(--radius);font:inherit;font-size:13px;background:var(--surface);color:var(--text);transition:border-color 0.2s" onfocus="this.style.borderColor='var(--orange)'" onblur="this.style.borderColor='var(--border)'">
                    </div>
                    <div>
                        <label style="display:block;font-size:12px;font-weight:600;color:var(--text-muted);margin-bottom:4px">Phone</label>
                        <input type="text" name="phone" value="<?= htmlspecialchars($participant['phone'] ?? '') ?>" style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:var(--radius);font:inherit;font-size:13px;background:var(--surface);color:var(--text);transition:border-color 0.2s" onfocus="this.style.borderColor='var(--orange)'" onblur="this.style.borderColor='var(--border)'">
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                    <div>
                        <label style="display:block;font-size:12px;font-weight:600;color:var(--text-muted);margin-bottom:4px">Organization</label>
                        <input type="text" name="organization" value="<?= htmlspecialchars($participant['organization'] ?? '') ?>" style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:var(--radius);font:inherit;font-size:13px;background:var(--surface);color:var(--text);transition:border-color 0.2s" onfocus="this.style.borderColor='var(--orange)'" onblur="this.style.borderColor='var(--border)'">
                    </div>
                    <div>
                        <label style="display:block;font-size:12px;font-weight:600;color:var(--text-muted);margin-bottom:4px">Designation</label>
                        <input type="text" name="designation" value="<?= htmlspecialchars($participant['designation'] ?? '') ?>" style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:var(--radius);font:inherit;font-size:13px;background:var(--surface);color:var(--text);transition:border-color 0.2s" onfocus="this.style.borderColor='var(--orange)'" onblur="this.style.borderColor='var(--border)'">
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px">
                    <div>
                        <label style="display:block;font-size:12px;font-weight:600;color:var(--text-muted);margin-bottom:4px">Sector</label>
                        <select name="sector" style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:var(--radius);font:inherit;font-size:13px;background:var(--surface);transition:border-color 0.2s" onfocus="this.style.borderColor='var(--orange)'" onblur="this.style.borderColor='var(--border)'">
                            <?php foreach (['Government','Private','GLC','NGO','Individual'] as $s): ?>
                            <option value="<?= $s ?>" <?= ($participant['sector']??'')===$s?'selected':'' ?>><?= $s ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label style="display:block;font-size:12px;font-weight:600;color:var(--text-muted);margin-bottom:4px">District</label>
                        <input type="text" name="district" value="<?= htmlspecialchars($participant['district'] ?? '') ?>" style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:var(--radius);font:inherit;font-size:13px;background:var(--surface);color:var(--text);transition:border-color 0.2s" onfocus="this.style.borderColor='var(--orange)'" onblur="this.style.borderColor='var(--border)'">
                    </div>
                    <div>
                        <label style="display:block;font-size:12px;font-weight:600;color:var(--text-muted);margin-bottom:4px">State</label>
                        <input type="text" name="state" value="<?= htmlspecialchars($participant['state'] ?? 'Sarawak') ?>" style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:var(--radius);font:inherit;font-size:13px;background:var(--surface);color:var(--text);transition:border-color 0.2s" onfocus="this.style.borderColor='var(--orange)'" onblur="this.style.borderColor='var(--border)'">
                    </div>
                </div>
            </div>
            <button type="submit" style="margin-top:18px;padding:10px 20px;border-radius:var(--radius);background:var(--orange);color:#fff;border:0;font-weight:600;font-size:13px;cursor:pointer;transition:all 0.2s" onmouseover="this.style.background='var(--orange-light)'" onmouseout="this.style.background='var(--orange)'">Save Changes</button>
        </form>
    </div>

    <div>
        <div style="background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-lg);padding:24px;margin-bottom:20px">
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

        <div style="background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-lg);padding:24px">
            <h3 style="font-size:15px;font-weight:700;color:var(--navy);margin-bottom:16px;display:flex;align-items:center;gap:8px"><i class="fa fa-info-circle" style="color:var(--orange)"></i> Account Info</h3>
            <div style="display:grid;gap:10px;font-size:13px">
                <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border)">
                    <span style="color:var(--text-muted)">Username</span>
                    <span style="font-weight:600;color:var(--navy)"><?= htmlspecialchars($user['username']) ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border)">
                    <span style="color:var(--text-muted)">Role</span>
                    <span style="font-weight:600;color:var(--navy)"><?= htmlspecialchars($user['role']) ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border)">
                    <span style="color:var(--text-muted)">Member Since</span>
                    <span style="font-weight:600;color:var(--navy)"><?= date('d M Y', strtotime($user['created_at'])) ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;padding:8px 0">
                    <span style="color:var(--text-muted)">Account Status</span>
                    <span style="font-weight:600;color:var(--green)"><?= $user['is_active'] ? 'Active' : 'Inactive' ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

</div></div>
<?php require_once IMS_ROOT . '/includes/footer.php'; ?>
