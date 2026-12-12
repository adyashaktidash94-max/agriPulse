<?php
/**
 * Shared Public & Auth Page Footer
 */

declare(strict_types=1);
?>
    </main>

    <footer class="site-footer">
        <div class="container footer-grid">
            <div class="footer-brand">
                <div class="brand brand-footer">
                    <span class="brand-icon" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                            <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
                        </svg>
                    </span>
                    <strong>AgriPulse Advisory</strong>
                </div>
                <p class="footer-copy">
                    Precision weather, spray-window, irrigation, and frost advisories tailored to your crop growth stage.
                </p>
            </div>

            <div>
                <h3 class="footer-heading">Platform</h3>
                <ul class="footer-links">
                    <li><a href="<?= e(appUrl('index.php')) ?>">Home</a></li>
                    <li><a href="<?= e(appUrl('about.php')) ?>">Architecture &amp; Sources</a></li>
                    <li><a href="<?= e(appUrl('register.php')) ?>">Farmer Registration</a></li>
                    <li><a href="<?= e(appUrl('login.php')) ?>">Portal Sign In</a></li>
                </ul>
            </div>

            <div>
                <h3 class="footer-heading">Advisory Standards</h3>
                <ul class="footer-links">
                    <li><a href="<?= e(appUrl('about.php#weather-sources')) ?>">Open-Meteo &amp; IMD Data</a></li>
                    <li><a href="<?= e(appUrl('about.php#agronomy-governance')) ?>">Expert-Reviewed Rules</a></li>
                    <li><a href="<?= e(appUrl('contact.php')) ?>">Support &amp; KVK Contact</a></li>
                </ul>
            </div>
        </div>

        <div class="container footer-bottom">
            <p>&copy; <?= date('Y') ?> AgriPulse Crop-Specific Weather &amp; Spray Advisory. All pesticide applications must follow official product labels and local agricultural extension advice.</p>
        </div>
    </footer>

    <script src="<?= e(appUrl('public/js/main.js')) ?>" defer></script>
</body>
</html>
