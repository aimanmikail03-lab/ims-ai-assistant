<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — CENTEXS ITOP IMS</title>
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Corporate Professional Design System -->
    <link rel="stylesheet" href="/ims/public/assets/css/corporate.css">
    <style>
        /* Login Specific Layout */
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background: linear-gradient(rgba(26, 31, 60, 0.75), rgba(26, 31, 60, 0.9)), url('/ims/public/assets/login-bg.jpg') center/cover no-repeat;
            padding: 20px;
        }
        .login-wrapper {
            width: 100%;
            max-width: 440px;
        }
        .login-header {
            text-align: center;
            margin-bottom: 32px;
        }
        .login-logo {
            width: 80px;
            height: auto;
            margin-bottom: 16px;
            filter: drop-shadow(0 4px 6px rgba(0,0,0,0.3));
        }
        .login-title {
            font-size: 24px;
            font-weight: 700;
            color: #ffffff;
            letter-spacing: -0.5px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.5);
        }
        .login-subtitle {
            font-size: 14px;
            color: rgba(255,255,255,0.85);
            margin-top: 4px;
            text-shadow: 0 1px 2px rgba(0,0,0,0.5);
        }
        .login-card {
            padding: 40px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
            border: none;
        }
        .divider {
            display: flex;
            align-items: center;
            text-align: center;
            margin: 24px 0;
            color: var(--text-muted);
            font-size: 13px;
        }
        .divider::before, .divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid var(--border);
        }
        .divider:not(:empty)::before {
            margin-right: .5em;
        }
        .divider:not(:empty)::after {
            margin-left: .5em;
        }
        .footer-text {
            text-align: center;
            margin-top: 32px;
            font-size: 12px;
            color: rgba(255,255,255,0.6);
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

<div class="login-wrapper">
    <div class="login-header reveal-y">
        <img src="/ims/public/assets/logo.png" alt="CENTEXS Logo" class="login-logo">
        <div class="login-title">CENTEXS ITOP</div>
        <div class="login-subtitle">Industry Technology Outreach Programme</div>
    </div>

    <div class="card login-card reveal-y delay-1">
        <h2 style="font-size:18px; margin-bottom: 24px;">Sign In to your account</h2>
        
        <?php if (!empty($error)): ?>
        <div class="alert alert-danger">
            <i class="fa fa-circle-exclamation"></i>
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST">
            <?= csrfField() ?>
            <input type="hidden" name="next" value="<?= htmlspecialchars($next ?? '') ?>">
            
            <div class="form-group">
                <label class="form-label">Username</label>
                <div class="input-with-icon">
                    <i class="fa fa-user"></i>
                    <input type="text" name="username" class="form-control" placeholder="Enter your username" required autofocus value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Password</label>
                <div class="input-with-icon">
                    <i class="fa fa-lock"></i>
                    <input type="password" name="password" id="pw" class="form-control" placeholder="Enter your password" required>
                    <button type="button" class="input-action" onclick="togglePw()">
                        <i class="fa fa-eye" id="pwIcon"></i>
                    </button>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary btn-block" style="margin-top: 8px;">
                <i class="fa fa-right-to-bracket"></i> Sign In
            </button>
        </form>

        <div class="divider">or</div>
        
        <div class="text-center fs-sm">
            <span class="text-muted">New participant?</span> 
            <a href="/ims/public/register.php" style="font-weight: 600;">Create an account</a>
        </div>
        <div class="text-center fs-sm mt-4">
            <a href="/ims/public/courses.php">Browse courses without login →</a>
        </div>
    </div>

    <div class="footer-text reveal-y delay-2">
        &copy; <?= date('Y') ?> CENTEXS. All rights reserved.
    </div>
</div>

<script>
function togglePw() {
    const pw = document.getElementById('pw');
    const icon = document.getElementById('pwIcon');
    if (pw.type === 'password') {
        pw.type = 'text';
        icon.className = 'fa fa-eye-slash';
    } else {
        pw.type = 'password';
        icon.className = 'fa fa-eye';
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
