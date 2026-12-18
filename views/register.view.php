<!DOCTYPE html>
<?php
/**
 * @var string $error
 * @var bool $success
 */
?>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account — CENTEXS ITOP IMS</title>
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Corporate Professional Design System -->
    <link rel="stylesheet" href="/ims/public/assets/css/corporate.css">
    <style>
        body {
            display: flex;
            align-items: flex-start;
            justify-content: center;
            min-height: 100vh;
            background: var(--background);
            padding: 40px 20px;
        }
        .register-wrapper {
            width: 100%;
            max-width: 600px;
        }
        .register-header {
            text-align: center;
            margin-bottom: 32px;
        }
        .register-logo {
            width: 70px;
            height: auto;
            margin-bottom: 12px;
        }
        .register-title {
            font-size: 24px;
            font-weight: 700;
            color: var(--navy);
            letter-spacing: -0.5px;
        }
        .register-subtitle {
            font-size: 14px;
            color: var(--text-secondary);
            margin-top: 4px;
        }
        .register-card {
            padding: 40px;
        }
        .section-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--primary);
            border-bottom: 1.5px solid var(--border);
            padding-bottom: 6px;
            margin: 24px 0 16px;
        }
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        .form-group.full {
            grid-column: 1 / -1;
        }
        .req {
            color: var(--danger);
            margin-left: 2px;
        }
        .hint {
            display: block;
            font-size: 11px;
            color: var(--text-muted);
            margin-top: 4px;
        }
        .footer-links {
            text-align: center;
            margin-top: 24px;
            font-size: 13px;
        }

        /* Registration Success */
        .alert-success {
            text-align: center;
            padding: 12px 16px 8px;
            background: transparent;
            border: none;
        }
        .alert-success > i {
            width: 48px;
            height: 48px;
            margin: 0 auto 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #ECFDF5;
            color: var(--success);
            font-size: 22px;
        }
        .alert-success h3 {
            font-size: 20px;
            margin-bottom: 8px;
            color: var(--navy);
        }
        .alert-success p {
            max-width: 400px;
            margin: 0 auto;
            font-size: 14px;
            line-height: 1.6;
            color: var(--text-secondary);
        }
        .alert-success .btn {
            margin-top: 22px;
        }

        /* Scroll-reveal */
        .reveal-y { opacity:0; transform:translateY(36px); transition: all 0.75s cubic-bezier(.25,.46,.45,.94); }
        .reveal-y.revealed { opacity:1; transform:translateY(0); }
        .delay-1 { transition-delay: 0.15s; }
        .delay-2 { transition-delay: 0.3s; }
        .delay-3 { transition-delay: 0.45s; }
    </style>
</head>
<body>

<div class="register-wrapper">
    <div class="register-header reveal-y">
        <img src="/ims/public/assets/logo.png" alt="CENTEXS Logo" class="register-logo">
        <div class="register-title">CENTEXS ITOP</div>
        <div class="register-subtitle">Create your participant account</div>
    </div>

    <?php if ($success): ?>
    <div class="card register-card reveal-y">
        <div class="alert-success">
            <i class="fa fa-check"></i>
            <h3>Registration Successful</h3>
            <p>Your participant account has been created. You can now sign in using your registered username and password.</p>
            <a href="/ims/login.php" class="btn btn-primary">
                Continue to Sign In
                <i class="fa fa-arrow-right"></i>
            </a>
        </div>
    </div>
    <?php else: ?>
    
    <div class="card register-card reveal-y delay-1">
        <h2 style="font-size:18px; margin-bottom: 4px;">Participant Registration</h2>
        <p style="font-size: 13px; margin-bottom: 24px;">Please fill in your details accurately to register for ITOP courses.</p>

        <?php if (!empty($error)): ?>
        <div class="alert alert-danger">
            <i class="fa fa-circle-exclamation"></i>
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST">
            <?= csrfField() ?>
            
            <div class="section-label">Personal Information</div>
            <div class="form-grid">
                <div class="form-group full">
                    <label class="form-label">Full Name (as per IC)<span class="req">*</span></label>
                    <input type="text" name="full_name" class="form-control" placeholder="e.g. AHMAD BIN AHMAD" required maxlength="120" value="<?= htmlspecialchars($_POST['full_name']??'') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">IC No. (MyKad)<span class="req">*</span></label>
                    <input type="text" name="ic_no" class="form-control" placeholder="901201-13-1234" required pattern="\d{6}-\d{2}-\d{4}" value="<?= htmlspecialchars($_POST['ic_no']??'') ?>">
                    <span class="hint">Format: YYMMDD-SS-NNNN</span>
                </div>
                <div class="form-group">
                    <label class="form-label">Email Address<span class="req">*</span></label>
                    <input type="email" name="email" class="form-control" placeholder="email@example.com" required value="<?= htmlspecialchars($_POST['email']??'') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Phone Number</label>
                    <input type="text" name="phone" class="form-control" placeholder="01X-XXXXXXXX" value="<?= htmlspecialchars($_POST['phone']??'') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Sector</label>
                    <select name="sector" class="form-control" style="appearance: auto;">
                        <?php foreach (['Government','Private','GLC','NGO','Individual'] as $s): ?>
                        <option <?= ($_POST['sector']??'')===$s?'selected':'' ?>><?= htmlspecialchars($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="section-label">Organisation</div>
            <div class="form-grid">
                <div class="form-group full">
                    <label class="form-label">Organisation / Agency</label>
                    <input type="text" name="organization" class="form-control" placeholder="e.g. JKE Sarawak" value="<?= htmlspecialchars($_POST['organization']??'') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Designation</label>
                    <input type="text" name="designation" class="form-control" placeholder="e.g. Engineer" value="<?= htmlspecialchars($_POST['designation']??'') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">District</label>
                    <select name="district" class="form-control" style="appearance: auto;">
                        <option value="">— Select —</option>
                        <?php foreach (['Kuching','Samarahan','Sri Aman','Betong','Sarikei','Sibu','Mukah','Kapit','Bintulu','Miri','Limbang','Lawas'] as $d): ?>
                        <option value="<?=htmlspecialchars($d)?>" <?= ($_POST['district']??'')===$d?'selected':'' ?>><?= htmlspecialchars($d) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="section-label">Login Credentials</div>
            <div class="form-grid" style="margin-bottom: 8px;">
                <div class="form-group full">
                    <label class="form-label">Username<span class="req">*</span></label>
                    <input type="text" name="username" class="form-control" placeholder="Choose a unique username" required pattern="[a-zA-Z0-9_]{4,30}" value="<?= htmlspecialchars($_POST['username']??'') ?>">
                    <span class="hint">4–30 characters, letters/numbers/underscore only</span>
                </div>
                <div class="form-group">
                    <label class="form-label">Password<span class="req">*</span></label>
                    <div class="input-with-icon">
                        <input type="password" name="password" id="pw1" class="form-control" style="padding-left:16px;" placeholder="Min 8 characters" required>
                        <button type="button" class="input-action" onclick="tog('pw1', this.children[0])">
                            <i class="fa fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Confirm Password<span class="req">*</span></label>
                    <div class="input-with-icon">
                        <input type="password" name="confirm_password" id="pw2" class="form-control" style="padding-left:16px;" placeholder="Repeat password" required>
                        <button type="button" class="input-action" onclick="tog('pw2', this.children[0])">
                            <i class="fa fa-eye"></i>
                        </button>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block mt-4">
                <i class="fa fa-user-plus"></i> Create Account
            </button>
        </form>
    </div>
    
    <div class="footer-links reveal-y delay-2">
        <span class="text-muted">Already have an account?</span> 
        <a href="/ims/login.php" style="font-weight: 600;">Sign In</a>
    </div>
    
    <?php endif; ?>
</div>

<script>
function tog(id, ico) {
    const el = document.getElementById(id);
    if (el.type === 'password') {
        el.type = 'text';
        ico.className = 'fa fa-eye-slash';
    } else {
        el.type = 'password';
        ico.className = 'fa fa-eye';
    }
}

// Scroll-reveal
var revealObserver = new IntersectionObserver(function(entries) {
    entries.forEach(function(e) {
        if (e.isIntersecting) {
            e.target.classList.add('revealed');
            revealObserver.unobserve(e.target);
        }
    });
}, { threshold: 0.2 });
document.querySelectorAll('.reveal-y, .reveal-scale, .reveal-left, .reveal-right').forEach(function(el) {
    revealObserver.observe(el);
});
</script>
</body>
</html>