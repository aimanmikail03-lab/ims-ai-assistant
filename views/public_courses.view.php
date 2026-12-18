<?php 
/**
 * @var string $search
 * @var string $catFilter
 * @var array $courses
 * @var array $categories
 * @var array $topCourses
 * @var array $upcomingEvents
 * @var bool $isLoggedIn
 * @var string $activeSection
 * @var int $total
 * @var int $pages
 * @var int $p
 */
$pageTitle = 'ITOP — CENTEXS';
$extraCss = <<<CSS
<style>
    @media (prefers-reduced-motion: reduce) {
        *, *::before, *::after { animation: none !important; transition: none !important; scroll-behavior: auto !important; }
    }
    html { scroll-behavior: smooth; scrollbar-gutter: stable; }
    body {
        background: #0d0f15;
        position: relative;
        --glow-a: 0.04;
        --glow-b: 0.06;
    }
    body::before {
        content: '';
        position: fixed;
        top: -40%; left: -20%;
        width: 70%; height: 80%;
        background: radial-gradient(ellipse at 30% 50%, rgba(232,93,4,var(--glow-a)) 0%, transparent 70%);
        pointer-events: none;
        z-index: 0;
    }
    body::after {
        content: '';
        position: fixed;
        bottom: -30%; right: -10%;
        width: 60%; height: 70%;
        background: radial-gradient(ellipse at 70% 50%, rgba(26,31,60,var(--glow-b)) 0%, transparent 70%);
        pointer-events: none;
        z-index: 0;
    }
    .public-shell {
        --g1: #0d0f15;
        --g2: #161a2a;
        --g3: #1f2336;
        background: linear-gradient(170deg, var(--g1) 0%, var(--g2) 40%, var(--g3) 100%);
        position: relative;
        z-index: 1;
    }
    .public-shell::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 1px;
        background: linear-gradient(90deg, transparent, rgba(232,93,4,0.12), transparent);
    }

    /* ── Hero ──────────────────────────────────────── */
    .hero-section {
        position: relative; min-height: 72vh; overflow: hidden;
        background: linear-gradient(120deg, var(--g1) 0%, var(--g2) 55%, var(--g3) 100%);
        padding: 96px 24px 48px; display: flex; align-items: center; justify-content: center;
    }
    .hero-section::before {
        content: ""; position: absolute; inset: -20px;
        background-image: url('/ims/pic/centex4.jpg');
        background-size: cover; background-position: center;
        filter: brightness(0.55);
        transform: scale(1.04); pointer-events: none;
    }
    .hero-section::after {
        content: ""; position: absolute; inset: 0;
        background: linear-gradient(120deg, rgba(13,15,21,0.85) 0%, rgba(22,26,42,0.78) 55%, rgba(31,35,54,0.85) 100%);
        pointer-events: none;
    }
    .hero-content {
        position: relative; z-index: 2;
        max-width: 900px; width: 100%;
        display: grid; grid-template-columns: 1fr; gap: 32px;
        animation: heroIn 1s cubic-bezier(.4,0,.2,1) both;
    }
    @keyframes heroIn {
        from { opacity:0; transform:translateY(24px); }
        to   { opacity:1; transform:translateY(0); }
    }
    .hero-copy h1 {
        font-family: var(--font-heading);
        font-size: clamp(2.4rem, 4.8vw, 4.2rem); line-height: 1.04;
        letter-spacing: -0.04em; color: #ffffff; margin-bottom: 20px; font-weight: 800;
    }
    .hero-copy p {
        font-size: 1rem; color: rgba(255,255,255,0.78); line-height: 1.75;
        max-width: 620px; margin-bottom: 28px;
    }
    .hero-actions { display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 24px; }
    .hero-btn { display: inline-flex; align-items: center; gap: 8px; padding: 12px 20px; border-radius: 999px; font-weight: 600; transition: all 0.35s cubic-bezier(.4,0,.2,1); }
    .hero-btn-primary { background: var(--accent-grad); color: white; box-shadow: 0 10px 28px rgba(232,93,4,0.3); }
    .hero-btn-primary:hover { filter: brightness(1.08); transform: translateY(-2px); box-shadow: 0 14px 34px rgba(232,93,4,0.45); }
    .hero-btn-secondary { background: rgba(255,255,255,0.1); color: white; border: 1px solid rgba(255,255,255,0.2); backdrop-filter:blur(4px); }
    .hero-btn-secondary:hover { background: rgba(255,255,255,0.18); transform: translateY(-2px); border-color:rgba(255,255,255,0.3); }

    /* ── Section Panels (overlapping) ──────────────── */
    .section-shell { position: relative; margin-top: -48px; z-index: 1; }
    .section-shell:first-of-type { margin-top: 0; }
    .section-panel {
        min-height: 88vh; display: flex; align-items: center;
        position: relative; overflow: hidden;
        background: linear-gradient(175deg, #ffffff 0%, #faf9f6 50%, #f8f7f2 100%);
        border-radius: 36px 36px 0 0;
        box-shadow: 0 -12px 48px rgba(0,0,0,0.06);
    }
    .section-panel::before {
        content: ""; position: absolute; inset: -20px;
        background-size: cover; background-position: center;
        filter: brightness(0.6);
        transform: scale(1.04); z-index: 0;
    }
    .section-panel::after {
        content: ""; position: absolute; inset: 0;
        background: rgba(247, 247, 243, 0.88);
        z-index: 0;
    }
    .section-panel-alt { background: linear-gradient(170deg, #f0efe8, #ecebe4); }
    .section-panel-alt::before { display: none; }
    .section-inner { position: relative; z-index: 1; }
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
    .section-courses::before { background-image: url('/ims/pic/centex1.jpg'); }
    .section-advisory::before { background-image: url('/ims/pic/centex2.jpg'); }
    .section-insights::before { background-image: url('/ims/pic/centex3.jpg'); }
    .section-about::before { background-image: url('/ims/pic/centex4.jpg'); }

    /* ── Events ──────────────────────────────────────── */
    .events-section { position:relative; }
    .events-section::before { content:''; position:absolute; inset:0; background:linear-gradient(180deg,rgba(255,255,255,0.02) 0%,transparent 100%); pointer-events:none; border-radius:32px; }
    .events-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:16px; margin-top:20px; }
    .event-card { background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.1); border-radius:20px; transition:all 0.35s cubic-bezier(.4,0,.2,1); display:flex; align-items:stretch; }
    .event-card:hover { transform:translateY(-4px); border-color:#E85D04; }
    .event-date { width:68px; background:linear-gradient(180deg,#1A1F3C,#2D2A6E); display:flex; flex-direction:column; align-items:center; justify-content:center; padding:14px 6px; flex-shrink:0; border-radius:20px 0 0 20px; }
    .event-date .day { font-size:22px; font-weight:800; color:#fff; line-height:1; }
    .event-date .mon { font-size:10px; font-weight:700; color:rgba(255,255,255,0.7); text-transform:uppercase; letter-spacing:0.08em; margin-top:1px; }
    .event-body { padding:14px 16px 14px 14px; flex:1; display:flex; flex-direction:column; gap:4px; }
    .event-body .ev-cat { font-size:0.65rem; text-transform:uppercase; letter-spacing:0.1em; font-weight:700; color:#E85D04; }
    .event-body h3 { font-size:0.9rem; font-weight:700; color:#ffffff; line-height:1.3; display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden; }
    .event-body .ev-code { font-size:0.78rem; color:rgba(255,255,255,0.4); font-weight:500; }
    .event-body .ev-meta { display:flex; gap:12px; font-size:0.8rem; color:rgba(255,255,255,0.6); margin-top:6px; flex-wrap:wrap; }
    .event-body .ev-meta span { display:flex; align-items:center; gap:4px; }
    .event-body .ev-meta .spots { color:#10B981; font-weight:600; }
    .event-body .ev-meta .spots.low { color:#EF4444; }
    .ev-signup { display:inline-flex;align-items:center;justify-content:center;padding:6px 14px;border-radius:999px;font-size:0.75rem;font-weight:700;text-decoration:none;background:var(--accent-grad);color:#fff;transition:all 0.25s;margin-top:8px;align-self:flex-start;box-shadow:0 4px 12px rgba(232,93,4,0.3); }
    .ev-signup:hover { filter:brightness(1.08); transform:translateY(-1px); box-shadow:0 6px 16px rgba(232,93,4,0.4); }

    .section-badge { display:flex; align-items:center; gap:10px; margin-bottom: 14px; }
    .section-badge .count { width:30px; height:30px; border-radius:999px; background:#111827; color:#fff; display:inline-flex; align-items:center; justify-content:center; font-size:0.82rem; font-weight:700; }
    .section-badge .label { border:1px solid #e5e7eb; background:#fff; border-radius:999px; padding: 7px 14px; font-size:0.82rem; font-weight:600; color:#374151; }
    .section-heading { font-size: clamp(1.6rem, 3.2vw, 2.6rem); line-height:1.14; color:#111827; margin-bottom: 12px; font-weight: 700; letter-spacing:-0.02em; }
    .section-copy { font-size: 1rem; color:#4b5563; line-height:1.75; max-width:740px; margin-bottom: 18px; }

    .section-grid { display:grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 20px; margin-top: 20px; }
    .info-card { background:#fff; border:1px solid #ececec; border-radius: 18px; padding: 24px; box-shadow: 0 8px 28px rgba(17,24,39,0.03); transition: all 0.35s cubic-bezier(.4,0,.2,1); }
    .info-card:hover { transform: translateY(-3px); box-shadow: 0 16px 44px rgba(17,24,39,0.07); border-color:#ddd; }
    .info-card h3 { font-size: 1.08rem; margin-bottom: 8px; color: #111827; }
    .info-card p { font-size: 0.95rem; color: #6b7280; line-height: 1.7; }
    .stat-card { background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.08); border-radius:20px; padding:28px; display:flex; flex-direction:column; gap:12px; transition:all 0.35s cubic-bezier(.4,0,.2,1); }
    .stat-card:hover { transform:translateY(-3px); border-color:rgba(232,93,4,0.3); }
    .stat-card .icon { font-size:24px; color:#E85D04; }
    .stat-card h3 { font-size:0.75rem; font-weight:700; color:#E85D04; text-transform:uppercase; letter-spacing:0.1em; }
    .stat-card .big { font-size:1.4rem; font-weight:700; color:#fff; line-height:1.2; }

    /* ── Animated stat counters ─────────────────────── */
    .counter-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:18px; margin-top:24px; }
    .counter-card { background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.08); border-radius:20px; padding:26px 20px; text-align:center; transition:all 0.35s cubic-bezier(.4,0,.2,1); }
    .counter-card:hover { transform:translateY(-4px); border-color:rgba(232,93,4,0.4); }
    .counter-card .num { font-family:var(--font-heading); font-size:2.2rem; font-weight:800; color:#fff; line-height:1.1; }
    .counter-card .num .suffix { color:#FF7A20; }
    .counter-card .lbl { font-size:0.7rem; font-weight:700; color:rgba(255,255,255,0.6); text-transform:uppercase; letter-spacing:0.1em; margin-top:6px; }

    /* ── Course Grid ────────────────────────────────── */
    .pill-nav { display:flex; flex-wrap:wrap; gap:8px; margin: 24px 0 8px; }
    .pill-nav a { padding: 9px 16px; border-radius:999px; background:#fff; border:1px solid #e5e7eb; color:#374151; font-weight:600; font-size:0.88rem; text-decoration:none; transition: all 0.25s cubic-bezier(.4,0,.2,1); }
    .pill-nav a:hover { border-color:#111827; transform:translateY(-1px); }
    .pill-nav a.active { background:#111827; color:#fff; border-color:#111827; }
    .course-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(310px,1fr)); gap:22px; margin-top: 24px; }
    .course-card { position:relative; background:#fff; border:1px solid #ececec; border-radius:22px; overflow:hidden; box-shadow:0 10px 30px rgba(17,24,39,0.06); transition: all 0.4s cubic-bezier(.4,0,.2,1); opacity:0; transform:translateY(30px); padding:0; }
    .course-card.reveal { opacity:1; transform:translateY(0); }
    .course-card:hover { transform: translateY(-6px) scale(1.01); box-shadow:0 24px 56px rgba(17,24,39,0.10); border-color:#E85D04; }
    .course-card .tilt-inner { display:flex; flex-direction:column; height:100%; }
    .course-card-top { padding:18px 20px 12px; background:linear-gradient(135deg,#faf9f6,#f5f4ef); border-bottom:1px solid #f0efe8; }
    .course-cat { display:inline-flex;align-items:center;gap:6px; font-size:0.75rem; text-transform:uppercase; letter-spacing:0.08em; color:#E85D04; font-weight:700; margin-bottom:8px; background:rgba(232,93,4,0.08); padding:4px 10px; border-radius:6px; }
    .course-cat i { font-size:0.6rem; }
    .course-title { font-family:var(--font-heading); font-size:1.05rem; font-weight:700; color:#111827; margin-bottom:4px; line-height:1.4; display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden; }
    .course-code { font-size:0.8rem; color:#9ca3af; font-weight:500; }
    .course-meta { display:flex; gap:10px; flex-wrap:wrap; font-size:0.85rem; color:#6b7280; margin: 12px 0 0; list-style:none; }
    .course-meta li { display:flex;align-items:center;gap:5px; background:#f9fafb; padding:4px 10px; border-radius:8px; border:1px solid #f3f4f6; }

    .search-form { display:flex; gap:10px; flex-wrap:wrap; margin-bottom:18px; }
    .search-input { flex:1; min-width:220px; padding:12px 14px; border:1px solid #e5e7eb; border-radius:999px; font:inherit; outline:none; transition:border-color 0.2s; }
    .search-input:focus { border-color:#E85D04; }
    .search-btn { padding:12px 18px; border-radius:999px; background:var(--accent-grad); color:#fff; border:0; font-weight:600; cursor:pointer; transition:filter 0.2s, transform 0.2s; box-shadow:0 4px 14px rgba(232,93,4,0.3); }
    .search-btn:hover { filter:brightness(1.08); transform:translateY(-1px); }
    .page-link { display:inline-flex; align-items:center; justify-content:center; min-width:36px; height:36px; border-radius:8px; font-size:0.85rem; font-weight:600; text-decoration:none; transition:all 0.2s; background:#fff; color:#374151; border:1px solid #e5e7eb; }
    .page-link:hover { background:#f3f4f6; }
    .page-link.active { background:var(--accent-grad); color:#fff; border-color:transparent; box-shadow:0 3px 10px rgba(232,93,4,0.3); }
    .page-link.active:hover { filter:brightness(1.08); }
    .pagination { display:flex; justify-content:center; gap:6px; margin-top:28px; flex-wrap:wrap; }
    .course-meta i { color:#E85D04; font-size:0.72rem; }
    .course-footer { display:flex; justify-content:space-between; align-items:center; gap:12px; margin-top: auto; padding:14px 20px; background:#faf9f6; border-top:1px solid #f0efe8; }
    .course-fee-wrap { display:flex; flex-direction:column; gap:1px; }
    .course-fee { font-weight:700; color:#111827; font-size:0.95rem; line-height:1.2; }
    .course-fee-total { font-size:0.75rem; color:#9ca3af; }
    .course-fee.free { color:#10B981; }
    .course-fee-total.free-total { color:rgba(16,185,129,0.6); }
    .btn-card { padding:8px 16px; border-radius:999px; border:1px solid #e5e7eb; font-size:0.82rem; font-weight:600; color:#111827; background:#fff; transition: all 0.25s cubic-bezier(.4,0,.2,1); text-decoration:none; white-space:nowrap; }
    .btn-card:hover { background:#f3f4f6; transform:translateY(-1px); }
    .btn-card.primary { background:var(--accent-grad); color:#fff; border-color:transparent; box-shadow:0 4px 14px rgba(232,93,4,0.3); }
    .btn-card.primary:hover { filter:brightness(1.08); transform: translateY(-2px); box-shadow:0 8px 20px rgba(232,93,4,0.4); }

    .course-img-wrap { position:relative; aspect-ratio:16/9; overflow:hidden; background:#1a1d27; }
    .course-img { width:100%; height:100%; object-fit:cover; display:block; transition:transform .6s cubic-bezier(.4,0,.2,1); }
    .course-card:hover .course-img { transform:scale(1.05); }
    .course-cat-overlay { position:absolute; top:12px; left:12px; z-index:1; background:rgba(255,255,255,.92); color:#E85D04; backdrop-filter:blur(4px); box-shadow:0 2px 10px rgba(0,0,0,.15); }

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

    /* ── Advisory offerings ─────────────────────────── */
    .offer-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:22px; margin-top:24px; }
    .offer-card { background:#fff; border:1px solid #ececec; border-radius:20px; padding:26px; box-shadow:0 8px 28px rgba(17,24,39,0.03); transition:all 0.4s cubic-bezier(.4,0,.2,1); }
    .offer-card:hover { transform:translateY(-5px); box-shadow:0 24px 52px rgba(17,24,39,0.08); border-color:#E85D04; }
    .offer-card .icon { width:46px; height:46px; border-radius:14px; display:flex; align-items:center; justify-content:center; font-size:19px; margin-bottom:16px; transition:transform 0.3s ease; }
    .offer-card:hover .icon { transform:scale(1.08); }
    .offer-card .icon.orange { background:rgba(232,93,4,0.12); color:#E85D04; }
    .offer-card .icon.blue { background:rgba(59,130,246,0.12); color:#3B82F6; }
    .offer-card .icon.green { background:rgba(16,185,129,0.12); color:#10B981; }
    .offer-card .icon.purple { background:rgba(139,92,246,0.12); color:#8B5CF6; }
    .offer-card h3 { font-size:1.05rem; font-weight:700; color:#111827; margin-bottom:6px; }
    .offer-card p { font-size:0.92rem; color:#6b7280; line-height:1.7; margin-bottom:0; }
    .advisory-cta { margin-top:44px; padding:32px 36px; background:linear-gradient(135deg,#E85D04 0%,#FF7A20 100%); border-radius:22px; color:#fff; display:flex; align-items:center; justify-content:space-between; gap:24px; flex-wrap:wrap; box-shadow:0 18px 44px rgba(232,93,4,0.28); }
    .advisory-cta h3 { font-size:1.2rem; font-weight:700; margin-bottom:4px; }
    .advisory-cta p { font-size:0.92rem; color:rgba(255,255,255,0.92); margin-bottom:0; line-height:1.7; }
    .advisory-cta .btn-light { background:#ffffff; color:#E85D04; box-shadow:0 10px 28px rgba(0,0,0,0.18); }
    .advisory-cta .btn-light:hover { background:#ffffff; transform:translateY(-2px); box-shadow:0 14px 34px rgba(0,0,0,0.22); }
    .advisory-subheading { font-size:1.35rem; font-weight:700; margin-top:44px; margin-bottom:24px; letter-spacing:-0.02em; line-height:1.3; color:#ffffff; }
    .offer-card { border:none; background:transparent; padding:0; border-radius:20px; overflow:hidden; transition:all 0.4s cubic-bezier(.4,0,.2,1); display:flex; flex-direction:column; }
    .offer-card:hover { transform:translateY(-5px); box-shadow:0 24px 52px rgba(17,24,39,0.08); border-color:#E85D04; }
    .offer-card .offer-img-wrap { position:relative; }
    .offer-card .offer-img { width:100%; height:420px; object-fit:cover; display:block; }
    .offer-card .offer-tag { position:absolute; top:12px; left:12px; font-size:0.7rem; text-transform:uppercase; letter-spacing:0.1em; font-weight:700; padding:5px 14px; border-radius:999px; background:rgba(255,255,255,0.92); color:#111827; backdrop-filter:blur(4px); }
    .offer-card .offer-tag.readiness { color:#E85D04; }
    .offer-card .offer-tag.planning { color:#3B82F6; }
    .offer-card .offer-tag.cyber { color:#10B981; }
    .offer-card .offer-tag.workforce { color:#8B5CF6; }
    .offer-card .offer-overlay { position:absolute; bottom:0; left:0; right:0; padding:24px 22px 18px; background:linear-gradient(transparent, rgba(0,0,0,0.8)); }
    .offer-card .offer-overlay h3 { font-size:1rem; font-weight:700; color:#fff; margin-bottom:8px; line-height:1.4; }
    .offer-card .offer-overlay .offer-link { display:flex; align-items:center; gap:6px; font-size:0.85rem; font-weight:600; color:#E85D04; text-decoration:none; transition:all 0.25s; }
    .offer-card .offer-overlay .offer-link:hover { gap:10px; }

    /* ── Insights publications ──────────────────────── */
    .pub-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:22px; margin-top:24px; }
    .pub-card { background:#fff; border:1px solid #ececec; border-radius:20px; overflow:hidden; transition:all 0.4s cubic-bezier(.4,0,.2,1); display:flex; flex-direction:column; }
    .pub-card:hover { transform:translateY(-5px); box-shadow:0 24px 52px rgba(17,24,39,0.08); border-color:#E85D04; }
    .pub-card .pub-img-wrap { position:relative; }
    .pub-card .pub-img { width:100%; height:180px; object-fit:cover; display:block; }
    .pub-card .pub-tag { position:absolute; bottom:12px; left:12px; font-size:0.7rem; text-transform:uppercase; letter-spacing:0.1em; font-weight:700; padding:5px 14px; border-radius:999px; background:rgba(255,255,255,0.92); color:#111827; backdrop-filter:blur(4px); }
    .pub-card .pub-tag.ai { color:#7C3AED; }
    .pub-card .pub-tag.infrastructure { color:#2563EB; }
    .pub-card .pub-tag.security { color:#DC2626; }
    .pub-card .pub-top { padding:20px 22px 14px; flex:1; display:flex; flex-direction:column; }
    .pub-card h3 { font-size:1rem; font-weight:700; color:#111827; margin-bottom:14px; line-height:1.4; }
    .pub-card .pub-link { display:flex; align-items:center; gap:6px; font-size:0.85rem; font-weight:600; color:#E85D04; text-decoration:none; transition:all 0.25s cubic-bezier(.4,0,.2,1); margin-top:auto; padding-top:14px; border-top:1px solid #f0f0f0; }
    .pub-card .pub-link:hover { gap:10px; }
    .pub-whitepaper { margin-top:24px; padding:22px 26px; background:#fff; border:1px solid #ececec; border-radius:20px; display:flex; align-items:center; gap:18px; flex-wrap:wrap; transition:all 0.3s ease; }
    .pub-whitepaper:hover { box-shadow:0 12px 36px rgba(17,24,39,0.04); }
    .pub-whitepaper i { font-size:30px; color:#E85D04; flex-shrink:0; }
    .pub-whitepaper h4 { font-size:1rem; font-weight:700; color:#111827; margin-bottom:2px; }
    .pub-whitepaper p { font-size:0.88rem; color:#6b7280; margin-bottom:0; line-height:1.6; }

    /* ── Newsletter ─────────────────────────────────── */
    .newsletter-box { margin-top:28px; padding:30px 34px; background:linear-gradient(135deg,#E85D04 0%,#FF7A20 100%); border-radius:22px; color:#fff; display:flex; align-items:center; justify-content:space-between; gap:20px; flex-wrap:wrap; box-shadow:0 18px 44px rgba(232,93,4,0.25); }
    .newsletter-box h3 { font-size:1.15rem; font-weight:700; }
    .newsletter-box p { font-size:0.9rem; color:rgba(255,255,255,0.7); margin-bottom:0; }
    .newsletter-form { display:flex; gap:10px; flex-wrap:wrap; }
    .newsletter-form input { padding:11px 16px; border-radius:999px; border:1px solid rgba(255,255,255,0.18); background:rgba(255,255,255,0.08); color:#fff; font:inherit; font-size:0.9rem; min-width:230px; outline:none; transition:all 0.25s ease; }
    .newsletter-form input:focus { border-color:#E85D04; background:rgba(255,255,255,0.12); }
    .newsletter-form input::placeholder { color:rgba(255,255,255,0.4); }
    .newsletter-form button { padding:11px 20px; border-radius:999px; background:#ffffff; color:#E85D04; border:0; font-weight:600; cursor:pointer; transition:all 0.3s cubic-bezier(.4,0,.2,1); box-shadow:0 6px 16px rgba(0,0,0,0.15); }
    .newsletter-form button:hover { background:#ffffff; transform:translateY(-1px); box-shadow:0 10px 22px rgba(0,0,0,0.2); }

    /* ── About pillars ──────────────────────────────── */
    .pillar-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:20px; margin-top:24px; }
    .pillar-card { position:relative; overflow:hidden; border-radius:20px; background-size:cover; background-position:center; border:none; transition:all 0.4s cubic-bezier(.4,0,.2,1); min-height:260px; display:flex; align-items:flex-end; }
    .pillar-card:hover { transform:translateY(-5px); }
    .pillar-card .pillar-overlay { position:absolute; inset:0; background:linear-gradient(transparent 30%, rgba(0,0,0,0.85)); pointer-events:none; }
    .pillar-card .pillar-content { position:relative; z-index:1; padding:22px 24px; width:100%; }
    .pillar-card .num { font-size:0.7rem; font-weight:700; color:#E85D04; text-transform:uppercase; letter-spacing:0.08em; margin-bottom:3px; }
    .pillar-card .num i { margin-right:4px; }
    .pillar-card h4 { font-size:1rem; font-weight:700; color:#fff; margin-bottom:3px; }
    .pillar-card .tagline { font-size:0.85rem; color:rgba(255,255,255,0.6); line-height:1.4; }
    .about-logo-row { position:relative; overflow:hidden; display:flex; align-items:center; gap:36px; margin:44px 0 0; flex-wrap:wrap; padding:56px 44px; border-radius:20px; border:none; isolation:isolate; }
    .about-logo-row::before { content:""; position:absolute; inset:0; background-image:url('/ims/pic/centex4.jpg'); background-size:cover; background-position:center; filter:brightness(0.6) blur(8px); z-index:-1; }
    .about-logo-row img { max-width:140px; opacity:0.95; }
    .about-logo-row h3 { font-size:1.2rem; font-weight:700; color:#ffffff; margin-bottom:4px; text-shadow:0 2px 16px rgba(0,0,0,0.7); }
    .about-logo-row p { font-size:0.8rem; color:rgba(255,255,255,0.6); margin-bottom:0; line-height:1.5; letter-spacing:0.04em; text-transform:uppercase; text-shadow:0 2px 12px rgba(0,0,0,0.6); }

    .section-grid-3 { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:20px; margin-top:18px; }

    /* ── Hero stat chips ────────────────────────────── */
    .stat-tag { display:inline-flex;align-items:center;gap:6px;padding:6px 16px;border-radius:999px;background:rgba(255,255,255,0.07);border:1px solid rgba(255,255,255,0.15);color:#ffffff;font-size:0.75rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;backdrop-filter:blur(6px); }
    .stat-tag i { color:#FF7A20; }

    @media (max-width: 900px) { .hero-content { grid-template-columns:1fr; } .section-grid { grid-template-columns:1fr; } .offer-grid { grid-template-columns:1fr; } .pub-grid { grid-template-columns:1fr; } .pillar-grid { grid-template-columns:1fr; } .section-grid-3 { grid-template-columns:1fr; } .counter-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media (max-width: 640px) { .hero-section { padding: 84px 16px 32px; } }
</style>
CSS;
require_once IMS_ROOT . '/views/public_header.php'; 
?>

<div class="public-shell">
    <section class="hero-section" id="top">
        <div class="hero-content">
            <div class="hero-copy">
                <h1>Setting the Gold Standard for Technology Training</h1>
                <p>Industry-aligned programmes from CENTEXS. Learn usable skills, receive recognised certificates, and grow Sarawak's digital workforce.</p>
                <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:20px;">
                    <span class="stat-tag"><i class="fa fa-graduation-cap"></i> <?= $total ?> Programmes</span>
                    <span class="stat-tag"><i class="fa fa-tags"></i> <?= count($categories) ?> Categories</span>
                    <span class="stat-tag"><i class="fa fa-calendar"></i> Est. 2018</span>
                </div>
                <div class="hero-actions">
                    <a href="/ims/public/courses.php#courses" class="hero-btn hero-btn-primary">Explore courses</a>
                    <a href="/ims/public/advisory.php#advisory" class="hero-btn hero-btn-secondary">View advisory</a>
                </div>
            </div>
        </div>
    </section>

    <!-- ── Upcoming Events ───────────────────────── -->
    <?php if (!empty($upcomingEvents)): ?>
    <section class="section-shell section-panel section-panel-dark" style="margin-top:0;">
        <div class="section-inner">
            <div class="events-section">
                <div class="section-badge reveal-y" style="margin-bottom:4px;"><span class="label" style="border-color:#E85D04;color:#E85D04;background:rgba(232,93,4,0.06);"><i class="fa-regular fa-calendar-circle-plus"></i> Upcoming Events</span></div>
                <h2 class="section-heading reveal-y delay-1" style="margin-bottom:4px;">Starting Soon</h2>
                <p class="section-copy reveal-y delay-2" style="margin-bottom:0;">Register now for programmes with intakes opening this period.</p>
                <div class="events-grid">
                    <?php foreach ($upcomingEvents as $i => $ev):
                        $dt = strtotime($ev['intake_date']);
                        $spotsLeft = $ev['capacity'] - $ev['enrolled'];
                    ?>
                    <div class="event-card reveal-y delay-<?= min(3, ($i % 3) + 1) ?>">
                        <div class="event-date">
                            <span class="day"><?= date('d', $dt) ?></span>
                            <span class="mon"><?= date('M', $dt) ?></span>
                        </div>
                        <div class="event-body">
                            <div class="ev-cat"><?= htmlspecialchars($ev['category']) ?></div>
                            <h3><?= htmlspecialchars($ev['title']) ?></h3>
                            <div class="ev-code"><?= htmlspecialchars($ev['code']) ?></div>
                            <div class="ev-meta">
                                <span><i class="fa-regular fa-clock"></i> <?= $ev['duration'] ?> <?= htmlspecialchars($ev['duration_unit']) ?></span>
                                <span><i class="fa-solid fa-users"></i> <span class="spots <?= $spotsLeft <= 5 ? 'low' : '' ?>"><?= max(0, $spotsLeft) ?> spot<?= $spotsLeft!=1?'s':'' ?> left</span></span>
                            </div>
                            <?php if ($isLoggedIn): ?>
                            <a href="/ims/portal/register_course.php?course_id=<?= $ev['course_id'] ?>" class="ev-signup">Register Now</a>
                            <?php else: ?>
                            <a href="/ims/login.php?next=<?= urlencode('/ims/portal/register_course.php?course_id='.$ev['course_id']) ?>" class="ev-signup">Register Now</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- ── Courses ──────────────────────────────── -->
    <section class="section-shell section-panel section-courses section-anchor" id="courses">
        <div class="section-inner">
            <div class="section-badge reveal-y"><span class="count"><?= $total ?></span><span class="label">Featured learning pathways</span></div>
            <h2 class="section-heading reveal-y delay-1">Browse the programme catalogue and discover the right next step.</h2>
            <p class="section-copy reveal-y delay-2">Search by keyword or category, then jump straight into registration when you're ready.</p>
            <form method="GET" class="reveal-y delay-2 search-form">
                <input type="text" name="q" class="search-input" placeholder="Search course titles or codes..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="search-btn">Search</button>
            </form>
            <div class="pill-nav reveal-y delay-3" style="margin-top:0;">
                <a href="courses.php?q=<?= urlencode($search) ?>" class="<?= !$catFilter?'active':'' ?>">All Courses</a>
                <?php foreach ($categories as $cat): ?>
                    <a href="courses.php?q=<?= urlencode($search) ?>&cat=<?= urlencode($cat) ?>" class="<?= $catFilter===$cat?'active':'' ?>"><?= htmlspecialchars($cat) ?></a>
                <?php endforeach; ?>
            </div>
            <?php require IMS_ROOT . '/views/public_course_partial.php'; ?>
        </div>
    </section>

    <!-- ── Advisory ────────────────────────────────── -->
    <section class="section-shell section-panel section-panel-dark section-advisory section-anchor" id="advisory">
        <div class="section-inner">
            <div class="section-badge reveal-y"><span class="count">2</span><span class="label">Advisory</span></div>
            <h2 class="section-heading reveal-y delay-1" style="margin-bottom:32px;">Advisory for agencies going digital</h2>

            <h3 class="advisory-subheading reveal-y delay-2">Our Advisory Offerings</h3>
            <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:22px;">
                <div class="offer-card reveal-left delay-2">
                    <div class="offer-img-wrap">
                        <img class="offer-img" src="/ims/pic/advisory-readiness.jpg" alt="Digital Readiness Assessment">
                        <span class="offer-tag readiness"><i class="fa fa-clipboard-check"></i> Digital Readiness</span>
                        <div class="offer-overlay">
                            <h3>Digital Readiness Assessment</h3>
                            <span class="offer-link">Read More <i class="fa fa-arrow-right"></i></span>
                        </div>
                    </div>
                </div>
                <div class="offer-card reveal-right delay-2">
                    <div class="offer-img-wrap">
                        <img class="offer-img" src="/ims/pic/advisory-planning.jpg" alt="Strategic IT Planning">
                        <span class="offer-tag planning"><i class="fa fa-sitemap"></i> IT Planning</span>
                        <div class="offer-overlay">
                            <h3>Strategic IT Planning</h3>
                            <span class="offer-link">Read More <i class="fa fa-arrow-right"></i></span>
                        </div>
                    </div>
                </div>
                <div class="offer-card reveal-left delay-3">
                    <div class="offer-img-wrap">
                        <img class="offer-img" src="/ims/pic/advisory-cyber.jpg" alt="Cybersecurity Governance">
                        <span class="offer-tag cyber"><i class="fa fa-shield-halved"></i> Cybersecurity</span>
                        <div class="offer-overlay">
                            <h3>Cybersecurity Governance</h3>
                            <span class="offer-link">Read More <i class="fa fa-arrow-right"></i></span>
                        </div>
                    </div>
                </div>
                <div class="offer-card reveal-right delay-3">
                    <div class="offer-img-wrap">
                        <img class="offer-img" src="/ims/pic/advisory-workforce.jpg" alt="Workforce Upskilling Strategy">
                        <span class="offer-tag workforce"><i class="fa fa-users-gear"></i> Workforce</span>
                        <div class="offer-overlay">
                            <h3>Workforce Upskilling Strategy</h3>
                            <span class="offer-link">Read More <i class="fa fa-arrow-right"></i></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="advisory-cta reveal-y delay-3">
                <div>
                    <h3><i class="fa fa-handshake"></i> Partner With Us</h3>
                    <p>Our team of seasoned industry experts and technology consultants are ready to assist you. Whether you are a government agency looking to digitize services or a private enterprise aiming to leverage AI and Data Analytics, CENTEXS ITOP is your trusted advisory partner.</p>
                </div>
                <a href="/ims/public/courses.php#courses" class="hero-btn btn-light" style="flex-shrink:0;">Explore Our Training Programs</a>
            </div>
        </div>
    </section>

    <!-- ── Insights ────────────────────────────────── -->
    <section class="section-shell section-panel section-insights section-anchor" id="insights">
        <div class="section-inner">
            <div class="section-badge reveal-y"><span class="count">3</span><span class="label">Insights</span></div>
            <h2 class="section-heading reveal-y delay-1">Latest Publications</h2>
            <p class="section-copy reveal-y delay-2">Research, future-focused perspectives, and practical guidance on digital skills, infrastructure, and innovation.</p>

            <div class="pub-grid">
                <div class="pub-card reveal-y delay-1">
                    <div class="pub-img-wrap">
                        <img class="pub-img" src="/ims/pic/ai_sarawak.jpg" alt="Artificial Intelligence">
                        <span class="pub-tag ai"><i class="fa fa-brain"></i> AI &amp; ML · 5 min read</span>
                    </div>
                    <div class="pub-top">
                        <h3>The Future of AI in Sarawak's Public Sector</h3>
                        <span class="pub-link">Read Article <i class="fa fa-arrow-right"></i></span>
                    </div>
                </div>
                <div class="pub-card reveal-y delay-2">
                    <div class="pub-img-wrap">
                        <img class="pub-img" src="/ims/pic/digital.jpg" alt="Bridging the Digital Divide">
                        <span class="pub-tag infrastructure"><i class="fa fa-tower-cell"></i> Infrastructure · 4 min read</span>
                    </div>
                    <div class="pub-top">
                        <h3>Bridging the Digital Divide: 5G and Beyond</h3>
                        <span class="pub-link">Read Article <i class="fa fa-arrow-right"></i></span>
                    </div>
                </div>
                <div class="pub-card reveal-y delay-3">
                    <div class="pub-img-wrap">
                        <img class="pub-img" src="/ims/pic/cyber.jpg" alt="2025 Threat Landscape Report">
                        <span class="pub-tag security"><i class="fa fa-shield-halved"></i> Security · 6 min read</span>
                    </div>
                    <div class="pub-top">
                        <h3>2025 Threat Landscape Report</h3>
                        <span class="pub-link">Read Article <i class="fa fa-arrow-right"></i></span>
                    </div>
                </div>
            </div>

            <div class="pub-whitepaper reveal-y delay-3">
                <i class="fa fa-file-lines"></i>
                <div style="flex:1;">
                    <h4>Research &amp; Whitepapers</h4>
                    <p>Our dedicated research division collaborates with leading academic institutions and tech giants to produce in-depth whitepapers on the state of the digital economy. These reports are available exclusively to ITOP registered participants and enterprise partners.</p>
                </div>
            </div>

            <div class="newsletter-box reveal-y delay-3">
                <div>
                    <h3><i class="fa fa-envelope-open-text"></i> Subscribe to our Newsletter</h3>
                    <p>Get the latest insights delivered straight to your inbox.</p>
                </div>
                <form class="newsletter-form" onsubmit="event.preventDefault();">
                    <input type="email" placeholder="Enter your email" required>
                    <button type="submit">Subscribe <i class="fa fa-paper-plane"></i></button>
                </form>
            </div>
        </div>
    </section>

    <!-- ── About ──────────────────────────────────── -->
    <section class="section-shell section-panel section-panel-dark section-about section-anchor" id="about">
        <div class="section-inner">
            <div class="section-badge reveal-y"><span class="count">4</span><span class="label">About</span></div>
            <h2 class="section-heading reveal-y delay-1">A learning platform grounded in purpose and progress.</h2>

            <div class="section-grid" style="margin-top:24px;">
                <div class="stat-card reveal-left delay-2">
                    <div class="icon"><i class="fa fa-eye"></i></div>
                    <h3>Our Vision</h3>
                    <div class="big">A skilled workforce for Sarawak's future</div>
                </div>
                <div class="stat-card reveal-right delay-2">
                    <div class="icon"><i class="fa fa-bullseye"></i></div>
                    <h3>Our Mission</h3>
                    <div class="big">Making tech training accessible to all</div>
                </div>
            </div>

            <div class="counter-grid reveal-y delay-2">
                <div class="counter-card">
                    <div class="num"><span data-count="<?= $total ?>">0</span><span class="suffix">+</span></div>
                    <div class="lbl">Programmes</div>
                </div>
                <div class="counter-card">
                    <div class="num"><span data-count="<?= count($categories) ?>">0</span></div>
                    <div class="lbl">Categories</div>
                </div>
                <div class="counter-card">
                    <div class="num"><span data-count="2018">0</span></div>
                    <div class="lbl">Established</div>
                </div>
                <div class="counter-card">
                    <div class="num"><span data-count="4">0</span></div>
                    <div class="lbl">Core Pillars</div>
                </div>
            </div>

            <h3 class="reveal-y delay-3" style="font-size:1.2rem;font-weight:700;color:#ffffff;margin-top:40px;margin-bottom:4px;">Core Pillars</h3>
            <div class="pillar-grid">
                <div class="pillar-card reveal-left delay-2" style="background-image:url('/ims/pic/digitalLAB.jpg');">
                    <div class="pillar-overlay"></div>
                    <div class="pillar-content">
                        <div class="num"><i class="fa fa-star"></i> Pillar 1</div>
                        <h4>Industry-Aligned Curriculum</h4>
                        <div class="tagline">Built for real jobs</div>
                    </div>
                </div>
                <div class="pillar-card reveal-right delay-2" style="background-image:url('/ims/pic/HELI.jpeg');">
                    <div class="pillar-overlay"></div>
                    <div class="pillar-content">
                        <div class="num"><i class="fa fa-wrench"></i> Pillar 2</div>
                        <h4>Practical Application</h4>
                        <div class="tagline">Hands-on, not just lectures</div>
                    </div>
                </div>
                <div class="pillar-card reveal-left delay-3" style="background-image:url('/ims/pic/HERITAGELAB.jpg');">
                    <div class="pillar-overlay"></div>
                    <div class="pillar-content">
                        <div class="num"><i class="fa fa-seedling"></i> Pillar 3</div>
                        <h4>Inclusive Growth</h4>
                        <div class="tagline">Training for everyone</div>
                    </div>
                </div>
                <div class="pillar-card reveal-right delay-3" style="background-image:url('/ims/pic/Smart-Building-Electrical-Lab-scaled.jpg');">
                    <div class="pillar-overlay"></div>
                    <div class="pillar-content">
                        <div class="num"><i class="fa fa-arrows-rotate"></i> Pillar 4</div>
                        <h4>Continuous Ecosystem</h4>
                        <div class="tagline">Learn, connect, keep growing</div>
                    </div>
                </div>
            </div>

            <div class="about-logo-row reveal-y delay-3">
                <img src="/ims/public/assets/logo.png" alt="CENTEXS Logo">
                <div>
                    <h3><i class="fa fa-crown" style="color:#E85D04;"></i> Powered by CENTEXS</h3>
                    <p>Centre for Technology Excellence Sarawak</p>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
(function(){
    // ── Hash scroll ──
    (function(){
        var hash = window.location.hash;
        if (hash) {
            var t = document.querySelector(hash);
            if (t) setTimeout(function(){ t.scrollIntoView({behavior:'smooth',block:'start'}); }, 80);
        }
    })();

    // ── Course cards staggered reveal ──
    var cardObserver = new IntersectionObserver(function(entries) {
        entries.forEach(function(e) {
            if (e.isIntersecting) {
                var cards = e.target.querySelectorAll('.course-card');
                cards.forEach(function(c, i) {
                    setTimeout(function() { c.classList.add('reveal'); }, i * 80);
                });
                cardObserver.unobserve(e.target);
            }
        });
    }, { threshold: 0.1 });

    var courseGrid = document.querySelector('.course-grid');
    if (courseGrid) cardObserver.observe(courseGrid);

    // ── Animated stat counters ──
    var counterEls = document.querySelectorAll('[data-count]');
    if (counterEls.length) {
        var counterObserver = new IntersectionObserver(function(entries) {
            entries.forEach(function(e) {
                if (!e.isIntersecting) return;
                var el = e.target, target = parseInt(el.getAttribute('data-count'), 10);
                var start = null, dur = 1200;
                function tick(ts) {
                    if (!start) start = ts;
                    var p = Math.min((ts - start) / dur, 1);
                    el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3)));
                    if (p < 1) requestAnimationFrame(tick);
                }
                requestAnimationFrame(tick);
                counterObserver.unobserve(el);
            });
        }, { threshold: 0.4 });
        counterEls.forEach(function(el) { counterObserver.observe(el); });
    }

    // ── Scroll-driven gradient ──
    (function(){
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        var shell = document.querySelector('.public-shell');
        if (!shell) return;

        var TOP = [[13,15,21],[22,26,42],[31,35,54]];
        var BOT = [[31,42,82],[54,66,118],[91,52,39]];
        var ticking = false;

        function update() {
            ticking = false;
            var doc = document.documentElement;
            var max = Math.max(1, (document.body.scrollHeight || doc.scrollHeight) - window.innerHeight);
            var p = Math.min(Math.max(window.scrollY / max, 0), 1);

            for (var i = 0; i < 3; i++) {
                var ch = TOP[i].map(function(c, k) { return Math.round(c + (BOT[i][k] - c) * p); });
                shell.style.setProperty('--g' + (i + 1), 'rgb(' + ch.join(',') + ')');
            }
            document.body.style.setProperty('--glow-a', (0.04 + 0.08 * p).toFixed(3));
            document.body.style.setProperty('--glow-b', (0.06 + 0.05 * p).toFixed(3));
        }

        function onScroll() {
            if (!ticking) { ticking = true; requestAnimationFrame(update); }
        }

        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', onScroll, { passive: true });
        update();
    })();
})();
</script>

<script>
// ── Course catalogue: no-reload pagination / pills / search ──
(function () {
    if (!window.fetch) return;
    var grid = document.querySelector('.course-grid');
    var section = document.getElementById('courses');
    if (!grid || !section) return;
    var seq = 0;

    function setActivePill(url) {
        var pills = document.querySelectorAll('.pill-nav a');
        if (!pills.length) return;
        var cat = new URL(url, location.href).searchParams.get('cat') || '';
        pills.forEach(function (a) {
            var c = new URL(a.getAttribute('href'), location.href).searchParams.get('cat') || '';
            a.classList.toggle('active', c === cat);
        });
    }

    function withCurrentQ(rawUrl) {
        var u = new URL(rawUrl, location.href);
        var cur = new URL(location.href).searchParams.get('q');
        if (cur && !u.searchParams.get('q')) u.searchParams.set('q', cur);
        return u.href;
    }

    function loadUrl(rawUrl, replace, noScroll) {
        var url = new URL(rawUrl, location.href);
        url.searchParams.delete('ajax');
        var cleanUrl = url.href;
        var fetchUrl = cleanUrl + (cleanUrl.indexOf('?') > -1 ? '&' : '?') + 'ajax=1';
        var mySeq = ++seq;

        grid.style.transition = 'opacity .25s ease';
        grid.style.opacity = '.35';

        fetch(fetchUrl, { headers: { 'X-Requested-With': 'fetch' } })
            .then(function (r) { if (!r.ok) throw new Error('bad'); return r.text(); })
            .then(function (html) {
                if (mySeq !== seq) return;
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var newGrid = doc.querySelector('.course-grid');
                if (!newGrid) throw new Error('empty');
                var newPages = doc.querySelector('.pagination');
                var oldPages = document.querySelector('.pagination');
                if (oldPages) oldPages.remove();

                grid.replaceWith(newGrid);
                grid = newGrid;
                grid.style.opacity = '1';

                if (newPages) grid.insertAdjacentElement('afterend', newPages);

                var total = parseInt(grid.getAttribute('data-total') || '0', 10);
                var badge = document.querySelector('.section-badge .count');
                if (badge) badge.textContent = total;

                grid.querySelectorAll('.course-card').forEach(function (c, i) {
                    setTimeout(function () { c.classList.add('reveal'); }, i * 80);
                });

                setActivePill(cleanUrl);
                var state = { url: cleanUrl };
                if (replace) history.replaceState(state, '', cleanUrl);
                else history.pushState(state, '', cleanUrl);
                if (!noScroll) section.scrollIntoView({ behavior: 'smooth', block: 'start' });
            })
            .catch(function () { grid.style.opacity = '1'; });
    }

    document.addEventListener('click', function (e) {
        var pill = e.target.closest('.pill-nav a');
        if (pill) { e.preventDefault(); loadUrl(withCurrentQ(pill.href), false); return; }
        var page = e.target.closest('.pagination a.page-link');
        if (page) { e.preventDefault(); loadUrl(withCurrentQ(page.href), false); }
    });

    function runSearch(q, replace, scroll) {
        var url = new URL(location.pathname, location.href);
        q = (q || '').trim();
        if (q) url.searchParams.set('q', q); else url.searchParams.delete('q');
        url.searchParams.delete('p');
        loadUrl(url.href, replace, scroll);
    }

    var form = document.querySelector('.search-form');
    var input = form ? form.querySelector('.search-input') : null;
    var debounceTimer = null;
    if (input && form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            runSearch(input.value, false, false);
        });
        input.addEventListener('input', function () {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function () { runSearch(input.value, true, true); }, 300);
        });
    }

    window.addEventListener('popstate', function (e) {
        if (e.state && e.state.url) loadUrl(e.state.url, true);
    });
})();
</script>

<?php require_once IMS_ROOT . '/views/public_footer.php'; ?>
