<?php
/**
 * =========================================================
 * MOODIFY - SHARED WEBSITE FOOTER
 * File: includes/footer.php
 * =========================================================
 */

require_once __DIR__ . '/functions.php';

$currentYear = date('Y');
?>

    </main>

    <!-- ================================================
         WEBSITE FOOTER
    ================================================= -->

    <footer class="moodify-footer">

        <div class="container">

            <div class="row gy-4">

                <!-- BRAND INFORMATION -->
                <div class="col-lg-4 col-md-6">

                    <a
                        href="<?= e(url('index.php')) ?>"
                        class="footer-brand"
                    >

                        <span class="brand-icon">
                            <i class="fa-solid fa-heart-pulse"></i>
                        </span>

                        MOODIFY<span class="brand-dot">.</span>

                    </a>

                    <p class="footer-description">
                        Your daily dose of inspiration. Find meaningful
                        words, discover your emotions, and make every
                        day a little brighter.
                    </p>

                    <div class="footer-socials">

                        <a href="https://www.facebook.com/"
                           target="_blank"
                           rel="noopener noreferrer"
                           aria-label="Facebook">

                            <i class="fa-brands fa-facebook-f"></i>

                        </a>

                        <a href="https://www.instagram.com/"
                           target="_blank"
                           rel="noopener noreferrer"
                           aria-label="Instagram">

                            <i class="fa-brands fa-instagram"></i>

                        </a>

                        <a href="https://www.tiktok.com/"
                           target="_blank"
                           rel="noopener noreferrer"
                           aria-label="TikTok">

                            <i class="fa-brands fa-tiktok"></i>

                        </a>

                        <a href="https://www.whatsapp.com/"
                           target="_blank"
                           rel="noopener noreferrer"
                           aria-label="WhatsApp">

                            <i class="fa-brands fa-whatsapp"></i>

                        </a>

                    </div>

                </div>


                <!-- QUICK LINKS -->
                <div class="col-lg-2 col-md-6">

                    <h5 class="footer-heading">
                        Explore
                    </h5>

                    <ul class="footer-links">

                        <li>
                            <a href="<?= e(url('index.php')) ?>">
                                Home
                            </a>
                        </li>

                        <li>
                            <a href="<?= e(url('quotes.php')) ?>">
                                Explore Quotes
                            </a>
                        </li>

                        <li>
                            <a href="<?= e(url('mood.php')) ?>">
                                Check Your Mood
                            </a>
                        </li>

                        <li>
                            <a href="<?= e(url('register.php')) ?>">
                                Join MOODIFY
                            </a>
                        </li>

                    </ul>

                </div>


                <!-- ACCOUNT LINKS -->
                <div class="col-lg-3 col-md-6">

                    <h5 class="footer-heading">
                        Your Account
                    </h5>

                    <ul class="footer-links">

                        <?php if (isLoggedIn()): ?>

                            <li>
                                <a href="<?= e(url('dashboard.php')) ?>">
                                    Dashboard
                                </a>
                            </li>

                            <li>
                                <a href="<?= e(url('favorites.php')) ?>">
                                    My Favourites
                                </a>
                            </li>

                            <li>
                                <a href="<?= e(url('mood-history.php')) ?>">
                                    Mood History
                                </a>
                            </li>

                        <?php else: ?>

                            <li>
                                <a href="<?= e(url('login.php')) ?>">
                                    Login
                                </a>
                            </li>

                            <li>
                                <a href="<?= e(url('register.php')) ?>">
                                    Create Account
                                </a>
                            </li>

                        <?php endif; ?>

                    </ul>

                </div>


                <!-- ABOUT -->
                <div class="col-lg-3 col-md-6">

                    <h5 class="footer-heading">
                        Our Mission
                    </h5>

                    <p class="footer-description">

                        We believe the right words at the right time
                        can inspire positive change.

                    </p>

                    <p class="footer-highlight">

                        <i class="fa-solid fa-heart"></i>
                        Your feelings matter.

                    </p>

                </div>

            </div>


            <!-- FOOTER BOTTOM -->
            <div class="footer-bottom">

                <div class="row align-items-center gy-2">

                    <div class="col-md-6">

                        <p class="copyright-text">

                            &copy; <?= e($currentYear) ?>

                            <strong>MOODIFY</strong>.

                            All rights reserved.

                        </p>

                    </div>

                    <div class="col-md-6 text-md-end">

                        <p class="footer-tagline">

                            Made with
                            <i class="fa-solid fa-heart text-danger"></i>
                            for every mood.

                        </p>

                    </div>

                </div>

            </div>

        </div>

    </footer>


    <!-- ================================================
         JAVASCRIPT LIBRARIES
    ================================================= -->

    <!-- Bootstrap JavaScript -->
    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
    </script>

    <!-- MOODIFY Custom JavaScript -->
    <script
        src="<?= e(url('assets/js/app.js')) ?>">
    </script>

</body>
</html>
```