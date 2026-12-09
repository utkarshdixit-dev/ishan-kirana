<?php
/**
 * Active Offers and Discount Codes
 * Ishan Kirana Store
 */

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Special Offers & Deals';

$stmt = $pdo->query("
    SELECT * FROM offers 
    WHERE is_active = 1 AND CURDATE() BETWEEN start_date AND end_date 
    ORDER BY discount_value DESC
");
$offers = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="row g-4 mb-5">
    <div class="col-12 text-center my-3">
        <span class="badge bg-warning text-dark px-3 py-2 rounded-pill fw-bold mb-2">
            <i class="bi bi-tag-fill me-1"></i> Mega Grocery Savings
        </span>
        <h2 class="display-6 fw-bold text-dark">Active Discounts &amp; Coupons</h2>
        <p class="text-muted">Apply these coupon codes during checkout to enjoy direct savings on daily rations</p>
    </div>

    <?php if (empty($offers)): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm p-5 text-center rounded-4 bg-white">
                <i class="bi bi-tag text-muted display-4 mb-3"></i>
                <h5>No Active Coupons At The Moment</h5>
                <p class="text-muted small">Check back soon! We publish weekend and festival grocery discounts regularly.</p>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($offers as $offer): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100 d-flex flex-column border-top border-4 border-success">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1">
                            <?php if ($offer['discount_type'] === 'percentage'): ?>
                                <?= (int)$offer['discount_value'] ?>% OFF
                            <?php else: ?>
                                Flat ₹<?= (int)$offer['discount_value'] ?> OFF
                            <?php endif; ?>
                        </span>
                        <span class="small text-muted"><i class="bi bi-calendar3 me-1"></i> Till <?= date('d M Y', strtotime($offer['end_date'])) ?></span>
                    </div>

                    <h5 class="fw-bold text-dark mb-2"><?= escape($offer['title']) ?></h5>
                    <p class="text-secondary small mb-4 flex-grow-1"><?= escape($offer['description']) ?></p>

                    <div class="p-2 bg-light rounded-3 border d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <span class="text-muted small d-block" style="font-size: 0.7rem;">COUPON CODE</span>
                            <span class="font-monospace fw-bold text-dark fs-5"><?= escape($offer['coupon_code']) ?></span>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-kirana rounded-pill px-3" onclick="navigator.clipboard.writeText('<?= escape($offer['coupon_code']) ?>'); alert('Coupon code <?= escape($offer['coupon_code']) ?> copied!');">
                            <i class="bi bi-clipboard me-1"></i> Copy
                        </button>
                    </div>

                    <div class="d-flex justify-content-between align-items-center small text-muted">
                        <span>Min Order: <strong><?= formatPrice($offer['min_order_amount']) ?></strong></span>
                        <a href="products.php" class="text-kirana text-decoration-none fw-semibold">Shop Items <i class="bi bi-arrow-right"></i></a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
