<?php
/**
 * About Us Page
 * Ishan Kirana Store
 */

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'About Ishan Kirana';

require __DIR__ . '/includes/header.php';
?>

<div class="row g-5 align-items-center mb-5">
    <div class="col-lg-6">
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-pill fw-bold mb-3">
            <i class="bi bi-shop me-1"></i> Established Neighbourhood Kirana
        </span>
        <h1 class="display-6 fw-bold text-dark mb-3">Traditional Quality Sourcing, Powered By Modern Web Engineering</h1>
        <p class="lead text-secondary mb-3">
            <strong>Ishan Kirana</strong> began with a single mission: to bring pure, unadulterated kitchen essentials, whole pulses, and authentic spices directly to families across Lucknow without inflated supermarket price tags.
        </p>
        <p class="text-secondary mb-4">
            Today, our digital platform bridges traditional kirana store warmth with state-of-the-art web technology. Customers can browse live inventory, compare prices, order with Cash on Delivery, and track order fulfillment in real time.
        </p>
        <div class="row g-3">
            <div class="col-sm-6">
                <div class="p-3 border rounded-3 bg-white shadow-sm">
                    <h3 class="fw-bold text-kirana mb-0">100%</h3>
                    <div class="text-dark fw-semibold small">Purity &amp; Freshness</div>
                    <span class="text-muted small">Every batch verified before delivery.</span>
                </div>
            </div>
            <div class="col-sm-6">
                <div class="p-3 border rounded-3 bg-white shadow-sm">
                    <h3 class="fw-bold text-kirana mb-0">24/7</h3>
                    <div class="text-dark fw-semibold small">Online Ordering</div>
                    <span class="text-muted small">Place orders anytime at your convenience.</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-6 text-center">
        <div class="card border-0 shadow-lg rounded-4 p-4 bg-white">
            <img src="assets/images/logo.svg" alt="Ishan Kirana Brand" class="img-fluid mx-auto mb-4" style="max-height: 80px;">
            <div class="p-4 bg-light rounded-3 text-start">
                <h5 class="fw-bold text-dark mb-2"><i class="bi bi-mortarboard-fill text-primary me-2"></i> Academic Engineering Note</h5>
                <p class="small text-secondary mb-2">
                    This project has been developed by a Computer Science &amp; Engineering student to showcase mastery across the full web development stack:
                </p>
                <ul class="small text-secondary ps-3 mb-0">
                    <li><strong>Frontend:</strong> Responsive HTML5, CSS3, JavaScript, Bootstrap 5 UI.</li>
                    <li><strong>Backend:</strong> Modular PHP 8.2+ with PDO transactions and secure session auth.</li>
                    <li><strong>Database:</strong> Normalized MySQL 8.0 relational schema with foreign key integrity.</li>
                    <li><strong>Enterprise Analytics:</strong> Java 17+ JDBC Inventory &amp; Sales Reporting Engine.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-5">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-4 rounded-4 bg-white h-100 text-center">
            <div class="feature-icon-circle mx-auto"><i class="bi bi-heart-pulse"></i></div>
            <h5 class="fw-bold text-dark">Healthy &amp; Pure</h5>
            <p class="text-muted small mb-0">We never compromise on ration purity. Unpolished dals, cold-pressed oils, and non-bleached flours.</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-4 rounded-4 bg-white h-100 text-center">
            <div class="feature-icon-circle mx-auto"><i class="bi bi-cash-coin"></i></div>
            <h5 class="fw-bold text-dark">Honest Everyday Pricing</h5>
            <p class="text-muted small mb-0">Transparent retail prices with zero hidden charges. Direct distributor savings passed to you.</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-4 rounded-4 bg-white h-100 text-center">
            <div class="feature-icon-circle mx-auto"><i class="bi bi-shield-lock"></i></div>
            <h5 class="fw-bold text-dark">Transactional Reliability</h5>
            <p class="text-muted small mb-0">Strict ACID transactions prevent overselling and guarantee inventory synchronization.</p>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
