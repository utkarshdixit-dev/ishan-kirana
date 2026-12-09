<?php
/**
 * Customer Feedback and Reviews Page
 * Ishan Kirana Store
 */

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Customer Feedback & Reviews';
$userId = getCurrentUserId();
$errors = [];

// Pre-selected product from query string
$selectedProductId = isset($_GET['product_id']) ? (int)$_GET['product_id'] : null;

// Fetch products for dropdown
$pListStmt = $pdo->query("SELECT id, product_name FROM products WHERE is_active = 1 ORDER BY product_name ASC");
$allProducts = $pListStmt->fetchAll();

// Fetch customer's completed orders for order dropdown
$customerOrders = [];
if ($userId) {
    $coStmt = $pdo->prepare("SELECT id, order_number FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 10");
    $coStmt->execute([$userId]);
    $customerOrders = $coStmt->fetchAll();
}

// Handle Feedback Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceCsrf();

    if (!isLoggedIn()) {
        setFlash('warning', 'Please sign in to submit your review.');
        header('Location: login.php?redirect=feedback.php');
        exit;
    }

    $rating = (int)($_POST['rating'] ?? 5);
    $comments = trim($_POST['comments'] ?? '');
    $productId = !empty($_POST['product_id']) ? (int)$_POST['product_id'] : null;
    $orderId = !empty($_POST['order_id']) ? (int)$_POST['order_id'] : null;

    if ($rating < 1 || $rating > 5) {
        $errors[] = 'Please choose a rating between 1 and 5 stars.';
    }
    if (empty($comments) || strlen($comments) < 5) {
        $errors[] = 'Please provide detailed comments (at least 5 characters).';
    }

    if (empty($errors)) {
        $ins = $pdo->prepare("
            INSERT INTO feedback (user_id, product_id, order_id, rating, comments, status) 
            VALUES (?, ?, ?, ?, ?, 'approved')
        ");
        $ins->execute([$userId, $productId, $orderId, $rating, $comments]);

        setFlash('success', 'Thank you! Your feedback has been published.');
        header('Location: feedback.php');
        exit;
    }
}

// Fetch all approved feedback
$stmt = $pdo->query("
    SELECT f.*, u.name AS user_name, p.product_name, o.order_number 
    FROM feedback f 
    JOIN users u ON f.user_id = u.id 
    LEFT JOIN products p ON f.product_id = p.id 
    LEFT JOIN orders o ON f.order_id = o.id 
    WHERE f.status = 'approved' 
    ORDER BY f.id DESC
");
$allFeedback = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="row g-4 mb-5">
    <!-- Submit Feedback Card -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white sticky-top" style="top: 85px;">
            <h4 class="fw-bold text-dark mb-1"><i class="bi bi-star-fill text-warning me-2"></i> Share Your Experience</h4>
            <p class="text-muted small mb-3">Your ratings help Ishan Kirana maintain top grocery quality</p>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger shadow-sm small">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $e): ?>
                            <li><?= escape($e) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (isLoggedIn()): ?>
                <form action="feedback.php" method="POST">
                    <?= csrfField() ?>

                    <!-- Star Rating Selector -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold d-block">Overall Rating <span class="text-danger">*</span></label>
                        <div class="rating-input">
                            <input type="radio" id="star5" name="rating" value="5" checked><label for="star5" title="5 stars"><i class="bi bi-star-fill"></i></label>
                            <input type="radio" id="star4" name="rating" value="4"><label for="star4" title="4 stars"><i class="bi bi-star-fill"></i></label>
                            <input type="radio" id="star3" name="rating" value="3"><label for="star3" title="3 stars"><i class="bi bi-star-fill"></i></label>
                            <input type="radio" id="star2" name="rating" value="2"><label for="star2" title="2 stars"><i class="bi bi-star-fill"></i></label>
                            <input type="radio" id="star1" name="rating" value="1"><label for="star1" title="1 star"><i class="bi bi-star-fill"></i></label>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Relates to Product (Optional)</label>
                        <select name="product_id" class="form-select form-select-sm">
                            <option value="">-- General Store Experience --</option>
                            <?php foreach ($allProducts as $p): ?>
                                <option value="<?= $p['id'] ?>" <?= ($selectedProductId === (int)$p['id']) ? 'selected' : '' ?>>
                                    <?= escape($p['product_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <?php if (!empty($customerOrders)): ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Relates to Order (Optional)</label>
                            <select name="order_id" class="form-select form-select-sm">
                                <option value="">-- None --</option>
                                <?php foreach ($customerOrders as $co): ?>
                                    <option value="<?= $co['id'] ?>"><?= escape($co['order_number']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Your Review / Remarks <span class="text-danger">*</span></label>
                        <textarea name="comments" class="form-control" rows="3" placeholder="Tell us about the freshness, packaging, or delivery..." required></textarea>
                    </div>

                    <button type="submit" class="btn btn-kirana w-100 rounded-pill shadow-sm">
                        <i class="bi bi-send me-1"></i> Submit Feedback
                    </button>
                </form>
            <?php else: ?>
                <div class="alert alert-light border text-center p-4 rounded-3">
                    <i class="bi bi-shield-lock text-muted fs-2 d-block mb-2"></i>
                    <h6 class="fw-bold">Sign In Required</h6>
                    <p class="text-muted small mb-3">Please sign in to your customer account to post verified feedback.</p>
                    <a href="login.php?redirect=feedback.php" class="btn btn-kirana btn-sm rounded-pill px-4">Sign In</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Feedback Feed Column -->
    <div class="col-lg-7">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold text-dark mb-0">Customer Ratings &amp; Reviews</h4>
            <span class="badge bg-light text-secondary border"><?= count($allFeedback) ?> Verified Reviews</span>
        </div>

        <?php if (empty($allFeedback)): ?>
            <div class="card border-0 shadow-sm p-5 text-center rounded-4 bg-white">
                <i class="bi bi-chat-square-dots text-muted display-4 mb-3"></i>
                <h5>No Feedback Posted Yet</h5>
                <p class="text-muted small">Be the first customer to share your thoughts on Ishan Kirana products!</p>
            </div>
        <?php else: ?>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($allFeedback as $fb): ?>
                    <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                                    <i class="bi bi-person text-secondary fs-5"></i>
                                </div>
                                <div>
                                    <h6 class="fw-bold mb-0 text-dark"><?= escape($fb['user_name']) ?></h6>
                                    <div class="text-muted small"><?= formatDate($fb['created_at']) ?></div>
                                </div>
                            </div>
                            <div class="rating-stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="bi bi-star<?= ($i <= $fb['rating']) ? '-fill text-warning' : ' text-secondary' ?> small"></i>
                                <?php endfor; ?>
                            </div>
                        </div>

                        <?php if (!empty($fb['product_name']) || !empty($fb['order_number'])): ?>
                            <div class="mb-2">
                                <?php if (!empty($fb['product_name'])): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle me-1">
                                        <i class="bi bi-bag me-1"></i> <?= escape($fb['product_name']) ?>
                                    </span>
                                <?php endif; ?>
                                <?php if (!empty($fb['order_number'])): ?>
                                    <span class="badge bg-light text-secondary border font-monospace">
                                        Ref: <?= escape($fb['order_number']) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <p class="text-dark mb-0 small leading-relaxed">
                            "<?= nl2br(escape($fb['comments'])) ?>"
                        </p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
