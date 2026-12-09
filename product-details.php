<?php
/**
 * Product Details Page
 * Ishan Kirana Store
 */

require_once __DIR__ . '/includes/functions.php';

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("
    SELECT p.*, c.category_name, c.id AS category_id 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.id = ? AND p.is_active = 1
");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    setFlash('warning', 'The requested product is not available or has been discontinued.');
    header('Location: products.php');
    exit;
}

$pageTitle = $product['product_name'];

// Fetch reviews for this specific product
$revStmt = $pdo->prepare("
    SELECT f.*, u.name AS user_name 
    FROM feedback f 
    JOIN users u ON f.user_id = u.id 
    WHERE f.product_id = ? AND f.status = 'approved' 
    ORDER BY f.id DESC
");
$revStmt->execute([$productId]);
$reviews = $revStmt->fetchAll();

// Related Products from the same category
$relStmt = $pdo->prepare("
    SELECT p.*, c.category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.category_id = ? AND p.id != ? AND p.is_active = 1 
    LIMIT 4
");
$relStmt->execute([$product['category_id'], $productId]);
$relatedProducts = $relStmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none text-kirana">Home</a></li>
        <li class="breadcrumb-item"><a href="products.php" class="text-decoration-none text-kirana">Products</a></li>
        <li class="breadcrumb-item"><a href="products.php?category=<?= $product['category_id'] ?>" class="text-decoration-none text-kirana"><?= escape($product['category_name']) ?></a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= escape($product['product_name']) ?></li>
    </ol>
</nav>

<div class="row g-4 mb-5">
    <!-- Product Image Showcase -->
    <div class="col-md-5">
        <div class="card border-0 shadow-sm p-3 text-center rounded-4 bg-white">
            <div class="p-2">
                <img src="uploads/products/<?= escape($product['image'] ?: 'default-product.svg') ?>" 
                     alt="<?= escape($product['product_name']) ?>" 
                     class="img-fluid rounded-3 shadow-sm" 
                     style="max-height: 340px; width: 100%; object-fit: cover;">
            </div>
        </div>
    </div>

    <!-- Product Purchasing Info -->
    <div class="col-md-7">
        <div class="card border-0 shadow-sm p-4 rounded-4 bg-white h-100">
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle align-self-start mb-2 px-3 py-1">
                <i class="bi bi-tag-fill me-1"></i> <?= escape($product['category_name']) ?>
            </span>
            <h1 class="h2 fw-bold text-dark mb-2"><?= escape($product['product_name']) ?></h1>
            <p class="text-muted mb-3"><i class="bi bi-box-seam me-1"></i> Unit / Packing: <strong class="text-dark"><?= escape($product['unit']) ?></strong></p>

            <div class="d-flex align-items-baseline gap-3 mb-3 pb-3 border-bottom">
                <span class="display-6 fw-bold text-dark"><?= formatPrice($product['price']) ?></span>
                <span class="text-muted small">Inclusive of all local taxes</span>
            </div>

            <!-- Stock Status -->
            <div class="mb-4">
                <?php if ($product['stock_quantity'] > $product['min_stock_threshold']): ?>
                    <span class="badge bg-success px-3 py-2 rounded-pill"><i class="bi bi-check2-circle me-1"></i> In Stock (<?= $product['stock_quantity'] ?> units available)</span>
                <?php elseif ($product['stock_quantity'] > 0): ?>
                    <span class="badge bg-warning text-dark px-3 py-2 rounded-pill"><i class="bi bi-exclamation-triangle me-1"></i> Only <?= $product['stock_quantity'] ?> units left in stock!</span>
                <?php else: ?>
                    <span class="badge bg-danger px-3 py-2 rounded-pill"><i class="bi bi-x-circle me-1"></i> Currently Out of Stock</span>
                <?php endif; ?>
            </div>

            <!-- Description -->
            <div class="mb-4">
                <h6 class="fw-bold text-dark mb-2">Product Description</h6>
                <p class="text-secondary leading-relaxed">
                    <?= nl2br(escape($product['description'] ?: 'Pure and premium quality grocery product sourced directly from genuine millers and verified suppliers for Ishan Kirana customers.')) ?>
                </p>
            </div>

            <!-- Add to Cart Form -->
            <?php if ($product['stock_quantity'] > 0): ?>
                <form action="cart.php" method="POST" class="mt-auto">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">

                    <div class="d-flex align-items-center gap-3">
                        <div class="qty-stepper">
                            <button type="button" class="btn-qty-minus">-</button>
                            <input type="number" name="quantity" value="1" min="1" max="<?= $product['stock_quantity'] ?>" readonly>
                            <button type="button" class="btn-qty-plus">+</button>
                        </div>

                        <button type="submit" class="btn btn-kirana btn-lg px-4 rounded-pill flex-grow-1 shadow-sm">
                            <i class="bi bi-cart-plus me-2"></i> Add to Shopping Cart
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <div class="alert alert-secondary mt-auto mb-0">
                    <i class="bi bi-bell me-2"></i> This product is currently sold out. Please check back shortly as our daily stock arrives every morning.
                </div>
            <?php endif; ?>

            <!-- Features checklist -->
            <div class="row g-2 mt-4 pt-3 border-top small text-muted">
                <div class="col-sm-6"><i class="bi bi-check-circle-fill text-primary me-1"></i> 100% Genuine Sealed Packaging</div>
                <div class="col-sm-6"><i class="bi bi-check-circle-fill text-primary me-1"></i> Same Day Delivery in Lucknow</div>
                <div class="col-sm-6"><i class="bi bi-check-circle-fill text-primary me-1"></i> Cash On Delivery Verified</div>
                <div class="col-sm-6"><i class="bi bi-check-circle-fill text-primary me-1"></i> Direct Store Replacement Support</div>
            </div>
        </div>
    </div>
</div>

<!-- Customer Reviews Section for Product -->
<div class="card border-0 shadow-sm p-4 mb-5 rounded-3 bg-white">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0">Customer Ratings &amp; Reviews</h4>
            <span class="text-muted small"><?= count($reviews) ?> customer review<?= count($reviews) === 1 ? '' : 's' ?></span>
        </div>
        <a href="feedback.php?product_id=<?= $product['id'] ?>" class="btn btn-sm btn-outline-kirana rounded-pill">
            <i class="bi bi-pencil-square me-1"></i> Write a Review
        </a>
    </div>

    <?php if (empty($reviews)): ?>
        <p class="text-muted fst-italic mb-0">No reviews yet for this product. Be the first customer to share your thoughts!</p>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($reviews as $rev): ?>
                <div class="col-md-6">
                    <div class="border rounded-3 p-3 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold text-dark"><?= escape($rev['user_name']) ?></span>
                            <span class="small text-muted"><?= date('d M Y', strtotime($rev['created_at'])) ?></span>
                        </div>
                        <div class="rating-stars mb-2">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="bi bi-star<?= ($i <= $rev['rating']) ? '-fill text-warning' : ' text-secondary' ?> small"></i>
                            <?php endfor; ?>
                        </div>
                        <p class="small text-secondary mb-0">"<?= escape($rev['comments']) ?>"</p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Related Products -->
<?php if (!empty($relatedProducts)): ?>
<div class="mb-4">
    <h4 class="fw-bold mb-4">You May Also Need</h4>
    <div class="row g-4">
        <?php foreach ($relatedProducts as $rel): ?>
            <div class="col-6 col-md-3">
                <div class="product-card">
                    <div class="product-img-wrapper">
                        <a href="product-details.php?id=<?= $rel['id'] ?>">
                            <img src="uploads/products/<?= escape($rel['image'] ?: 'default-product.svg') ?>" alt="<?= escape($rel['product_name']) ?>">
                        </a>
                    </div>
                    <div class="product-body">
                        <span class="product-category-tag"><?= escape($rel['category_name']) ?></span>
                        <a href="product-details.php?id=<?= $rel['id'] ?>" class="product-title"><?= escape($rel['product_name']) ?></a>
                        <div class="product-unit"><?= escape($rel['unit']) ?></div>
                        <div class="product-footer">
                            <div class="product-price"><?= formatPrice($rel['price']) ?></div>
                            <a href="product-details.php?id=<?= $rel['id'] ?>" class="btn btn-sm btn-outline-kirana rounded-pill">View</a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
