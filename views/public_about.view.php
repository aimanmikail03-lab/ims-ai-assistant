<?php
$pageTitle = 'About ITOP — CENTEXS';
$extraCss = <<<CSS
<style>
    .about-hero {
        position: relative; min-height: 100vh; overflow: hidden;
        background: linear-gradient(120deg, #0d0f15 0%, #161a2a 55%, #1f2336 100%);
        padding: 96px 24px 48px; display: flex; align-items: center; justify-content: center;
    }
    .about-hero::before {
        content: ""; position: absolute; inset: -20px;
        background-image: url('/ims/pic/centex1.jpg');
        background-size: cover; background-position: center;
        filter: blur(4px) brightness(0.55);
        transform: scale(1.04); pointer-events: none;
    }
    .about-hero::after {
        content: ""; position: absolute; inset: 0;
        background: linear-gradient(120deg, rgba(13,15,21,0.85) 0%, rgba(22,26,42,0.78) 55%, rgba(31,35,54,0.85) 100%);
        pointer-events: none;
    }
    .about-hero-content {
        position: relative; z-index: 2;
        max-width: 880px; text-align: center;
        animation: heroIn 1s cubic-bezier(.4,0,.2,1) both;
    }
    @keyframes heroIn {
        from { opacity:0; transform:translateY(24px); }
        to   { opacity:1; transform:translateY(0); }
    }
    .about-hero-content h1 {
        font-family: var(--font-heading);
        font-size: clamp(2.8rem, 5vw, 4.4rem); line-height: 1.04;
        letter-spacing: -0.04em; color: #ffffff; margin-bottom: 16px; font-weight: 800;
    }
    .about-hero-content p {
        font-size: 1.05rem; color: rgba(255,255,255,0.78); line-height: 1.75;
        max-width: 620px; margin: 0 auto;
    }
    .about-section { background-image: url('/ims/pic/centex1.jpg'); }
    .about-logo-row { position:relative; overflow:hidden; display:flex; align-items:center; gap:36px; margin:44px 0 0; flex-wrap:wrap; padding:56px 44px; border-radius:20px; border:none; isolation:isolate; }
    .about-logo-row::before { content:""; position:absolute; inset:0; background-image:url('/ims/pic/centex4.jpg'); background-size:cover; background-position:center; filter:brightness(0.6) blur(8px); z-index:-1; }
    .about-logo-row img { max-width:140px; opacity:0.95; }
    .about-logo-row h3 { font-size:1.2rem; font-weight:700; color:#ffffff; margin-bottom:4px; text-shadow:0 2px 16px rgba(0,0,0,0.7); }
    .about-logo-row p { font-size:0.8rem; color:rgba(255,255,255,0.6); margin-bottom:0; line-height:1.5; letter-spacing:0.04em; text-transform:uppercase; text-shadow:0 2px 12px rgba(0,0,0,0.6); }
    .pillar-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:20px; margin-top:24px; }
    .pillar-card { position:relative; overflow:hidden; border-radius:20px; background-size:cover; background-position:center; border:none; transition:all 0.4s cubic-bezier(.4,0,.2,1); min-height:260px; display:flex; align-items:flex-end; }
    .pillar-card:hover { transform:translateY(-5px); }
    .pillar-card .pillar-overlay { position:absolute; inset:0; background:linear-gradient(transparent 30%, rgba(0,0,0,0.85)); pointer-events:none; }
    .pillar-card .pillar-content { position:relative; z-index:1; padding:22px 24px; width:100%; }
    .pillar-card .num { font-size:0.7rem; font-weight:700; color:#E85D04; text-transform:uppercase; letter-spacing:0.08em; margin-bottom:3px; }
    .pillar-card .num i { margin-right:4px; }
    .pillar-card h4 { font-size:1rem; font-weight:700; color:#fff; margin-bottom:3px; }
    .pillar-card .tagline { font-size:0.85rem; color:rgba(255,255,255,0.6); line-height:1.4; }
</style>
CSS;
require_once IMS_ROOT . '/views/public_header.php'; ?>

<div class="public-shell">
    <section class="about-hero">
        <div class="about-hero-content">
            <h1>About ITOP</h1>
            <p>Discover how the Industry Tech Outreach Program is building Sarawak's digital workforce through practical training and innovation.</p>
        </div>
    </section>

    <div class="section-shell">
        <div class="section-panel about-section section-anchor">
            <div class="section-inner" style="padding:64px 0;">
                <div class="section-grid" style="margin-bottom:40px;">
                    <div class="info-card reveal-left delay-1">
                        <div style="font-size:28px;color:#E85D04;margin-bottom:10px;"><i class="fa fa-eye"></i></div>
                        <h3>Our Vision</h3>
                        <p style="font-size:1.3rem;font-weight:700;color:#111827;line-height:1.3;">A skilled workforce for Sarawak's future</p>
                    </div>
                    <div class="info-card reveal-right delay-1">
                        <div style="font-size:28px;color:#E85D04;margin-bottom:10px;"><i class="fa fa-bullseye"></i></div>
                        <h3>Our Mission</h3>
                        <p style="font-size:1.3rem;font-weight:700;color:#111827;line-height:1.3;">Making tech training accessible to all</p>
                    </div>
                </div>

                <h3 style="font-size:1.2rem;font-weight:700;color:#111827;margin-top:40px;margin-bottom:4px;">Core Pillars</h3>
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

                <div class="about-logo-row reveal-y">
                    <img src="/ims/public/assets/logo.png" alt="CENTEXS">
                    <div>
                        <h3><i class="fa fa-crown" style="color:#E85D04;"></i> Powered by CENTEXS</h3>
                        <p>Centre for Technology Excellence Sarawak</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once IMS_ROOT . '/views/public_footer.php'; ?>
