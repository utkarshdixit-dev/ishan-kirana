<?php
/**
 * Order Success & Confirmation Page
 * Ishan Kirana Store
 */

require_once __DIR__ . '/includes/functions.php';

requireLogin('login.php');

$userId = getCurrentUserId();
$orderNumber = trim($_GET['order'] ?? '');

$stmt = $pdo->prepare("
    SELECT * FROM orders 
    WHERE order_number = ? AND user_id = ?
");
$stmt->execute([$orderNumber, $userId]);
$order = $stmt->fetch();

if (!$order) {
    setFlash('warning', 'Order record not found.');
    header('Location: index.php');
    exit;
}

// Fetch items
$itemsStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$itemsStmt->execute([$order['id']]);
$items = $itemsStmt->fetchAll();

$pageTitle = 'Order Placed Successfully';

require __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center my-4">
    <div class="col-md-9 col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white text-center mb-4">
            <div class="rounded-circle bg-primary-subtle d-inline-flex align-items-center justify-content-center p-4 mx-auto mb-3" style="width: 90px; height: 90px;">
                <i class="bi bi-check2-circle text-primary display-4"></i>
            </div>
            
            <h2 class="fw-bold text-dark mb-1">Thank You For Your Order!</h2>
            <p class="text-muted mb-3">Your grocery order has been successfully placed with Ishan Kirana.</p>

            <div class="bg-light p-3 rounded-3 d-inline-block mx-auto mb-4 border">
                <span class="text-secondary small">Order Reference Number:</span>
                <div class="h4 fw-bold font-monospace text-kirana mb-0"><?= escape($order['order_number']) ?></div>
            </div>

            <!-- Order Details Box -->
            <div class="card border rounded-3 p-3 text-start mb-4 bg-light">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <small class="text-muted">Order Date &amp; Time:</small>
                        <div class="fw-semibold text-dark"><?= formatDate($order['created_at']) ?></div>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-muted">Payment Mode:</small>
                        <div class="fw-semibold text-dark"><?= escape($order['payment_method']) ?> (<?= escape($order['payment_status']) ?>)</div>
                    </div>
                    <div class="col-12">
                        <small class="text-muted">Delivery Address:</small>
                        <div class="fw-semibold text-dark"><?= escape($order['delivery_address']) ?></div>
                    </div>
                    <?php if (!empty($order['customer_notes'])): ?>
                    <div class="col-12">
                        <small class="text-muted">Instructions:</small>
                        <div class="fw-semibold text-dark"><?= escape($order['customer_notes']) ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Ordered Items List -->
            <div class="table-responsive text-start mb-4">
                <table class="table table-bordered table-sm align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Item Description</th>
                            <th class="text-center">Qty</th>
                            <th class="text-end">Price</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?= escape($item['product_name']) ?></td>
                                <td class="text-center"><?= $item['quantity'] ?></td>
                                <td class="text-end"><?= formatPrice($item['unit_price']) ?></td>
                                <td class="text-end fw-semibold"><?= formatPrice($item['subtotal']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ((float)$order['discount_amount'] > 0): ?>
                            <tr class="table-light text-success">
                                <td colspan="3" class="text-end fw-bold">Discount Applied:</td>
                                <td class="text-end fw-bold">-<?= formatPrice($order['discount_amount']) ?></td>
                            </tr>
                        <?php endif; ?>
                        <tr class="table-light">
                            <td colspan="3" class="text-end fw-bold">Grand Total Payable:</td>
                            <td class="text-end fw-bold text-kirana h6 mb-0"><?= formatPrice($order['final_amount']) ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Next Steps & Action Buttons -->
            <div class="d-flex flex-wrap justify-content-center gap-3">
                <a href="track-order.php?order=<?= urlencode($order['order_number']) ?>" class="btn btn-kirana px-4 rounded-pill">
                    <i class="bi bi-truck me-1"></i> Track Order Status
                </a>
                <a href="my-orders.php" class="btn btn-outline-secondary px-4 rounded-pill">
                    <i class="bi bi-clock-history me-1"></i> View Order History
                </a>
                <a href="products.php" class="btn btn-outline-dark px-4 rounded-pill">
                    <i class="bi bi-bag-plus me-1"></i> Continue Shopping
                </a>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
