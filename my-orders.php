<?php
/**
 * Customer Order History & Cancellation Handling
 * Ishan Kirana Store
 */

require_once __DIR__ . '/includes/functions.php';

requireLogin('login.php');

$userId = getCurrentUserId();
$pageTitle = 'My Orders';

// Handle Order Cancellation Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order'])) {
    enforceCsrf();

    $orderId = (int)($_POST['order_id'] ?? 0);
    $reason = trim($_POST['cancel_reason'] ?? 'Customer requested cancellation');

    // Fetch order to verify eligibility
    $oStmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
    $oStmt->execute([$orderId, $userId]);
    $orderToCancel = $oStmt->fetch();

    if (!$orderToCancel) {
        setFlash('danger', 'Order not found.');
    } elseif (!in_array($orderToCancel['order_status'], ['Pending', 'Confirmed'])) {
        setFlash('warning', "Order {$orderToCancel['order_number']} is currently in '{$orderToCancel['order_status']}' status and cannot be cancelled.");
    } else {
        // ATOMIC TRANSACTION: Restore stock & update order status
        try {
            $pdo->beginTransaction();

            // Lock order row
            $chkLock = $pdo->prepare("SELECT order_status FROM orders WHERE id = ? FOR UPDATE");
            $chkLock->execute([$orderId]);
            $currentStatus = $chkLock->fetchColumn();

            if (!in_array($currentStatus, ['Pending', 'Confirmed'])) {
                throw new Exception("Order status has changed and can no longer be cancelled.");
            }

            // Fetch order items to restore inventory
            $itemStmt = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
            $itemStmt->execute([$orderId]);
            $items = $itemStmt->fetchAll();

            $restockStmt = $pdo->prepare("
                UPDATE products 
                SET stock_quantity = stock_quantity + ? 
                WHERE id = ?
            ");

            foreach ($items as $item) {
                if (!empty($item['product_id'])) {
                    $restockStmt->execute([$item['quantity'], $item['product_id']]);
                }
            }

            // Update order status to Cancelled
            $updateOrder = $pdo->prepare("
                UPDATE orders 
                SET order_status = 'Cancelled', cancellation_reason = ?, cancelled_at = NOW() 
                WHERE id = ?
            ");
            $updateOrder->execute([$reason, $orderId]);

            $pdo->commit();
            setFlash('success', "Order {$orderToCancel['order_number']} has been cancelled and store stock restored.");
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log("Cancellation Error: " . $e->getMessage());
            setFlash('danger', 'Error cancelling order: ' . $e->getMessage());
        }
    }

    header('Location: my-orders.php');
    exit;
}

// Fetch all orders for this customer
$stmt = $pdo->prepare("
    SELECT o.*, COUNT(oi.id) AS item_count 
    FROM orders o 
    LEFT JOIN order_items oi ON o.id = oi.order_id 
    WHERE o.user_id = ? 
    GROUP BY o.id 
    ORDER BY o.id DESC
");
$stmt->execute([$userId]);
$orders = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="row g-4 mb-5">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h2 class="fw-bold mb-1"><i class="bi bi-bag-check text-kirana me-2"></i> My Order History</h2>
                <p class="text-muted small mb-0">Track, review, or cancel your recent grocery orders</p>
            </div>
            <a href="products.php" class="btn btn-outline-kirana rounded-pill btn-sm">
                <i class="bi bi-cart-plus me-1"></i> Order Groceries
            </a>
        </div>
    </div>

    <?php if (empty($orders)): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm p-5 text-center rounded-4 bg-white">
                <div class="display-1 text-muted mb-3"><i class="bi bi-receipt"></i></div>
                <h4 class="fw-bold text-dark">No Orders Yet</h4>
                <p class="text-muted">You haven't placed any grocery orders with Ishan Kirana yet.</p>
                <div>
                    <a href="products.php" class="btn btn-kirana rounded-pill px-4">Browse Catalogue</a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
                <div class="table-responsive">
                    <table class="table table-hover table-kirana align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Order Ref</th>
                                <th>Placed On</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Payment</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $ord): ?>
                                <tr>
                                    <td>
                                        <a href="track-order.php?order=<?= urlencode($ord['order_number']) ?>" class="fw-bold font-monospace text-kirana text-decoration-none">
                                            <?= escape($ord['order_number']) ?>
                                        </a>
                                    </td>
                                    <td class="small text-secondary"><?= formatDate($ord['created_at']) ?></td>
                                    <td><span class="badge bg-light text-dark border"><?= $ord['item_count'] ?> item<?= $ord['item_count'] > 1 ? 's' : '' ?></span></td>
                                    <td class="fw-bold text-dark"><?= formatPrice($ord['final_amount']) ?></td>
                                    <td>
                                        <?= getPaymentBadge($ord['payment_status']) ?>
                                        <span class="small text-muted d-block"><?= escape($ord['payment_method']) ?></span>
                                    </td>
                                    <td><?= getOrderBadge($ord['order_status']) ?></td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <a href="track-order.php?order=<?= urlencode($ord['order_number']) ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-2" title="Track Order">
                                                <i class="bi bi-eye"></i> Track
                                            </a>

                                            <!-- Cancellation button if eligible -->
                                            <?php if (in_array($ord['order_status'], ['Pending', 'Confirmed'])): ?>
                                                <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2" data-bs-toggle="modal" data-bs-target="#cancelModal<?= $ord['id'] ?>">
                                                    <i class="bi bi-x-circle"></i> Cancel
                                                </button>

                                                <!-- Cancellation Confirmation Modal -->
                                                <div class="modal fade" id="cancelModal<?= $ord['id'] ?>" tabindex="-1" aria-hidden="true">
                                                    <div class="modal-dialog modal-dialog-centered">
                                                        <div class="modal-content rounded-4 border-0 shadow">
                                                            <div class="modal-header border-0 pb-0">
                                                                <h5 class="modal-title fw-bold text-danger"><i class="bi bi-exclamation-octagon me-1"></i> Cancel Order</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                            </div>
                                                            <form action="my-orders.php" method="POST">
                                                                <?= csrfField() ?>
                                                                <input type="hidden" name="cancel_order" value="1">
                                                                <input type="hidden" name="order_id" value="<?= $ord['id'] ?>">

                                                                <div class="modal-body text-start">
                                                                    <p class="text-secondary small">
                                                                        Are you sure you want to cancel order <strong class="text-dark font-monospace"><?= escape($ord['order_number']) ?></strong>?
                                                                        The reserved stock will be immediately returned to store inventory.
                                                                    </p>
                                                                    <div class="mb-3">
                                                                        <label class="form-label small fw-semibold">Reason for Cancellation</label>
                                                                        <select name="cancel_reason" class="form-select form-select-sm" required>
                                                                            <option value="Ordered by mistake">Ordered by mistake</option>
                                                                            <option value="Need to change delivery address">Need to change delivery address</option>
                                                                            <option value="Want to add more items">Want to add more items</option>
                                                                            <option value="Found alternative / No longer needed">Found alternative / No longer needed</option>
                                                                        </select>
                                                                    </div>
                                                                </div>
                                                                <div class="modal-footer border-0 pt-0">
                                                                    <button type="button" class="btn btn-light rounded-pill btn-sm" data-bs-dismiss="modal">Keep Order</button>
                                                                    <button type="submit" class="btn btn-danger rounded-pill btn-sm">Yes, Cancel Order</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
