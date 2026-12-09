<?php
/**
 * Checkout and Transactional Order Placement Page
 * Ishan Kirana Store
 */

require_once __DIR__ . '/includes/functions.php';

requireLogin('checkout.php');

$userId = getCurrentUserId();
$pageTitle = 'Checkout';

// Fetch User profile details for pre-filling delivery info
$uStmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$uStmt->execute([$userId]);
$user = $uStmt->fetch();

// Fetch current cart items
$cart = getCartSummary($pdo, $userId);

if (empty($cart['items'])) {
    setFlash('warning', 'Your shopping cart is empty. Please add products before checking out.');
    header('Location: products.php');
    exit;
}

if (!$cart['all_in_stock']) {
    setFlash('danger', 'One or more items in your cart exceed currently available inventory. Please adjust quantities.');
    header('Location: cart.php');
    exit;
}

$subtotal = $cart['subtotal'];
$coupon = $_SESSION['applied_coupon'] ?? null;
$discount = 0.00;

if ($coupon && $subtotal >= (float)$coupon['min_order_amount']) {
    if ($coupon['discount_type'] === 'percentage') {
        $discount = round(($subtotal * (float)$coupon['discount_value']) / 100, 2);
    } else {
        $discount = min((float)$coupon['discount_value'], $subtotal);
    }
}

$deliveryFee = ($subtotal >= 499) ? 0.00 : 30.00;
$finalTotal = max(0, $subtotal - $discount + $deliveryFee);
$errors = [];

// Handle Order Placement POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    enforceCsrf();

    $deliveryAddress = trim($_POST['delivery_address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $city = trim($_POST['city'] ?? 'Lucknow');
    $pincode = trim($_POST['pincode'] ?? '');
    $customerNotes = trim($_POST['customer_notes'] ?? '');
    $paymentMethod = $_POST['payment_method'] ?? 'COD';

    if (empty($deliveryAddress)) {
        $errors[] = 'Delivery address is required.';
    }
    if (empty($phone) || !preg_match('/^[0-9]{10}$/', $phone)) {
        $errors[] = 'A valid 10-digit mobile number is required for order delivery.';
    }

    if (empty($errors)) {
        $fullAddress = $deliveryAddress . ', ' . $city . ' - ' . $pincode;
        $orderNumber = generateOrderNumber();

        // ATOMIC TRANSACTION: Lock rows, check stock, compute verified total, insert order & update stock
        try {
            $pdo->beginTransaction();

            // 1. Get user cart id
            $cStmt = $pdo->prepare("SELECT id FROM carts WHERE user_id = ? FOR UPDATE");
            $cStmt->execute([$userId]);
            $cartId = (int)$cStmt->fetchColumn();

            if (!$cartId) {
                throw new Exception("Cart not found for user.");
            }

            // 2. Fetch cart items with lock
            $ciStmt = $pdo->prepare("
                SELECT ci.product_id, ci.quantity 
                FROM cart_items ci 
                WHERE ci.cart_id = ?
            ");
            $ciStmt->execute([$cartId]);
            $cartItemsToOrder = $ciStmt->fetchAll();

            if (empty($cartItemsToOrder)) {
                throw new Exception("Your cart is empty.");
            }

            $verifiedSubtotal = 0.00;
            $orderItemsData = [];

            // 3. Re-verify each product price & stock in DB with pessimistic lock (FOR UPDATE)
            $prodLockStmt = $pdo->prepare("
                SELECT id, product_name, price, stock_quantity, is_active 
                FROM products 
                WHERE id = ? 
                FOR UPDATE
            ");

            foreach ($cartItemsToOrder as $ci) {
                $pId = (int)$ci['product_id'];
                $reqQty = (int)$ci['quantity'];

                $prodLockStmt->execute([$pId]);
                $dbProd = $prodLockStmt->fetch();

                if (!$dbProd || !(bool)$dbProd['is_active']) {
                    throw new Exception("Product '" . ($dbProd['product_name'] ?? "ID $pId") . "' is no longer available.");
                }

                if ((int)$dbProd['stock_quantity'] < $reqQty) {
                    throw new Exception("Insufficient stock for '{$dbProd['product_name']}'. Only {$dbProd['stock_quantity']} available, but you requested {$reqQty}.");
                }

                $lineSubtotal = (float)$dbProd['price'] * $reqQty;
                $verifiedSubtotal += $lineSubtotal;

                $orderItemsData[] = [
                    'product_id' => $pId,
                    'product_name' => $dbProd['product_name'],
                    'quantity' => $reqQty,
                    'unit_price' => (float)$dbProd['price'],
                    'subtotal' => $lineSubtotal
                ];
            }

            // 4. Re-calculate discount based on server-verified total
            $verifiedDiscount = 0.00;
            if ($coupon && $verifiedSubtotal >= (float)$coupon['min_order_amount']) {
                if ($coupon['discount_type'] === 'percentage') {
                    $verifiedDiscount = round(($verifiedSubtotal * (float)$coupon['discount_value']) / 100, 2);
                } else {
                    $verifiedDiscount = min((float)$coupon['discount_value'], $verifiedSubtotal);
                }
            }

            $verifiedDeliveryFee = ($verifiedSubtotal >= 499) ? 0.00 : 30.00;
            $verifiedFinalTotal = max(0, $verifiedSubtotal - $verifiedDiscount + $verifiedDeliveryFee);

            // 5. Insert Order
            $orderInsert = $pdo->prepare("
                INSERT INTO orders (
                    user_id, order_number, total_amount, discount_amount, final_amount, 
                    delivery_address, phone, customer_notes, payment_method, payment_status, order_status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', 'Pending')
            ");
            $orderInsert->execute([
                $userId,
                $orderNumber,
                $verifiedSubtotal,
                $verifiedDiscount,
                $verifiedFinalTotal,
                $fullAddress,
                $phone,
                $customerNotes ?: null,
                $paymentMethod
            ]);

            $orderId = (int)$pdo->lastInsertId();

            // 6. Insert Order Items and Decrement Inventory atomically
            $itemInsert = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price, subtotal) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            $stockUpdate = $pdo->prepare("
                UPDATE products 
                SET stock_quantity = stock_quantity - ? 
                WHERE id = ?
            ");

            foreach ($orderItemsData as $item) {
                // Insert item record
                $itemInsert->execute([
                    $orderId,
                    $item['product_id'],
                    $item['product_name'],
                    $item['quantity'],
                    $item['unit_price'],
                    $item['subtotal']
                ]);

                // Reduce stock
                $stockUpdate->execute([$item['quantity'], $item['product_id']]);
            }

            // 7. Clear user's cart
            $clearCart = $pdo->prepare("DELETE FROM cart_items WHERE cart_id = ?");
            $clearCart->execute([$cartId]);

            // Clear session coupon
            unset($_SESSION['applied_coupon']);

            // 8. Commit the transaction
            $pdo->commit();

            // Redirect to success confirmation page
            header("Location: order-success.php?order=" . urlencode($orderNumber));
            exit;

        } catch (Exception $e) {
            // Rollback everything if any error or stock conflict occurred
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log("Order Placement Exception: " . $e->getMessage());
            $errors[] = $e->getMessage();
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="row g-4 mb-5">
    <div class="col-12">
        <h2 class="fw-bold mb-3"><i class="bi bi-shield-lock text-kirana me-2"></i> Finalize Order Checkout</h2>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="col-12">
            <div class="alert alert-danger shadow-sm">
                <h6 class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-2"></i> Order Could Not Be Completed:</h6>
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= escape($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <div class="col-lg-7">
        <form action="checkout.php" method="POST" id="checkoutForm">
            <?= csrfField() ?>
            <input type="hidden" name="place_order" value="1">

            <!-- Delivery Information Card -->
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                <h5 class="fw-bold text-dark mb-3"><i class="bi bi-geo-alt-fill text-kirana me-2"></i> Delivery Information</h5>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Customer Name</label>
                        <input type="text" class="form-control" value="<?= escape($user['name']) ?>" readonly disabled>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Contact Mobile <span class="text-danger">*</span></label>
                        <input type="tel" name="phone" class="form-control" value="<?= escape($user['phone']) ?>" pattern="[0-9]{10}" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Street Delivery Address <span class="text-danger">*</span></label>
                    <textarea name="delivery_address" class="form-control" rows="2" placeholder="House/Flat number, Building name, Street, Landmark" required><?= escape($user['address'] ?? '') ?></textarea>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">City</label>
                        <input type="text" name="city" class="form-control" value="<?= escape($user['city'] ?? 'Lucknow') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Pincode</label>
                        <input type="text" name="pincode" class="form-control" value="<?= escape($user['pincode'] ?? '226001') ?>" placeholder="e.g. 226024" required>
                    </div>
                </div>

                <div class="mb-0">
                    <label class="form-label small fw-semibold">Delivery Instructions / Remarks (Optional)</label>
                    <input type="text" name="customer_notes" class="form-control" placeholder="e.g. Ring bell twice, leave with guard, call on arrival">
                </div>
            </div>

            <!-- Payment Method Card -->
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                <h5 class="fw-bold text-dark mb-3"><i class="bi bi-wallet2 text-kirana me-2"></i> Payment Selection</h5>

                <div class="form-check p-3 border rounded-3 bg-light mb-3">
                    <input class="form-check-input ms-0 me-3" type="radio" name="payment_method" id="payCOD" value="COD" checked>
                    <label class="form-check-label d-block" for="payCOD">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-dark"><i class="bi bi-cash-stack text-success me-1"></i> Cash on Delivery (COD)</span>
                            <span class="badge bg-success">Recommended</span>
                        </div>
                        <div class="small text-muted mt-1">
                            Pay with cash or UPI QR directly to the delivery person upon receiving your rations at home.
                        </div>
                    </label>
                </div>

                <div class="form-check p-3 border rounded-3 bg-white opacity-75">
                    <input class="form-check-input ms-0 me-3" type="radio" name="payment_method" id="payOnline" value="Online-Pending" disabled>
                    <label class="form-check-label d-block" for="payOnline">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-secondary"><i class="bi bi-credit-card me-1"></i> Online UPI / Net Banking / Cards</span>
                            <span class="badge bg-secondary">Coming Soon (v2.0)</span>
                        </div>
                        <div class="small text-muted mt-1">
                            Direct Razorpay / Payment Gateway integration is planned in the next semester update.
                        </div>
                    </label>
                </div>
            </div>

            <button type="submit" class="btn btn-kirana btn-lg w-100 rounded-pill shadow mb-4">
                <i class="bi bi-check-circle-fill me-2"></i> Confirm &amp; Place Order (<?= formatPrice($finalTotal) ?>)
            </button>
        </form>
    </div>

    <!-- Order Items Review Column -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white sticky-top" style="top: 85px;">
            <h5 class="fw-bold text-dark mb-3">Order Items (<?= count($cart['items']) ?>)</h5>

            <div class="table-responsive mb-3" style="max-height: 280px; overflow-y: auto;">
                <table class="table table-sm align-middle small mb-0">
                    <tbody>
                        <?php foreach ($cart['items'] as $item): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold text-dark"><?= escape($item['product_name']) ?></div>
                                    <div class="text-muted"><?= $item['quantity'] ?> × <?= formatPrice($item['price']) ?> (<?= escape($item['unit']) ?>)</div>
                                </td>
                                <td class="text-end fw-bold"><?= formatPrice($item['subtotal']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <hr class="my-2">

            <div class="d-flex justify-content-between mb-1 small text-secondary">
                <span>Subtotal:</span>
                <span><?= formatPrice($subtotal) ?></span>
            </div>

            <?php if ($discount > 0): ?>
                <div class="d-flex justify-content-between mb-1 small text-success fw-semibold">
                    <span>Coupon Savings (<?= escape($coupon['coupon_code'] ?? '') ?>):</span>
                    <span>-<?= formatPrice($discount) ?></span>
                </div>
            <?php endif; ?>

            <div class="d-flex justify-content-between mb-2 small text-secondary">
                <span>Delivery:</span>
                <span><?= $deliveryFee == 0 ? '<strong class="text-success">FREE</strong>' : formatPrice($deliveryFee) ?></span>
            </div>

            <hr class="my-2">

            <div class="d-flex justify-content-between align-items-baseline mb-3">
                <span class="h6 fw-bold text-dark mb-0">Final Amount:</span>
                <span class="h4 fw-bold text-kirana mb-0"><?= formatPrice($finalTotal) ?></span>
            </div>

            <div class="alert alert-info py-2 px-3 small mb-0">
                <i class="bi bi-info-circle-fill me-1"></i> Stock will be reserved immediately upon clicking Confirm Order.
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
