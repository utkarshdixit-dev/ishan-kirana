<?php
/**
 * Product Catalogue Page with Search, Category Filter & Sorting
 * Ishan Kirana Store
 */

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Products Catalogue';

// Get query parameters
$searchQuery = trim($_GET['q'] ?? '');
$categoryId = !empty($_GET['category']) ? (int)$_GET['category'] : null;
$sortBy = $_GET['sort'] ?? 'default';
$inStockOnly = isset($_GET['in_stock']) && $_GET['in_stock'] === '1';

// Fetch Categories for Sidebar
$catStmt = $pdo->query("
    SELECT c.*, COUNT(p.id) AS product_count 
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id AND p.is_active = 1 
    WHERE c.is_active = 1 
    GROUP BY c.id 
    ORDER BY c.category_name ASC
");
$allCategories = $catStmt->fetchAll();

// Build Dynamic SQL Query with prepared parameters
$sql = "
    SELECT p.*, c.category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.is_active = 1
";
$params = [];

if ($searchQuery !== '') {
    $sql .= " AND (p.product_name LIKE ? OR p.description LIKE ? OR c.category_name LIKE ?)";
    $like = '%' . $searchQuery . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($categoryId) {
    $sql .= " AND p.category_id = ?";
    $params[] = $categoryId;
}

if ($inStockOnly) {
    $sql .= " AND p.stock_quantity > 0";
}

// Order by clause
switch ($sortBy) {
    case 'price_low':
        $sql .= " ORDER BY p.price ASC";
        break;
    case 'price_high':
        $sql .= " ORDER BY p.price DESC";
        break;
    case 'name_asc':
        $sql .= " ORDER BY p.product_name ASC";
        break;
    default:
        $sql .= " ORDER BY p.id ASC";
        break;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="row g-4">
    <!-- Sidebar Filters -->
    <div class="col-lg-3">
        <div class="card border-0 shadow-sm p-3 mb-4 rounded-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-funnel me-1 text-kirana"></i> Filters</h5>
                <?php if ($searchQuery !== '' || $categoryId || $inStockOnly || $sortBy !== 'default'): ?>
                    <a href="products.php" class="small text-danger text-decoration-none">Reset All</a>
                <?php endif; ?>
            </div>

            <!-- Categories List -->
            <div class="mb-4">
                <h6 class="fw-bold text-uppercase small text-muted mb-2">Categories</h6>
                <div class="list-group list-group-flush">
                    <a href="products.php?<?= http_build_query(array_merge($_GET, ['category' => null])) ?>" 
                       class="list-group-item list-group-item-action border-0 px-2 py-1 rounded d-flex justify-content-between align-items-center <?= empty($categoryId) ? 'active bg-kirana text-white' : '' ?>">
                        <span>All Categories</span>
                        <span class="badge <?= empty($categoryId) ? 'bg-light text-dark' : 'bg-secondary' ?>"><?= count($products) ?></span>
                    </a>
                    <?php foreach ($allCategories as $cat): ?>
                        <a href="products.php?<?= http_build_query(array_merge($_GET, ['category' => $cat['id']])) ?>" 
                           class="list-group-item list-group-item-action border-0 px-2 py-1 rounded d-flex justify-content-between align-items-center <?= ($categoryId === (int)$cat['id']) ? 'active bg-kirana text-white' : '' ?>">
                            <span><i class="bi <?= escape($cat['icon'] ?: 'bi-chevron-right') ?> me-1 small"></i> <?= escape($cat['category_name']) ?></span>
                            <span class="badge <?= ($categoryId === (int)$cat['id']) ? 'bg-light text-dark' : 'bg-light text-secondary border' ?>"><?= $cat['product_count'] ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Stock Availability Checkbox -->
            <div class="mb-2">
                <h6 class="fw-bold text-uppercase small text-muted mb-2">Availability</h6>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="stockFilter" <?= $inStockOnly ? 'checked' : '' ?> onchange="window.location.href='products.php?<?= http_build_query(array_merge($_GET, ['in_stock' => $inStockOnly ? 0 : 1])) ?>'">
                    <label class="form-check-label small" for="stockFilter">
                        Exclude Out of Stock
                    </label>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Products Listing -->
    <div class="col-lg-9">
        <!-- Header Bar: Search summary & Sorting -->
        <div class="card border-0 shadow-sm p-3 mb-4 rounded-3">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <h4 class="fw-bold mb-1">
                        <?php if ($categoryId): ?>
                            <?php 
                            $currCatName = 'Category Products';
                            foreach ($allCategories as $c) {
                                if ((int)$c['id'] === $categoryId) { $currCatName = $c['category_name']; break; }
                            }
                            echo escape($currCatName);
                            ?>
                        <?php elseif ($searchQuery !== ''): ?>
                            Search Results for "<em><?= escape($searchQuery) ?></em>"
                        <?php else: ?>
                            All Grocery Products
                        <?php endif; ?>
                    </h4>
                    <span class="text-muted small">Showing <?= count($products) ?> available product<?= count($products) === 1 ? '' : 's' ?></span>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <label for="sortBySelect" class="small text-muted text-nowrap mb-0">Sort By:</label>
                    <select id="sortBySelect" class="form-select form-select-sm" style="width: auto;" onchange="const url = new URL(window.location); url.searchParams.set('sort', this.value); window.location = url.toString();">
                        <option value="default" <?= ($sortBy === 'default') ? 'selected' : '' ?>>Recommended</option>
                        <option value="price_low" <?= ($sortBy === 'price_low') ? 'selected' : '' ?>>Price: Low to High</option>
                        <option value="price_high" <?= ($sortBy === 'price_high') ? 'selected' : '' ?>>Price: High to Low</option>
                        <option value="name_asc" <?= ($sortBy === 'name_asc') ? 'selected' : '' ?>>Name: A to Z</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Products Grid -->
        <?php if (empty($products)): ?>
            <div class="card border-0 shadow-sm p-5 text-center rounded-3">
                <div class="display-1 text-muted mb-3"><i class="bi bi-search"></i></div>
                <h4 class="fw-bold text-dark">No Products Found</h4>
                <p class="text-muted">We couldn't find any grocery items matching your selected criteria.</p>
                <div>
                    <a href="products.php" class="btn btn-kirana rounded-pill px-4">
                        <i class="bi bi-arrow-clockwise me-1"></i> View All Products
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($products as $product): ?>
                    <div class="col-6 col-md-4">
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
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
