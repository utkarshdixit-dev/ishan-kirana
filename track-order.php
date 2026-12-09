<?php
/**
 * Track Order Page with Visual Stepper
 * Ishan Kirana Store
 */

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Track Order Status';
$orderNumber = trim($_GET['order'] ?? '');
$order = null;
$orderItems = [];

if ($orderNumber !== '') {
    $stmt = $pdo->prepare("
        SELECT o.*, u.name AS customer_name, u.email AS customer_email 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        WHERE o.order_number = ?
    ");
    $stmt->execute([$orderNumber]);
    $order = $stmt->fetch();

    if ($order) {
        $iStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $iStmt->execute([$order['id']]);
        $orderItems = $iStmt->fetchAll();
    }
}

// Order workflow stages
$stages = ['Pending', 'Confirmed', 'Processing', 'Ready for Delivery', 'Delivered'];
$currentStatus = $order['order_status'] ?? '';
$isCancelled = ($currentStatus === 'Cancelled');

function getStageIndex(string $status, array $stages): int {
    $pos = array_search($status, $stages);
    return ($pos !== false) ? $pos : 0;
}

$currentStageIndex = getStageIndex($currentStatus, $stages);

require __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center mb-5">
    <div class="col-lg-10">
        <!-- Search Order Bar -->
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
            <h3 class="fw-bold text-dark mb-1"><i class="bi bi-truck text-kirana me-2"></i> Track Your Grocery Order</h3>
            <p class="text-muted small mb-3">Enter your Ishan Kirana Order Number (e.g. IK-20261015-XXXXXX or ORD-...) to view live delivery status</p>

            <form action="track-order.php" method="GET" class="row g-2">
                <div class="col-md-9">
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-receipt font-monospace"></i></span>
                        <input type="text" name="order" class="form-control font-monospace" placeholder="Enter Order Number" value="<?= escape($orderNumber) ?>" required>
                    </div>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-kirana w-100 rounded-pill">
                        <i class="bi bi-search me-1"></i> Track Order
                    </button>
                </div>
            </form>
        </div>

        <?php if ($orderNumber !== '' && !$order): ?>
            <div class="alert alert-warning shadow-sm text-center p-4 rounded-4">
                <i class="bi bi-exclamation-triangle-fill fs-3 text-warning d-block mb-2"></i>
                <h5 class="fw-bold">No Order Found</h5>
                <p class="mb-0 text-secondary">We couldn't locate any order matching reference <code><?= escape($orderNumber) ?></code>. Please verify the number from your confirmation email or order history.</p>
            </div>
        <?php elseif ($order): ?>
            <!-- Order Tracking Stepper Display -->
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white mb-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4 pb-3 border-bottom">
                    <div>
                        <span class="text-muted small">Tracking Order</span>
                        <h4 class="fw-bold font-monospace text-kirana mb-0"><?= escape($order['order_number']) ?></h4>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <?= getOrderBadge($order['order_status']) ?>
                        <?= getPaymentBadge($order['payment_status']) ?>
                    </div>
                </div>

                <?php if ($isCancelled): ?>
                    <div class="alert alert-danger p-3 rounded-3 mb-4">
                        <h6 class="fw-bold mb-1"><i class="bi bi-x-octagon-fill me-2"></i> Order Cancelled</h6>
                        <p class="small mb-1">This order was cancelled on <?= formatDate($order['cancelled_at'] ?? $order['updated_at']) ?>.</p>
                        <?php if (!empty($order['cancellation_reason'])): ?>
                            <div class="small"><strong>Reason:</strong> <?= escape($order['cancellation_reason']) ?></div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <!-- Visual Progress Bar -->
                    <div class="position-relative my-4 px-2">
                        <div class="progress" style="height: 6px;">
                            <?php 
                                $percentage = ($currentStageIndex / (count($stages) - 1)) * 100;
                            ?>
                            <div class="progress-bar bg-success" role="progressbar" style="width: <?= $percentage ?>%;" aria-valuenow="<?= $percentage ?>" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>

                        <div class="d-flex justify-content-between position-relative" style="top: -18px;">
                            <?php foreach ($stages as $idx => $stg): ?>
                                <?php 
                                    $isPassed = ($idx <= $currentStageIndex);
                                    $isCurrent = ($idx === $currentStageIndex);
                                ?>
                                <div class="text-center" style="width: 80px;">
                                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center mx-auto shadow-sm <?= $isPassed ? 'bg-success text-white' : 'bg-light text-secondary border' ?>" style="width: 32px; height: 32px; font-size: 0.85rem;">
                                        <?php if ($isPassed): ?>
                                            <i class="bi bi-check-lg"></i>
                                        <?php else: ?>
                                            <?= $idx + 1 ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="small mt-2 <?= $isCurrent ? 'fw-bold text-success' : ($isPassed ? 'text-dark' : 'text-muted') ?>" style="font-size: 0.75rem; line-height: 1.2;">
                                        <?= escape($stg) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Order Details & Delivery Summary Grid -->
                <div class="row g-4 mt-2">
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3 h-100 border">
                            <h6 class="fw-bold text-dark mb-2"><i class="bi bi-geo-alt-fill text-success me-1"></i> Delivery Details</h6>
                            <p class="small text-secondary mb-1"><strong>Recipient:</strong> <?= escape($order['customer_name']) ?></p>
                            <p class="small text-secondary mb-1"><strong>Contact Phone:</strong> <?= escape($order['phone']) ?></p>
                            <p class="small text-secondary mb-1"><strong>Address:</strong> <?= escape($order['delivery_address']) ?></p>
                            <?php if (!empty($order['customer_notes'])): ?>
                                <p class="small text-secondary mb-0"><strong>Delivery Note:</strong> <?= escape($order['customer_notes']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3 h-100 border">
                            <h6 class="fw-bold text-dark mb-2"><i class="bi bi-receipt-cutoff text-success me-1"></i> Payment &amp; Timing</h6>
                            <p class="small text-secondary mb-1"><strong>Payment Mode:</strong> <?= escape($order['payment_method']) ?> (<?= escape($order['payment_status']) ?>)</p>
                            <p class="small text-secondary mb-1"><strong>Order Placed:</strong> <?= formatDate($order['created_at']) ?></p>
                            <p class="small text-secondary mb-1"><strong>Last Updated:</strong> <?= formatDate($order['updated_at']) ?></p>
                            <p class="small text-secondary mb-0"><strong>Payable Amount:</strong> <span class="h6 fw-bold text-dark"><?= formatPrice($order['final_amount']) ?></span></p>
                        </div>
                    </div>
                </div>

                <!-- Itemized Breakdown -->
                <div class="mt-4">
                    <h6 class="fw-bold text-dark mb-3">Ordered Items Summary</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle small mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Item Name</th>
                                    <th class="text-center">Quantity</th>
                                    <th class="text-end">Unit Price</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orderItems as $item): ?>
                                    <tr>
                                        <td><?= escape($item['product_name']) ?></td>
                                        <td class="text-center"><?= $item['quantity'] ?></td>
                                        <td class="text-end"><?= formatPrice($item['unit_price']) ?></td>
                                        <td class="text-end fw-semibold"><?= formatPrice($item['subtotal']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if ((float)$order['discount_amount'] > 0): ?>
                                    <tr class="table-light text-success">
                                        <td colspan="3" class="text-end fw-bold">Discount:</td>
                                        <td class="text-end fw-bold">-<?= formatPrice($order['discount_amount']) ?></td>
                                    </tr>
                                <?php endif; ?>
                                <tr class="table-light">
                                    <td colspan="3" class="text-end fw-bold">Grand Total:</td>
                                    <td class="text-end fw-bold text-kirana"><?= formatPrice($order['final_amount']) ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
