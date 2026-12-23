

</main>

<footer class="site-footer">
    <div class="container footer-content">

        <!-- Brand section -->
        <div class="footer-brand">
            <a href="<?= e(url('index.php')) ?>" class="logo footer-logo">
                Franchise<span>Nepal</span>
            </a>

            <p>
                Discover business opportunities across Nepal.
                Connect with franchise brands and take the next step
                towards building your business.
            </p>
        </div>

        <!-- Explore links -->
        <div class="footer-links">
            <h4>Explore</h4>
            <a href="<?= e(url('index.php')) ?>">Home</a>
            <a href="<?= e(url('pages/explore.php')) ?>">Explore Franchises</a>
            <a href="<?= e(url('about.php')) ?>">About Us</a>
            <a href="<?= e(url('contact.php')) ?>">Contact Us</a>
        </div>

        <!-- Account links -->
        <div class="footer-links">
            <h4>My Account</h4>

            <?php if (isLoggedIn()): ?>
                <?php if ((currentUser()['role'] ?? '') === 'admin'): ?>
                    <a href="<?= e(url('admin/index.php')) ?>">Admin Dashboard</a>
                <?php else: ?>
                    <a href="<?= e(url('pages/dashboard.php')) ?>">My Dashboard</a>
                <?php endif; ?>

                <a href="<?= e(url('logout.php')) ?>">Logout</a>
            <?php else: ?>
                <a href="<?= e(url('login.php')) ?>">Login</a>
                <a href="<?= e(url('register.php')) ?>">Create Account</a>
            <?php endif; ?>
        </div>

    </div>

    <div class="copyright">
        <div class="container">
            <p>
                © <?= date('Y') ?> Franchise Nepal.
                All rights reserved.
            </p>
        </div>
    </div>
</footer>

<script src="<?= e(url('assets/js/script.js')) ?>"></script>

</body>
</html>
