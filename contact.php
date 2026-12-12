<?php
/**
 * Contact Page — Inquiries & Extension Support
 */

declare(strict_types=1);

$pageTitle = 'Contact — AgriPulse Weather & Spray Advisory';
$activePage = 'contact';

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <h1>Contact &amp; Agricultural Support</h1>
        <p>Reach out for KVK onboarding, IMD API integration, or technical support with your farm account.</p>
    </div>
</section>

<section class="section">
    <div class="container grid-2">
        <div class="card">
            <h2>Send a Message</h2>
            <p class="text-muted">All inquiries are stored securely and reviewed by platform administrators.</p>

            <div id="contactAlert" class="alert is-hidden" role="alert"></div>

            <form id="contactForm" novalidate>
                <?= csrfField() ?>

                <div class="form-group">
                    <label class="form-label" for="contactName">Full Name <span class="required-mark">*</span></label>
                    <input class="form-control" type="text" id="contactName" name="name" required maxlength="120" placeholder="Enter your full name">
                    <span class="field-error" data-error-for="name"></span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="contactEmail">Email Address <span class="required-mark">*</span></label>
                    <input class="form-control" type="email" id="contactEmail" name="email" required maxlength="191" placeholder="you@example.com">
                    <span class="field-error" data-error-for="email"></span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="contactSubject">Subject <span class="required-mark">*</span></label>
                    <input class="form-control" type="text" id="contactSubject" name="subject" required maxlength="180" placeholder="e.g., Village location request or advisory feedback">
                    <span class="field-error" data-error-for="subject"></span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="contactMessage">Message <span class="required-mark">*</span></label>
                    <textarea class="form-control" id="contactMessage" name="message" required maxlength="3000" placeholder="Describe how we can help..."></textarea>
                    <span class="field-error" data-error-for="message"></span>
                </div>

                <button type="submit" id="contactSubmitBtn" class="btn btn-primary btn-block">Submit Inquiry</button>
            </form>
        </div>

        <div class="card">
            <h2>Extension &amp; Technical Desk</h2>
            <p class="text-muted">For urgent field pest outbreaks or chemical dosage questions, always consult your nearest Krishi Vigyan Kendra (KVK) or state agriculture officer.</p>

            <div class="form-section-title">Support Channels</div>
            <p><strong>Email:</strong> support@agripulse.local</p>
            <p><strong>Weather Sources:</strong> Open-Meteo &amp; IMD Agromet (when enabled)</p>
            <p><strong>Portal Hours:</strong> 24/7 Automated Weather &amp; Rule Evaluation</p>

            <div class="alert alert-info" style="margin-top:1.5rem;">
                <strong>Safety Note:</strong> AgriPulse evaluates meteorological suitability (wind, rain, temperature, ET&#8320;). Always verify official pesticide labels before any spray operation.
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
