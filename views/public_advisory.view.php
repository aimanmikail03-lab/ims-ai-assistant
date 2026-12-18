<?php
$pageTitle = 'ITOP Advisory — CENTEXS';
$extraCss = <<<CSS
<style>
    .adv-hero {
        position: relative; min-height: 100vh; overflow: hidden;
        background: linear-gradient(120deg, #0d0f15 0%, #161a2a 55%, #1f2336 100%);
        padding: 96px 24px 48px; display: flex; align-items: center; justify-content: center;
    }
    .adv-hero::before {
        content: ""; position: absolute; inset: -20px;
        background-image: url('/ims/pic/centex2.jpg');
        background-size: cover; background-position: center;
        filter: blur(4px) brightness(0.55);
        transform: scale(1.04); pointer-events: none;
    }
    .adv-hero::after {
        content: ""; position: absolute; inset: 0;
        background: linear-gradient(120deg, rgba(13,15,21,0.85) 0%, rgba(22,26,42,0.78) 55%, rgba(31,35,54,0.85) 100%);
        pointer-events: none;
    }
    .adv-hero-content {
        position: relative; z-index: 2;
        max-width: 880px; text-align: center;
        animation: heroIn 1s cubic-bezier(.4,0,.2,1) both;
    }
    @keyframes heroIn {
        from { opacity:0; transform:translateY(24px); }
        to   { opacity:1; transform:translateY(0); }
    }
    .adv-hero-content h1 {
        font-family: var(--font-heading);
        font-size: clamp(2.8rem, 5vw, 4.4rem); line-height: 1.04;
        letter-spacing: -0.04em; color: #ffffff; margin-bottom: 16px; font-weight: 800;
    }
    .adv-hero-content p {
        font-size: 1.05rem; color: rgba(255,255,255,0.78); line-height: 1.75;
        max-width: 620px; margin: 0 auto;
    }
    .adv-section { background-image: url('/ims/pic/centex2.jpg'); }
    .offer-card { border:none; border-radius:20px; overflow:hidden; transition:all 0.4s cubic-bezier(.4,0,.2,1); display:flex; flex-direction:column; }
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
    .advisory-subheading { font-size:1.35rem; font-weight:700; margin-top:44px; margin-bottom:24px; letter-spacing:-0.02em; line-height:1.3; color:#111827; }
</style>
CSS;
require_once IMS_ROOT . '/views/public_header.php'; ?>

<div class="public-shell">
    <section class="adv-hero">
        <div class="adv-hero-content">
            <h1>ITOP Advisory Services</h1>
            <p>Strategic guidance and digital transformation consulting for organizations across Sarawak.</p>
        </div>
    </section>

    <div class="section-shell">
        <div class="section-panel adv-section section-anchor">
            <div class="section-inner" style="padding:64px 0;">
                <h2 class="section-heading reveal-y" style="margin-bottom:32px;">Empowering Your Digital Journey</h2>

                <h3 class="advisory-subheading reveal-y delay-2">Our Advisory Offerings</h3>
                <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:22px;">
                    <div class="offer-card reveal-left delay-2">
                        <div class="offer-img-wrap">
                            <img class="offer-img" src="/ims/pic/advisory-readiness.jpg" alt="Digital Readiness Assessment">
                            <span class="offer-tag readiness"><i class="fa fa-clipboard-check"></i> Digital Readiness</span>
                            <div class="offer-overlay">
                                <h3>Digital Readiness Assessment</h3>
                                <a href="#" class="offer-link">Read More <i class="fa fa-arrow-right"></i></a>
                            </div>
                        </div>
                    </div>
                    <div class="offer-card reveal-right delay-2">
                        <div class="offer-img-wrap">
                            <img class="offer-img" src="/ims/pic/advisory-planning.jpg" alt="Strategic IT Planning">
                            <span class="offer-tag planning"><i class="fa fa-sitemap"></i> IT Planning</span>
                            <div class="offer-overlay">
                                <h3>Strategic IT Planning</h3>
                                <a href="#" class="offer-link">Read More <i class="fa fa-arrow-right"></i></a>
                            </div>
                        </div>
                    </div>
                    <div class="offer-card reveal-left delay-3">
                        <div class="offer-img-wrap">
                            <img class="offer-img" src="/ims/pic/advisory-cyber.jpg" alt="Cybersecurity Governance">
                            <span class="offer-tag cyber"><i class="fa fa-shield-halved"></i> Cybersecurity</span>
                            <div class="offer-overlay">
                                <h3>Cybersecurity Governance</h3>
                                <a href="#" class="offer-link">Read More <i class="fa fa-arrow-right"></i></a>
                            </div>
                        </div>
                    </div>
                    <div class="offer-card reveal-right delay-3">
                        <div class="offer-img-wrap">
                            <img class="offer-img" src="/ims/pic/advisory-workforce.jpg" alt="Workforce Upskilling Strategy">
                            <span class="offer-tag workforce"><i class="fa fa-users-gear"></i> Workforce</span>
                            <div class="offer-overlay">
                                <h3>Workforce Upskilling Strategy</h3>
                                <a href="#" class="offer-link">Read More <i class="fa fa-arrow-right"></i></a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="reveal-y delay-3" style="margin-top:44px;padding:32px 36px;background:linear-gradient(135deg,#E85D04 0%,#FF7A20 100%);border-radius:22px;color:#fff;display:flex;align-items:center;justify-content:space-between;gap:24px;flex-wrap:wrap;box-shadow:0 18px 44px rgba(232,93,4,0.28);">
                    <div>
                        <h3 style="font-size:1.2rem;font-weight:700;margin-bottom:4px;"><i class="fa fa-handshake"></i> Partner With Us</h3>
                        <p style="font-size:0.92rem;color:rgba(255,255,255,0.92);margin-bottom:0;">Our team of seasoned industry experts and technology consultants are ready to assist you.</p>
                    </div>
                    <a href="/ims/public/courses.php#courses" class="btn-light">Explore Our Training Programs <i class="fa fa-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once IMS_ROOT . '/views/public_footer.php'; ?>
