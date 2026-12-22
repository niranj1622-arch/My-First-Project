<?php
/**
 * SkillSwap - Shared HTML Footer
 */
?>
    </main>

    <!-- Shared Footer -->
    <footer class="footer-custom mt-auto py-5 border-top">
        <div class="container">
            <div class="row gy-4">
                <div class="col-lg-4">
                    <a class="navbar-brand d-flex align-items-center mb-3" href="index.php">
                        <div class="brand-icon me-2">
                            <i class="fa-solid fa-arrows-rotate text-gradient"></i>
                        </div>
                        <span class="brand-text">Skill<span class="text-primary-gradient">Swap</span></span>
                    </a>
                    <p class="text-muted text-sm pe-lg-4">A premium decentralised learning network where users swap their skills, build reputations, and grow collaboratively without the friction of monetary exchanges.</p>
                    <div class="d-flex gap-3 mt-3">
                        <a href="#" class="social-link"><i class="fa-brands fa-github"></i></a>
                        <a href="#" class="social-link"><i class="fa-brands fa-linkedin-in"></i></a>
                        <a href="#" class="social-link"><i class="fa-brands fa-twitter"></i></a>
                    </div>
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <h6 class="fw-bold mb-3 text-dark">Platform</h6>
                    <ul class="list-unstyled d-flex flex-column gap-2 text-sm">
                        <li><a href="search.php" class="footer-link">Browse Skills</a></li>
                        <li><a href="dashboard.php" class="footer-link">Dashboard</a></li>
                        <li><a href="register.php" class="footer-link">Create Account</a></li>
                        <li><a href="login.php" class="footer-link">Login Portal</a></li>
                    </ul>
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <h6 class="fw-bold mb-3 text-dark">Company</h6>
                    <ul class="list-unstyled d-flex flex-column gap-2 text-sm">
                        <li><a href="index.php#about" class="footer-link">About Us</a></li>
                        <li><a href="index.php#faq" class="footer-link">FAQs & Support</a></li>
                        <li><a href="#" class="footer-link">Careers</a></li>
                        <li><a href="#" class="footer-link">Privacy Policy</a></li>
                    </ul>
                </div>
                <div class="col-md-6 col-lg-4">
                    <h6 class="fw-bold mb-3 text-dark">Contact Support</h6>
                    <p class="text-muted text-sm mb-3">Have questions? Reach out to our technical support team anytime.</p>
                    <div class="d-flex gap-2 text-sm text-muted mb-2">
                        <i class="fa-regular fa-envelope mt-1 text-primary"></i>
                        <span>support@skillswap.com</span>
                    </div>
                    <div class="d-flex gap-2 text-sm text-muted">
                        <i class="fa-solid fa-phone mt-1 text-primary"></i>
                        <span>+1 (555) 019-2834</span>
                    </div>
                </div>
            </div>
            <div class="border-top mt-4 pt-4 d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                <span class="text-xs text-muted">&copy; <?php echo date('Y'); ?> SkillSwap. All rights reserved. Built for Academic Project Showcase.</span>
                <span class="text-xs text-muted">Designed and Coded with <i class="fa-solid fa-heart text-danger"></i>.</span>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 Toast Container for Live Alerts -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1060;">
        <div id="liveToast" class="toast align-items-center border-0 shadow" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body d-flex align-items-center gap-2">
                    <i id="toastIcon" class="fa-solid"></i>
                    <span id="toastMsg"></span>
                </div>
                <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Chart.js CDN for analytics -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Custom JS -->
    <script src="<?php echo is_admin() && strpos($_SERVER['PHP_SELF'], '/admin/') !== false ? '../assets/js/main.js' : 'assets/js/main.js'; ?>"></script>
</body>
</html>
