<?php
$pageTitle = 'Industry Insights — CENTEXS';
$extraCss = <<<CSS
<style>
    .ins-hero {
        position: relative; min-height: 100vh; overflow: hidden;
        background: linear-gradient(120deg, #0d0f15 0%, #161a2a 55%, #1f2336 100%);
        padding: 96px 24px 48px; display: flex; align-items: center; justify-content: center;
    }
    .ins-hero::before {
        content: ""; position: absolute; inset: -20px;
        background-image: url('/ims/pic/centex3.jpg');
        background-size: cover; background-position: center;
        filter: blur(4px) brightness(0.55);
        transform: scale(1.04); pointer-events: none;
    }
    .ins-hero::after {
        content: ""; position: absolute; inset: 0;
        background: linear-gradient(120deg, rgba(13,15,21,0.85) 0%, rgba(22,26,42,0.78) 55%, rgba(31,35,54,0.85) 100%);
        pointer-events: none;
    }
    .ins-hero-content {
        position: relative; z-index: 2;
        max-width: 880px; text-align: center;
        animation: heroIn 1s cubic-bezier(.4,0,.2,1) both;
    }
    @keyframes heroIn {
        from { opacity:0; transform:translateY(24px); }
        to   { opacity:1; transform:translateY(0); }
    }
    .ins-hero-content h1 {
        font-family: var(--font-heading);
        font-size: clamp(2.8rem, 5vw, 4.4rem); line-height: 1.04;
        letter-spacing: -0.04em; color: #ffffff; margin-bottom: 16px; font-weight: 800;
    }
    .ins-hero-content p {
        font-size: 1.05rem; color: rgba(255,255,255,0.78); line-height: 1.75;
        max-width: 620px; margin: 0 auto;
    }
    .ins-section { background-image: url('/ims/pic/centex3.jpg'); }
</style>
CSS;
require_once IMS_ROOT . '/views/public_header.php'; ?>

<div class="public-shell">
    <section class="ins-hero">
        <div class="ins-hero-content">
            <h1>Industry Insights & Research</h1>
            <p>Discover the latest trends, research, and thought leadership in technology and digital skills.</p>
        </div>
    </section>

    <div class="section-shell">
        <div class="section-panel ins-section section-anchor">
            <div class="section-inner" style="padding:64px 0;">
                <h2 class="section-heading reveal-y">Latest Publications</h2>
                <p class="section-copy reveal-y delay-1">Research, future-focused perspectives, and practical guidance on digital skills, infrastructure, and innovation.</p>

                <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:22px;margin-top:24px;">
                    <div class="reveal-y delay-1" style="background:#fff;border:1px solid #ececec;border-radius:20px;overflow:hidden;transition:all 0.4s cubic-bezier(.4,0,.2,1);display:flex;flex-direction:column;">
                        <div style="padding:22px 22px 14px;">
                            <span style="font-size:0.7rem;text-transform:uppercase;letter-spacing:0.1em;font-weight:700;padding:4px 12px;border-radius:999px;display:inline-block;margin-bottom:12px;background:rgba(139,92,246,0.12);color:#7C3AED;"><i class="fa fa-brain"></i> Artificial Intelligence</span>
                            <h3 style="font-size:1rem;font-weight:700;color:#111827;margin-bottom:6px;line-height:1.4;">The Future of AI in Sarawak's Public Sector</h3>
                            <p style="font-size:0.88rem;color:#6b7280;line-height:1.65;margin-bottom:0;">An exploration of how machine learning and generative AI can streamline government services and improve citizen engagement.</p>
                        </div>
                        <a href="#" style="display:flex;align-items:center;gap:6px;font-size:0.85rem;font-weight:600;color:#E85D04;padding:14px 22px;border-top:1px solid #ececec;text-decoration:none;transition:all 0.25s;margin-top:auto;">Read Article <i class="fa fa-arrow-right"></i></a>
                    </div>
                    <div class="reveal-y delay-2" style="background:#fff;border:1px solid #ececec;border-radius:20px;overflow:hidden;transition:all 0.4s cubic-bezier(.4,0,.2,1);display:flex;flex-direction:column;">
                        <div style="padding:22px 22px 14px;">
                            <span style="font-size:0.7rem;text-transform:uppercase;letter-spacing:0.1em;font-weight:700;padding:4px 12px;border-radius:999px;display:inline-block;margin-bottom:12px;background:rgba(59,130,246,0.12);color:#2563EB;"><i class="fa fa-tower-cell"></i> Digital Infrastructure</span>
                            <h3 style="font-size:1rem;font-weight:700;color:#111827;margin-bottom:6px;line-height:1.4;">Bridging the Digital Divide: 5G and Beyond</h3>
                            <p style="font-size:0.88rem;color:#6b7280;line-height:1.65;margin-bottom:0;">Examining the impact of advanced connectivity on rural development and remote working capabilities in East Malaysia.</p>
                        </div>
                        <a href="#" style="display:flex;align-items:center;gap:6px;font-size:0.85rem;font-weight:600;color:#E85D04;padding:14px 22px;border-top:1px solid #ececec;text-decoration:none;transition:all 0.25s;margin-top:auto;">Read Article <i class="fa fa-arrow-right"></i></a>
                    </div>
                    <div class="reveal-y delay-3" style="background:#fff;border:1px solid #ececec;border-radius:20px;overflow:hidden;transition:all 0.4s cubic-bezier(.4,0,.2,1);display:flex;flex-direction:column;">
                        <div style="padding:22px 22px 14px;">
                            <span style="font-size:0.7rem;text-transform:uppercase;letter-spacing:0.1em;font-weight:700;padding:4px 12px;border-radius:999px;display:inline-block;margin-bottom:12px;background:rgba(239,68,68,0.12);color:#DC2626;"><i class="fa fa-shield-halved"></i> Cybersecurity</span>
                            <h3 style="font-size:1rem;font-weight:700;color:#111827;margin-bottom:6px;line-height:1.4;">2025 Threat Landscape Report</h3>
                            <p style="font-size:0.88rem;color:#6b7280;line-height:1.65;margin-bottom:0;">A comprehensive analysis of emerging cyber threats targeting SMEs and how organizations can fortify their defenses.</p>
                        </div>
                        <a href="#" style="display:flex;align-items:center;gap:6px;font-size:0.85rem;font-weight:600;color:#E85D04;padding:14px 22px;border-top:1px solid #ececec;text-decoration:none;transition:all 0.25s;margin-top:auto;">Read Article <i class="fa fa-arrow-right"></i></a>
                    </div>
                </div>

                <div class="reveal-y delay-3" style="margin-top:24px;padding:22px 26px;background:#fff;border:1px solid #ececec;border-radius:20px;display:flex;align-items:center;gap:18px;flex-wrap:wrap;">
                    <i class="fa fa-file-lines" style="font-size:30px;color:#E85D04;flex-shrink:0;"></i>
                    <div style="flex:1;">
                        <h4 style="font-size:1rem;font-weight:700;color:#111827;margin-bottom:2px;">Research & Whitepapers</h4>
                        <p style="font-size:0.88rem;color:#6b7280;margin-bottom:0;line-height:1.6;">Our dedicated research division collaborates with leading academic institutions and tech giants to produce in-depth whitepapers on the state of the digital economy. These reports are available exclusively to ITOP registered participants and enterprise partners.</p>
                    </div>
                </div>

                <div class="reveal-y delay-3" style="margin-top:28px;padding:30px 34px;background:linear-gradient(135deg,#E85D04 0%,#FF7A20 100%);border-radius:22px;color:#fff;display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap;box-shadow:0 18px 44px rgba(232,93,4,0.25);">
                    <div>
                        <h3 style="font-size:1.15rem;font-weight:700;"><i class="fa fa-envelope-open-text"></i> Subscribe to our Newsletter</h3>
                        <p style="font-size:0.9rem;color:rgba(255,255,255,0.85);margin-bottom:0;">Get the latest insights delivered straight to your inbox.</p>
                    </div>
                    <form onsubmit="event.preventDefault();" style="display:flex;gap:10px;flex-wrap:wrap;">
                        <input type="email" placeholder="Enter your email" required style="padding:11px 16px;border-radius:999px;border:1px solid rgba(255,255,255,0.35);background:rgba(255,255,255,0.15);color:#fff;font:inherit;font-size:0.9rem;min-width:230px;outline:none;">
                        <button type="submit" style="padding:11px 20px;border-radius:999px;background:#fff;color:#E85D04;border:0;font-weight:600;cursor:pointer;transition:all 0.3s;box-shadow:0 6px 16px rgba(0,0,0,0.15);">Subscribe <i class="fa fa-paper-plane"></i></button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once IMS_ROOT . '/views/public_footer.php'; ?>
