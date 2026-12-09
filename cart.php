<?php
/**
 * Shopping Cart Page & Operations
 * Ishan Kirana Store
 */

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Shopping Cart';
$userId = getCurrentUserId();

// Handle Cart Actions (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $productId = (int)($_POST['product_id'] ?? 0);
        $qty = max(1, (int)($_POST['quantity'] ?? 1));

        // Check product exists and stock available
        $stmt = $pdo->prepare("SELECT id, product_name, stock_quantity, is_active FROM products WHERE id = ?");
        $stmt->execute([$productId]);
        $prod = $stmt->fetch();

        if (!$prod || !$prod['is_active']) {
            setFlash('danger', 'This product is currently unavailable.');
        } elseif ($prod['stock_quantity'] < $qty) {
            setFlash('warning', "Only {$prod['stock_quantity']} units of '{$prod['product_name']}' are currently in stock.");
        } else {
            if ($userId) {
                // Find or create user cart
                $cartStmt = $pdo->prepare("INSERT INTO carts (user_id) VALUES (?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)");
                $cartStmt->execute([$userId]);
                $cartId = (int)$pdo->lastInsertId();

                if (!$cartId) {
                    $cStmt = $pdo->prepare("SELECT id FROM carts WHERE user_id = ?");
                    $cStmt->execute([$userId]);
                    $cartId = (int)$cStmt->fetchColumn();
                }

                // Check existing quantity
                $itemStmt = $pdo->prepare("SELECT quantity FROM cart_items WHERE cart_id = ? AND product_id = ?");
                $itemStmt->execute([$cartId, $productId]);
                $existingQty = (int)$itemStmt->fetchColumn();

                $newTotalQty = $existingQty + $qty;
                if ($newTotalQty > $prod['stock_quantity']) {
                    setFlash('warning', "Cannot add {$qty} more units. You already have {$existingQty} in your cart and only {$prod['stock_quantity']} are in stock.");
                } else {
                    $upsert = $pdo->prepare("
                        INSERT INTO cart_items (cart_id, product_id, quantity) 
                        VALUES (?, ?, ?) 
                        ON DUPLICATE KEY UPDATE quantity = ?
                    ");
                    $upsert->execute([$cartId, $productId, $newTotalQty, $newTotalQty]);
                    setFlash('success', "Added {$prod['product_name']} to your basket!");
                }
            } else {
                // Guest cart in session
                $_SESSION['guest_cart'] = $_SESSION['guest_cart'] ?? [];
                $currentGuestQty = $_SESSION['guest_cart'][$productId] ?? 0;
                $newGuestQty = $currentGuestQty + $qty;

                if ($newGuestQty > $prod['stock_quantity']) {
                    setFlash('warning', "Cannot add {$qty} more units. Max available stock is {$prod['stock_quantity']}.");
                } else {
                    $_SESSION['guest_cart'][$productId] = $newGuestQty;
                    setFlash('success', "Added {$prod['product_name']} to your basket!");
                }
            }
        }
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'cart.php'));
        exit;
    }

    if ($action === 'update') {
        $productId = (int)($_POST['product_id'] ?? 0);
        $newQty = (int)($_POST['quantity'] ?? 1);

        $stmt = $pdo->prepare("SELECT product_name, stock_quantity FROM products WHERE id = ?");
        $stmt->execute([$productId]);
        $prod = $stmt->fetch();

        if ($newQty <= 0) {
            // Remove if 0
            if ($userId) {
                $del = $pdo->prepare("DELETE ci FROM cart_items ci JOIN carts c ON ci.cart_id = c.id WHERE c.user_id = ? AND ci.product_id = ?");
                $del->execute([$userId, $productId]);
            } else {
                unset($_SESSION['guest_cart'][$productId]);
            }
            setFlash('info', 'Item removed from basket.');
        } elseif ($prod && $newQty > $prod['stock_quantity']) {
            setFlash('warning', "Cannot update quantity. Only {$prod['stock_quantity']} units of {$prod['product_name']} in stock.");
        } else {
            if ($userId) {
                $up = $pdo->prepare("UPDATE cart_items ci JOIN carts c ON ci.cart_id = c.id SET ci.quantity = ? WHERE c.user_id = ? AND ci.product_id = ?");
                $up->execute([$newQty, $userId, $productId]);
            } else {
                $_SESSION['guest_cart'][$productId] = $newQty;
            }
            setFlash('success', 'Cart quantity updated.');
        }
        header('Location: cart.php');
        exit;
    }

    if ($action === 'remove') {
        $productId = (int)($_POST['product_id'] ?? 0);
        if ($userId) {
            $del = $pdo->prepare("DELETE ci FROM cart_items ci JOIN carts c ON ci.cart_id = c.id WHERE c.user_id = ? AND ci.product_id = ?");
            $del->execute([$userId, $productId]);
        } else {
            unset($_SESSION['guest_cart'][$productId]);
        }
        setFlash('info', 'Item removed from shopping cart.');
        header('Location: cart.php');
        exit;
    }

    if ($action === 'clear') {
        if ($userId) {
            $clr = $pdo->prepare("DELETE ci FROM cart_items ci JOIN carts c ON ci.cart_id = c.id WHERE c.user_id = ?");
            $clr->execute([$userId]);
        } else {
            unset($_SESSION['guest_cart']);
        }
        unset($_SESSION['applied_coupon']);
        setFlash('info', 'Your cart has been cleared.');
        header('Location: cart.php');
        exit;
    }

    if ($action === 'apply_coupon') {
        $code = strtoupper(trim($_POST['coupon_code'] ?? ''));
        $stmt = $pdo->prepare("
            SELECT * FROM offers 
            WHERE coupon_code = ? AND is_active = 1 AND CURDATE() BETWEEN start_date AND end_date
        ");
        $stmt->execute([$code]);
        $offer = $stmt->fetch();

        if ($offer) {
            $_SESSION['applied_coupon'] = $offer;
            setFlash('success', "Coupon '{$offer['coupon_code']}' applied successfully!");
        } else {
            setFlash('danger', 'Invalid or expired coupon code.');
        }
        header('Location: cart.php');
        exit;
    }

    if ($action === 'remove_coupon') {
        unset($_SESSION['applied_coupon']);
        setFlash('info', 'Coupon removed.');
        header('Location: cart.php');
        exit;
    }
}

// Calculate cart summary
$cart = getCartSummary($pdo, $userId);
$subtotal = $cart['subtotal'];

// Apply Coupon Discount Calculation
$coupon = $_SESSION['applied_coupon'] ?? null;
$discount = 0.00;
$couponNotice = '';

if ($coupon) {
    if ($subtotal < (float)$coupon['min_order_amount']) {
        $couponNotice = "Add " . formatPrice((float)$coupon['min_order_amount'] - $subtotal) . " more to use coupon {$coupon['coupon_code']}.";
    } else {
        if ($coupon['discount_type'] === 'percentage') {
            $discount = round(($subtotal * (float)$coupon['discount_value']) / 100, 2);
        } else {
            $discount = min((float)$coupon['discount_value'], $subtotal);
        }
    }
}

// Delivery fee: Free for subtotal >= 499, else ₹30
$deliveryFee = ($subtotal >= 499 || $subtotal == 0) ? 0.00 : 30.00;
$finalTotal = max(0, $subtotal - $discount + $deliveryFee);

require __DIR__ . '/includes/header.php';
?>

<div class="row g-4 mb-5">
    <div class="col-12">
        <h2 class="fw-bold mb-3"><i class="bi bi-cart3 text-kirana me-2"></i> Your Shopping Basket</h2>
    </div>

    <?php if (empty($cart['items'])): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm p-5 text-center rounded-4 bg-white">
                <div class="display-1 text-muted mb-3"><i class="bi bi-basket3"></i></div>
                <h3 class="fw-bold text-dark">Your basket is currently empty</h3>
                <p class="text-muted">Looks like you haven't added any fresh groceries or provisions yet.</p>
                <div>
                    <a href="products.php" class="btn btn-kirana btn-lg px-4 rounded-pill shadow-sm">
                        <i class="bi bi-bag-plus me-2"></i> Start Shopping
                    </a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- Items Table Column -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white mb-3">
                <div class="table-responsive">
                    <table class="table table-kirana align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 45%;">Product</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cart['items'] as $item): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <img src="uploads/products/<?= escape($item['image'] ?: 'default-product.svg') ?>" 
                                                 alt="<?= escape($item['product_name']) ?>" 
                                                 width="60" height="60" class="img-thumbnail rounded-3 p-1">
                                            <div>
                                                <a href="product-details.php?id=<?= $item['product_id'] ?>" class="fw-bold text-dark text-decoration-none">
                                                    <?= escape($item['product_name']) ?>
                                                </a>
                                                <div class="text-muted small"><?= escape($item['unit']) ?></div>
                                                <?php if (!$item['in_stock']): ?>
                                                    <span class="badge bg-danger small">Only <?= $item['stock_quantity'] ?> left in stock</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="fw-semibold text-secondary"><?= formatPrice($item['price']) ?></td>
                                    <td>
                                        <!-- Quantity Stepper Form -->
                                        <form action="cart.php" method="POST" class="d-inline-block">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                                            <div class="qty-stepper">
                                                <button type="button" class="btn-qty-minus">-</button>
                                                <input type="number" name="quantity" class="cart-qty-input" value="<?= $item['quantity'] ?>" min="1" max="<?= $item['stock_quantity'] ?>">
                                                <button type="button" class="btn-qty-plus">+</button>
                                            </div>
                                        </form>
                                    </td>
                                    <td class="fw-bold text-dark"><?= formatPrice($item['subtotal']) ?></td>
                                    <td>
                                        <form action="cart.php" method="POST" class="d-inline">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="remove">
                                            <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Remove from cart">
                                                <i class="bi bi-trash3 fs-5"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top">
                    <a href="products.php" class="btn btn-outline-secondary rounded-pill btn-sm">
                        <i class="bi bi-arrow-left me-1"></i> Add More Products
                    </a>
                    <form action="cart.php" method="POST" data-confirm="Are you sure you want to empty your basket?">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="clear">
                        <button type="submit" class="btn btn-outline-danger rounded-pill btn-sm">
                            <i class="bi bi-trash me-1"></i> Empty Cart
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Summary & Checkout Column -->
        <div class="col-lg-4">
            <!-- Coupon Card -->
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-3">
                <h6 class="fw-bold text-dark mb-3"><i class="bi bi-percent text-warning me-1"></i> Apply Coupon Offer</h6>
                <?php if ($coupon): ?>
                    <div class="alert alert-success d-flex justify-content-between align-items-center py-2 px-3 mb-0">
                        <div>
                            <strong><?= escape($coupon['coupon_code']) ?></strong>
                            <div class="small text-muted"><?= escape($coupon['title']) ?></div>
                        </div>
                        <form action="cart.php" method="POST" class="m-0">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="remove_coupon">
                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">Remove</button>
                        </form>
                    </div>
                <?php else: ?>
                    <form action="cart.php" method="POST" class="d-flex gap-2">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="apply_coupon">
                        <input type="text" name="coupon_code" class="form-control text-uppercase font-monospace" placeholder="e.g. WELCOME50" required>
                        <button type="submit" class="btn btn-outline-dark">Apply</button>
                    </form>
                    <div class="small text-muted mt-2">
                        Try <code>WELCOME50</code> for flat ₹50 off on orders above ₹499!
                    </div>
                <?php endif; ?>

                <?php if ($couponNotice): ?>
                    <div class="alert alert-warning small mt-2 mb-0 py-1"><?= escape($couponNotice) ?></div>
                <?php endif; ?>
            </div>

            <!-- Order Total Card -->
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h5 class="fw-bold text-dark mb-3">Order Price Summary</h5>

                <div class="d-flex justify-content-between mb-2 text-secondary">
                    <span>Items Subtotal:</span>
                    <span><?= formatPrice($subtotal) ?></span>
                </div>

                <?php if ($discount > 0): ?>
                    <div class="d-flex justify-content-between mb-2 text-success fw-semibold">
                        <span>Coupon Savings:</span>
                        <span>-<?= formatPrice($discount) ?></span>
                    </div>
                <?php endif; ?>

                <div class="d-flex justify-content-between mb-2 text-secondary">
                    <span>Delivery Charge:</span>
                    <span>
                        <?php if ($deliveryFee == 0): ?>
                            <strong class="text-success">FREE</strong>
                        <?php else: ?>
                            <?= formatPrice($deliveryFee) ?>
                            <div class="small text-muted" style="font-size: 0.75rem;">(Free on orders ≥ ₹499)</div>
                        <?php endif; ?>
                    </span>
                </div>

                <hr class="my-3">

                <div class="d-flex justify-content-between align-items-baseline mb-4">
                    <span class="h5 fw-bold text-dark mb-0">Total Payable:</span>
                    <span class="h4 fw-bold text-kirana mb-0"><?= formatPrice($finalTotal) ?></span>
                </div>

                <?php if (!$cart['all_in_stock']): ?>
                    <div class="alert alert-danger small mb-3">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i> Some items in your basket have insufficient inventory. Please adjust quantities to proceed.
                    </div>
                    <button class="btn btn-secondary btn-lg w-100 rounded-pill disabled" disabled>
                        Cannot Checkout (Stock Issue)
                    </button>
                <?php else: ?>
                    <a href="checkout.php" class="btn btn-kirana btn-lg w-100 rounded-pill shadow-sm">
                        Proceed to Checkout <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                <?php endif; ?>

                <div class="text-center mt-3 text-muted small">
                    <i class="bi bi-shield-check text-success me-1"></i> Safe &amp; Secure Checkout Guaranteed
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
