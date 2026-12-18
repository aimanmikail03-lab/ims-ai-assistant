<?php
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'ITOP — CENTEXS') ?></title>
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Montserrat:wght@600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root {
            --navy: #1A1F3C;
            --navy-light: #2A3158;
            --orange: #E85D04;
            --orange-hover: #D05303;
            --gray-bg: #F5F7FA;
            --text-dark: #1A1F3C;
            --text-muted: #6B7280;
            --border: #E4E8F0;
            --success: #10B981;
            --orange-bright: #FF7A20;
            --accent-grad: linear-gradient(135deg, #E85D04 0%, #FF7A20 100%);
            --font-heading: 'Montserrat', 'Inter', sans-serif;
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background-color: var(--gray-bg); color: var(--text-dark); line-height: 1.5; }
        a { text-decoration: none; color: inherit; }
        h1, h2, h3, h4, h5, h6 { font-family: var(--font-heading); }

        /* Navbar */
        .navbar {
            background: #ffffff; height: 72px; display: flex; align-items: center; justify-content: space-between; padding: 0 48px; border-bottom: 1px solid var(--border);
        }
        .nav-left, .nav-right { display: flex; align-items: center; }
        .nav-logo {
            display: flex; align-items: center; gap: 12px; font-weight: 800; font-size: 22px; color: var(--text-dark); letter-spacing: -0.5px; font-family: var(--font-heading);
        }
        .nav-logo-icon {
            width: 28px; height: 28px; border: 3px solid var(--orange); border-radius: 50%; position: relative;
        }
        .nav-logo-icon::after {
            content: ''; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 8px; height: 8px; background: var(--orange); border-radius: 50%;
        }
        .nav-links {
            display: flex; gap: 32px; position: absolute; left: 50%; transform: translateX(-50%);
        }
        .nav-link {
            font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.1em; padding: 26px 0; position: relative; transition: color 0.2s;
        }
        .nav-link:hover { color: var(--text-dark); }
        .nav-link.active { color: var(--orange); }
        .nav-link.active::after {
            content: ''; position: absolute; bottom: 0; left: 0; right: 0; height: 3px; background: var(--accent-grad);
        }
        .nav-right { gap: 24px; }
        .secure-login { font-size: 14px; font-weight: 600; color: var(--navy-light); transition: color 0.2s; }
        .secure-login:hover { color: var(--orange); }
        .btn-register {
            background: var(--accent-grad); color: #ffffff; font-size: 14px; font-weight: 600; padding: 10px 24px; border-radius: 999px; box-shadow: 0 4px 14px rgba(232,93,4,0.3); transition: filter 0.2s, transform 0.2s;
        }
        .btn-register:hover { filter: brightness(1.08); transform: translateY(-1px); }
        .btn-register.btn-navy { background: var(--navy); box-shadow: none; }

        /* Footer */
        .footer {
            background: var(--navy); color: rgba(255,255,255,0.7); padding: 64px 48px 32px; margin-top: 64px;
            position: relative; z-index: 20;
        }
        .footer::before {
            content: ''; position: absolute; top: 0; left: 0; right: 0; height: 4px; background: var(--accent-grad);
        }
        .footer-grid {
            display: grid; grid-template-columns: 2fr 1fr 1fr 1fr; gap: 64px; margin-bottom: 64px; max-width: 1400px; margin-left: auto; margin-right: auto;
        }
        .footer-brand {
            display: flex; align-items: center; gap: 12px; font-weight: 700; font-size: 20px; color: #ffffff; margin-bottom: 20px; font-family: var(--font-heading);
        }
        .footer-logo-icon {
            width: 24px; height: 24px; border: 2px solid var(--text-muted); border-radius: 50%; position: relative;
        }
        .footer-desc { font-size: 13px; line-height: 1.6; margin-bottom: 24px; max-width: 300px; }
        .footer-socials { display: flex; gap: 12px; }
        .social-icon {
            width: 32px; height: 32px; border-radius: 50%; background: rgba(255,255,255,0.05); display: flex; align-items: center; justify-content: center; color: #ffffff; transition: background 0.2s;
        }
        .social-icon:hover { background: rgba(255,255,255,0.1); }
        .footer-heading {
            color: #ffffff; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 24px;
        }
        .footer-links { list-style: none; display: flex; flex-direction: column; gap: 16px; }
        .footer-links a { font-size: 13px; transition: color 0.2s; }
        .footer-links a:hover { color: #ffffff; }
        .footer-bottom {
            max-width: 1400px; margin: 0 auto; padding-top: 32px; border-top: 1px solid rgba(255,255,255,0.1); display: flex; justify-content: space-between; align-items: center; font-size: 11px;
        }
        @media (max-width: 1024px) {
            .nav-links { display: none; }
            .footer-grid { grid-template-columns: 1fr 1fr; gap: 40px; }
        }
        @media (max-width: 768px) {
            .footer-grid { grid-template-columns: 1fr; }
        }
        
        /* Utility classes for static pages */
        .static-hero {
            background: var(--navy);
            padding: 80px 20px;
            text-align: center;
        }
        .static-hero h1 {
            color: #ffffff;
            font-size: 42px;
            font-weight: 700;
            letter-spacing: -1px;
            margin-bottom: 16px;
            font-family: var(--font-heading);
        }
        .static-hero p {
            color: rgba(255,255,255,0.8);
            font-size: 16px;
            max-width: 600px;
            margin: 0 auto;
        }
        .content-container {
            max-width: 900px;
            margin: 64px auto;
            padding: 0 24px;
            background: #fff;
            border-radius: 16px;
            padding: 48px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.04);
        }
        .content-container h2 {
            font-size: 24px;
            color: var(--navy);
            margin-bottom: 24px;
            margin-top: 40px;
        }
        .content-container h2:first-child {
            margin-top: 0;
        }
        .content-container p {
            font-size: 15px;
            color: var(--text-muted);
            margin-bottom: 20px;
            line-height: 1.7;
        }
        /* ── Scroll-reveal ──────────────────────────────── */
        .reveal-y { opacity:0; transform:translateY(36px); transition: all 0.75s cubic-bezier(.25,.46,.45,.94); }
        .reveal-y.revealed { opacity:1; transform:translateY(0); }
        .reveal-scale { opacity:0; transform:scale(0.94); transition: all 0.75s cubic-bezier(.25,.46,.45,.94); }
        .reveal-scale.revealed { opacity:1; transform:scale(1); }
        .reveal-left { opacity:0; transform:translateX(-36px); transition: all 0.75s cubic-bezier(.25,.46,.45,.94); }
        .reveal-left.revealed { opacity:1; transform:translateX(0); }
        .reveal-right { opacity:0; transform:translateX(36px); transition: all 0.75s cubic-bezier(.25,.46,.45,.94); }
        .reveal-right.revealed { opacity:1; transform:translateX(0); }
        .delay-1 { transition-delay: 0.1s; }
        .delay-2 { transition-delay: 0.2s; }
        .delay-3 { transition-delay: 0.3s; }
        .delay-4 { transition-delay: 0.4s; }

        /* ── Overlapping section panel ──────────────────── */
        .public-shell { background: #f7f7f3; }
        .section-shell { position: relative; margin-top: -48px; z-index: 1; }
        .section-shell:first-of-type { margin-top: 0; }
        .section-panel {
            min-height: 88vh; display: flex; align-items: center;
            position: relative; overflow: hidden;
            background: #ffffff;
            border-radius: 36px 36px 0 0;
            box-shadow: 0 -12px 48px rgba(0,0,0,0.06);
        }
        .section-panel::before {
            content: ""; position: absolute; inset: -20px;
            background-size: cover; background-position: center;
            filter: blur(4px) brightness(0.6);
            transform: scale(1.04); z-index: 0;
        }
        .section-panel::after {
            content: ""; position: absolute; inset: 0;
            background: rgba(247, 247, 243, 0.88);
            z-index: 0;
        }
        .section-panel-alt { background: #f2f3f5; }
        .section-panel-alt::after { background: rgba(242, 243, 245, 0.92); }
        .section-panel-dark {
            background: linear-gradient(170deg, #1a1d27 0%, #13161f 40%, #0f1117 100%);
            box-shadow: 0 -12px 48px rgba(0,0,0,0.15);
        }
        .section-panel-dark::before { display: none; }
        .section-panel-dark::after { background: rgba(15, 17, 23, 0.45); }
        .section-panel-dark .section-heading { color: #ffffff; }
        .section-panel-dark .section-copy { color: rgba(255, 255, 255, 0.75); }
        .section-panel-dark .section-badge .label {
            background: rgba(255, 255, 255, 0.06);
            border-color: rgba(255, 255, 255, 0.15);
            color: rgba(255, 255, 255, 0.85);
        }
        .section-panel-dark .section-badge .count {
            background: #E85D04;
            color: #ffffff;
        }
        .section-anchor { scroll-margin-top: 84px; }
        .section-inner {
            max-width: 1160px; margin: 0 auto;
            position: relative; z-index: 1; width: 100%;
            padding: 56px 0;
        }
        .section-badge { display:flex; align-items:center; gap:10px; margin-bottom: 14px; }
        .section-badge .count { width:30px; height:30px; border-radius:999px; background:#111827; color:#fff; display:inline-flex; align-items:center; justify-content:center; font-size:0.82rem; font-weight:700; }
        .section-badge .label { border:1px solid #e5e7eb; background:#fff; border-radius:999px; padding: 7px 14px; font-size:0.82rem; font-weight:600; color:#374151; }
        .section-heading { font-family: var(--font-heading); font-size: clamp(1.7rem, 3.4vw, 2.7rem); line-height:1.14; color:#111827; margin-bottom: 12px; font-weight: 800; letter-spacing:-0.02em; }
        .section-copy { font-size: 1rem; color:#4b5563; line-height:1.75; max-width:740px; margin-bottom: 18px; }
        .section-grid { display:grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 20px; margin-top: 20px; }
        .section-grid-3 { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:20px; margin-top:18px; }
        .info-card { background:#fff; border:1px solid #ececec; border-radius: 20px; padding: 24px; box-shadow: 0 8px 28px rgba(17,24,39,0.03); transition: all 0.35s cubic-bezier(.4,0,.2,1); }
        .info-card:hover { transform: translateY(-3px); box-shadow: 0 16px 44px rgba(17,24,39,0.07); border-color:#ddd; }
        .info-card h3 { font-family: var(--font-heading); font-size: 1.08rem; margin-bottom: 8px; color: #111827; }
        .info-card p { font-size: 0.95rem; color: #6b7280; line-height: 1.7; }

        /* Shared gradient pill CTA */
        .btn-grad {
            display: inline-flex; align-items: center; gap: 8px;
            background: var(--accent-grad); color: #ffffff; font-weight: 600;
            padding: 12px 26px; border-radius: 999px;
            box-shadow: 0 6px 20px rgba(232,93,4,0.3);
            transition: filter 0.25s, transform 0.25s, box-shadow 0.25s;
        }
        .btn-grad:hover { filter: brightness(1.06); transform: translateY(-2px); box-shadow: 0 10px 28px rgba(232,93,4,0.4); }
        .btn-light {
            display: inline-flex; align-items: center; gap: 8px;
            background: #ffffff; color: #E85D04; font-weight: 600;
            padding: 12px 26px; border-radius: 999px;
            box-shadow: 0 10px 28px rgba(0,0,0,0.18);
            transition: filter 0.25s, transform 0.25s, box-shadow 0.25s;
        }
        .btn-light:hover { transform: translateY(-2px); box-shadow: 0 14px 34px rgba(0,0,0,0.22); }
    </style>
    <?= $extraCss ?? '' ?>
</head>
<body>

<nav class="navbar">
    <div class="nav-left">
        <a href="/ims/public/courses.php#top" class="nav-logo">
            <div class="nav-logo-icon"></div>
            ITOP
        </a>
    </div>
    
    <div class="nav-links">
        <a href="/ims/public/courses.php#courses" class="nav-link <?= $currentPage === 'courses' ? 'active' : '' ?>">Courses</a>
        <a href="/ims/public/advisory.php#advisory" class="nav-link <?= $currentPage === 'advisory' ? 'active' : '' ?>">Advisory</a>
        <a href="/ims/public/insights.php#insights" class="nav-link <?= $currentPage === 'insights' ? 'active' : '' ?>">Insights</a>
        <a href="/ims/public/about.php#about" class="nav-link <?= $currentPage === 'about' ? 'active' : '' ?>">About</a>
    </div>

    <div class="nav-right">
        <?php if (!empty($_SESSION['user_id'])): ?>
            <a href="/ims/portal/dashboard.php" class="secure-login">My Portal</a>
            <a href="/ims/logout.php" class="btn-register btn-navy">Logout</a>
        <?php else: ?>
            <a href="/ims/login.php" class="secure-login">Secure Login</a>
            <a href="/ims/public/register.php" class="btn-register">Register</a>
        <?php endif; ?>
    </div>
</nav>
