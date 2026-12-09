<?php
/**
 * Home Page
 * Ishan Kirana Store
 */

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Home — Daily Groceries & General Store';

// Fetch Active Categories
$catStmt = $pdo->query("
    SELECT c.*, COUNT(p.id) AS product_count 
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id AND p.is_active = 1 
    WHERE c.is_active = 1 
    GROUP BY c.id 
    ORDER BY c.id ASC
");
$categories = $catStmt->fetchAll();

// Fetch Featured / Popular Products
$featStmt = $pdo->query("
    SELECT p.*, c.category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.is_active = 1 
    ORDER BY p.id ASC 
    LIMIT 8
");
$featuredProducts = $featStmt->fetchAll();

// Fetch Active Offers
$offerStmt = $pdo->query("
    SELECT * FROM offers 
    WHERE is_active = 1 AND CURDATE() BETWEEN start_date AND end_date 
    ORDER BY id ASC 
    LIMIT 3
");
$activeOffers = $offerStmt->fetchAll();

// Fetch Latest Approved Feedback
$feedStmt = $pdo->query("
    SELECT f.*, u.name AS user_name, p.product_name 
    FROM feedback f 
    JOIN users u ON f.user_id = u.id 
    LEFT JOIN products p ON f.product_id = p.id 
    WHERE f.status = 'approved' 
    ORDER BY f.id DESC 
    LIMIT 3
");
$recentFeedback = $feedStmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<!-- Hero Banner -->
<div class="row mb-5">
    <div class="col-12">
        <div class="hero-banner p-4 p-md-5">
            <div class="row align-items-center">
                <div class="col-lg-7">
                    <span class="badge bg-warning text-dark px-3 py-2 rounded-pill fw-bold mb-3">
                        <i class="bi bi-patch-check-fill me-1"></i> Best Quality Groceries in Lucknow
                    </span>
                    <h1 class="display-5 fw-extrabold text-white mb-3">
                        Fresh Rations &amp; Daily Kirana Delivered To Your Doorstep
                    </h1>
                    <p class="lead text-light mb-4">
                        Order Chakki Atta, Basmati Rice, Unpolished Dals, Desi Ghee, Pure Mustard Oil, Spices, and household provisions at genuine neighborhood retail rates.
                    </p>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="products.php" class="btn btn-warning btn-lg px-4 fw-bold text-dark rounded-pill shadow">
                            <i class="bi bi-bag-fill me-2"></i> Shop All Products
                        </a>
                        <a href="offers.php" class="btn btn-outline-light btn-lg px-4 rounded-pill">
                            <i class="bi bi-tags-fill me-2"></i> View Offers
                        </a>
                    </div>
                </div>
                <div class="col-lg-5 text-center d-none d-lg-block">
                    <div class="position-relative d-inline-block">
                        <img src="uploads/products/oil.jpg" alt="Pure Cooking Oil & Groceries" class="img-fluid rounded-4 shadow-lg border border-3 border-white" style="max-height: 250px; width: 300px; object-fit: cover;">
                        <div class="position-absolute bottom-0 start-0 bg-white text-dark p-2 px-3 rounded-3 shadow-lg d-flex align-items-center gap-2 border" style="margin-left: -20px; margin-bottom: -15px; font-size: 0.85rem;">
                            <span class="rounded-circle bg-warning text-dark p-2 d-inline-flex"><i class="bi bi-droplet-half"></i></span>
                            <div class="text-start"><strong>Fortune Kachi Ghani Oil</strong><br><span class="text-muted" style="font-size: 0.75rem;">Pure Cold Pressed</span></div>
                        </div>
                        <div class="position-absolute top-0 end-0 bg-warning text-dark px-3 py-1 rounded-pill shadow-sm small fw-bold mt-2 me-2">
                            <i class="bi bi-star-fill me-1"></i> Best Seller
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Category Highlights -->
<div class="mb-5">
    <div class="d-flex justify-content-between align-items-end mb-4">
        <div>
            <span class="text-kirana fw-bold text-uppercase small">Shop by Category</span>
            <h2 class="h3 fw-bold mb-0">Popular Grocery Categories</h2>
        </div>
        <a href="products.php" class="btn btn-sm btn-outline-kirana rounded-pill">View All <i class="bi bi-arrow-right ms-1"></i></a>
    </div>

    <div class="row g-3">
        <?php foreach ($categories as $cat): ?>
            <div class="col-6 col-md-4 col-lg-2">
                <a href="products.php?category=<?= $cat['id'] ?>" class="card h-100 border-0 shadow-sm text-center p-3 text-decoration-none category-card hover-lift">
                    <div class="rounded-circle icon-box d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 60px; height: 60px;">
                        <i class="bi <?= escape($cat['icon'] ?: 'bi-basket') ?> fs-3"></i>
                    </div>
                    <h6 class="fw-bold text-dark mb-1 small"><?= escape($cat['category_name']) ?></h6>
                    <span class="text-muted small"><?= (int)$cat['product_count'] ?> items</span>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Active Offers Strip -->
<?php if (!empty($activeOffers)): ?>
<div class="row g-3 mb-5">
    <?php foreach ($activeOffers as $offer): ?>
        <div class="col-md-4">
            <div class="card border-0 bg-warning-subtle border-start border-4 border-warning shadow-sm p-3 h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="badge bg-warning text-dark fw-bold font-monospace">CODE: <?= escape($offer['coupon_code']) ?></span>
                    <span class="small text-muted"><i class="bi bi-clock me-1"></i> Valid till <?= date('d M', strtotime($offer['end_date'])) ?></span>
                </div>
                <h6 class="fw-bold text-dark mb-1"><?= escape($offer['title']) ?></h6>
                <p class="small text-secondary mb-0"><?= escape($offer['description']) ?></p>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Featured Products Section -->
<div class="mb-5">
    <div class="d-flex justify-content-between align-items-end mb-4">
        <div>
            <span class="text-kirana fw-bold text-uppercase small">Handpicked For You</span>
            <h2 class="h3 fw-bold mb-0">Featured Kirana Essentials</h2>
        </div>
        <a href="products.php" class="btn btn-sm btn-outline-kirana rounded-pill">Explore Catalogue <i class="bi bi-arrow-right ms-1"></i></a>
    </div>

    <div class="row g-4">
        <?php foreach ($featuredProducts as $product): ?>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="product-card">
                    <div class="product-img-wrapper">
                        <?php if ($product['stock_quantity'] <= $product['min_stock_threshold'] && $product['stock_quantity'] > 0): ?>
                            <span class="badge bg-warning text-dark product-badge-lowstock">Low Stock (<?= $product['stock_quantity'] ?> left)</span>
                        <?php elseif ($product['stock_quantity'] <= 0): ?>
                            <span class="badge bg-danger product-badge-lowstock">Out of Stock</span>
                        <?php endif; ?>
                        
                        <a href="product-details.php?id=<?= $product['id'] ?>">
                            <img src="uploads/products/<?= escape($product['image'] ?: 'default-product.svg') ?>" alt="<?= escape($product['product_name']) ?>">
                        </a>
                    </div>
                    <div class="product-body">
                        <span class="product-category-tag"><?= escape($product['category_name']) ?></span>
                        <a href="product-details.php?id=<?= $product['id'] ?>" class="product-title" title="<?= escape($product['product_name']) ?>">
                            <?= escape($product['product_name']) ?>
                        </a>
                        <div class="product-unit"><?= escape($product['unit']) ?></div>

                        <div class="product-footer">
                            <div>
                                <div class="product-price"><?= formatPrice($product['price']) ?></div>
                            </div>

                            <!-- Quick Add to Cart Form -->
                            <form action="cart.php" method="POST" class="m-0">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                <input type="hidden" name="quantity" value="1">
                                <?php if ($product['stock_quantity'] > 0): ?>
                                    <button type="submit" class="btn btn-sm btn-kirana rounded-pill px-3" title="Add 1 to Cart">
                                        <i class="bi bi-plus-lg me-1"></i> Add
                                    </button>
                                <?php else: ?>
                                    <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3 disabled" disabled>
                                        Sold Out
                                    </button>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Trust & Feature Badges -->
<div class="row g-4 mb-5">
    <div class="col-md-3 col-6">
        <div class="feature-box">
            <div class="feature-icon-circle">
                <i class="bi bi-shield-check"></i>
            </div>
            <h6 class="fw-bold text-dark mb-1">100% Pure &amp; Fresh</h6>
            <p class="text-muted small mb-0">Procured directly from certified millers and authorized distributors.</p>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="feature-box">
            <div class="feature-icon-circle">
                <i class="bi bi-truck"></i>
            </div>
            <h6 class="fw-bold text-dark mb-1">Prompt Local Delivery</h6>
            <p class="text-muted small mb-0">Delivered quickly to your doorstep across Lucknow locations.</p>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="feature-box">
            <div class="feature-icon-circle">
                <i class="bi bi-cash-stack"></i>
            </div>
            <h6 class="fw-bold text-dark mb-1">Cash on Delivery</h6>
            <p class="text-muted small mb-0">Check your ration packets at home before handing over the payment.</p>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="feature-box">
            <div class="feature-icon-circle">
                <i class="bi bi-arrow-counterclockwise"></i>
            </div>
            <h6 class="fw-bold text-dark mb-1">Hassle-Free Cancellation</h6>
            <p class="text-muted small mb-0">Cancel eligible pending orders instantly with automatic inventory restock.</p>
        </div>
    </div>
</div>

<!-- Customer Reviews Section -->
<?php if (!empty($recentFeedback)): ?>
<div class="mb-4">
    <div class="text-center mb-4">
        <span class="text-kirana fw-bold text-uppercase small">Neighbourhood Trust</span>
        <h2 class="h3 fw-bold">What Our Customers Say</h2>
    </div>
    <div class="row g-4">
        <?php foreach ($recentFeedback as $fb): ?>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm p-4 h-100 bg-white rounded-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="rating-stars">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="bi bi-star<?= ($i <= $fb['rating']) ? '-fill text-warning' : ' text-secondary' ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <span class="small text-muted"><?= date('d M Y', strtotime($fb['created_at'])) ?></span>
                    </div>
                    <p class="fst-italic text-dark small mb-3">"<?= escape($fb['comments']) ?>"</p>
                    <div class="mt-auto pt-2 border-top d-flex align-items-center gap-2">
                        <i class="bi bi-person-circle fs-5 text-secondary"></i>
                        <div>
                            <div class="fw-bold small text-dark"><?= escape($fb['user_name']) ?></div>
                            <?php if (!empty($fb['product_name'])): ?>
                                <div class="text-muted" style="font-size: 0.75rem;">Product: <?= escape($fb['product_name']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
