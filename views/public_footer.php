<footer class="footer">
    <div class="footer-grid">
        <div>
            <div class="footer-brand">
                <div class="footer-logo-icon"></div>
                ITOP
            </div>
            <p class="footer-desc">Empowering the workforce with cutting-edge technology and digital skills training across the region.</p>
            <div class="footer-socials">
                <a href="#" class="social-icon"><i class="fa-solid fa-globe"></i></a>
                <a href="#" class="social-icon"><i class="fa-solid fa-share-nodes"></i></a>
                <a href="#" class="social-icon"><i class="fa-solid fa-graduation-cap"></i></a>
            </div>
        </div>
        
        <div>
            <div class="footer-heading">PROGRAMS</div>
            <ul class="footer-links">
                <li><a href="/ims/public/courses.php">All Courses</a></li>
                <li><a href="#">Corporate Training</a></li>
                <li><a href="#">Certifications</a></li>
                <li><a href="#">Bootcamps</a></li>
            </ul>
        </div>
        
        <div>
            <div class="footer-heading">PLATFORM</div>
            <ul class="footer-links">
                <li><a href="/ims/public/about.php">About ITOP</a></li>
                <li><a href="#">Instructors</a></li>
                <li><a href="#">Help Center</a></li>
                <li><a href="#">Contact Us</a></li>
            </ul>
        </div>
        
        <div>
            <div class="footer-heading">LEGAL</div>
            <ul class="footer-links">
                <li><a href="#">Privacy Policy</a></li>
                <li><a href="#">Terms of Service</a></li>
                <li><a href="#">Refund Policy</a></li>
                <li><a href="#">Accessibility</a></li>
            </ul>
        </div>
    </div>
    
    <div class="footer-bottom">
        <div>&copy; <?= date('Y') ?> Industry Tech Outreach Program. All rights reserved.</div>
    </div>
</footer>

<script>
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
