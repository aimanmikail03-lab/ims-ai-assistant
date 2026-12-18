    </div><!-- /page-content -->
</div><!-- /main -->
</div><!-- /layout -->

<?php require_once __DIR__ . '/ai_widget.php'; ?>
<script src="/ims/public/assets/ai/chat_widget.js" defer></script>

<script>
// Close modals on backdrop click
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-backdrop')) {
        e.target.classList.remove('open');
    }
});
// Close modal buttons
document.querySelectorAll('.modal-close, [data-modal-close]').forEach(btn => {
    btn.addEventListener('click', function() {
        this.closest('.modal-backdrop').classList.remove('open');
    });
});
// Open modal buttons
document.querySelectorAll('[data-modal-open]').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById(this.dataset.modalOpen).classList.add('open');
    });
});

const SIDEBAR_STATE_KEY = 'imsSidebarState';

function applySidebarState(state) {
    const sidenav = document.getElementById('mySidenav');
    const main = document.getElementById('main');
    const overlay = document.getElementById('sidebarOverlay');
    if (!sidenav || !main || !overlay) return;
    if (state === 'open') {
        sidenav.classList.remove('closed');
        sidenav.classList.add('open');
        main.classList.remove('sidebar-closed');
        overlay.classList.add('active');
    } else {
        sidenav.classList.add('closed');
        sidenav.classList.remove('open');
        main.classList.add('sidebar-closed');
        overlay.classList.remove('active');
    }
}

function setSidebarState(state) {
    localStorage.setItem(SIDEBAR_STATE_KEY, state);
    applySidebarState(state);
}

function initSidebarState() {
    const stored = localStorage.getItem(SIDEBAR_STATE_KEY);
    const state = stored === 'open' ? 'open' : 'closed';
    applySidebarState(state);
}

function openNav() {
    setSidebarState('open');
}

function closeNav() {
    setSidebarState('closed');
}

window.addEventListener('DOMContentLoaded', initSidebarState);

const sidebarOverlayElement = document.getElementById('sidebarOverlay');
if (sidebarOverlayElement) {
    sidebarOverlayElement.addEventListener('click', closeNav);
}

// ── Scroll-reveal ──
var revealObserver = new IntersectionObserver(function(entries) {
    entries.forEach(function(e) {
        if (e.isIntersecting) {
            e.target.classList.add('revealed');
            revealObserver.unobserve(e.target);
        }
    });
}, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });
document.querySelectorAll('.reveal-y, .reveal-scale, .reveal-left, .reveal-right').forEach(function(el) {
    revealObserver.observe(el);
});
</script>
</body>
</html>
