<?php
/**
 * Contact Us Page
 * Ishan Kirana Store
 */

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Contact Us';
$submitted = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceCsrf();
    // Simulate inquiry recording
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $msg = trim($_POST['message'] ?? '');

    if (!empty($name) && !empty($phone) && !empty($msg)) {
        setFlash('success', "Thank you, {$name}! Your message has been received. Our store manager will contact you shortly.");
        header('Location: contact.php');
        exit;
    } else {
        setFlash('danger', 'Please fill in all required fields.');
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="row g-4 mb-5">
    <div class="col-12 text-center my-3">
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-pill fw-bold mb-2">
            <i class="bi bi-headset me-1"></i> Customer Support
        </span>
        <h2 class="display-6 fw-bold text-dark">Get in Touch with Ishan Kirana</h2>
        <p class="text-muted">Have a question about product availability, bulk ordering, or delivery? We're here to help.</p>
    </div>

    <!-- Contact Details Card -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
            <h4 class="fw-bold text-dark mb-4"><i class="bi bi-geo-alt-fill text-kirana me-2"></i> Store Address &amp; Info</h4>

            <div class="d-flex align-items-start gap-3 mb-4">
                <div class="rounded-circle bg-primary-subtle p-3 text-primary fs-4">
                    <i class="bi bi-shop"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-1">Physical Store Location</h6>
                    <p class="text-muted small mb-0">
                        Shop No. 12, Main Market, Sector B, Aliganj,<br>
                        Lucknow, Uttar Pradesh — 226024
                    </p>
                </div>
            </div>

            <div class="d-flex align-items-start gap-3 mb-4">
                <div class="rounded-circle bg-primary-subtle p-3 text-primary fs-4">
                    <i class="bi bi-telephone"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-1">Phone &amp; WhatsApp</h6>
                    <p class="text-muted small mb-0">
                        Direct: +91 98765 43210<br>
                        Store Counter: (0522) 2345678
                    </p>
                </div>
            </div>

            <div class="d-flex align-items-start gap-3 mb-4">
                <div class="rounded-circle bg-primary-subtle p-3 text-primary fs-4">
                    <i class="bi bi-envelope"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-1">Email Inquiries</h6>
                    <p class="text-muted small mb-0">
                        General: support@ishankirana.com<br>
                        Orders: orders@ishankirana.com
                    </p>
                </div>
            </div>

            <div class="d-flex align-items-start gap-3">
                <div class="rounded-circle bg-primary-subtle p-3 text-primary fs-4">
                    <i class="bi bi-clock"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-1">Working Hours</h6>
                    <p class="text-muted small mb-0">
                        Monday to Sunday: 7:00 AM – 10:00 PM<br>
                        Home Delivery Hours: 8:00 AM – 9:00 PM
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Contact Form -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white h-100">
            <h4 class="fw-bold text-dark mb-2">Send an Inquiry or Feedback</h4>
            <p class="text-muted small mb-4">Leave your details and message below; we typically reply within 30 minutes.</p>

            <form action="contact.php" method="POST">
                <?= csrfField() ?>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Your Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Amit Kumar" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">10-Digit Mobile <span class="text-danger">*</span></label>
                        <input type="tel" name="phone" class="form-control" placeholder="98XXXXXXXX" pattern="[0-9]{10}" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Email Address (Optional)</label>
                    <input type="email" name="email" class="form-control" placeholder="amit@gmail.com">
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-semibold">Message / Product Request <span class="text-danger">*</span></label>
                    <textarea name="message" class="form-control" rows="4" placeholder="How can we help you today?" required></textarea>
                </div>

                <button type="submit" class="btn btn-kirana btn-lg rounded-pill px-4 shadow-sm">
                    <i class="bi bi-send-fill me-2"></i> Send Message
                </button>
            </form>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
