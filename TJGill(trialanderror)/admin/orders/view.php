<?php
/**
 * TJ Grill Admin — Order Details View
 */
$pageTitle = 'Order Details';
require_once dirname(__DIR__) . '/includes/auth-check.php';

$orderId = (int)($_GET['id'] ?? 0);
if (!$orderId) {
    header('Location: ' . getAdminUrl('orders/'));
    exit;
}

$order = $db->selectOne("SELECT * FROM orders WHERE order_id = ?", [$orderId]);
if (!$order) {
    header('Location: ' . getAdminUrl('orders/'));
    exit;
}

$items = $db->selectAll(
    "SELECT * FROM order_items WHERE order_id = ? ORDER BY order_item_id ASC",
    [$orderId]
);

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_status' && !empty($_POST['order_status'])) {
        $newStatus = $_POST['order_status'];
        $validStatuses = ['pending','confirmed','preparing','out_for_delivery','delivered','cancelled'];
        if (in_array($newStatus, $validStatuses)) {
            $db->update("UPDATE orders SET order_status = ? WHERE order_id = ?", [$newStatus, $orderId]);
            $order['order_status'] = $newStatus;
        }
    }

    if ($action === 'update_payment' && !empty($_POST['payment_status'])) {
        $newPayment = $_POST['payment_status'];
        $validPayments = ['pending','paid','failed','refunded'];
        if (in_array($newPayment, $validPayments)) {
            $db->update("UPDATE orders SET payment_status = ? WHERE order_id = ?", [$newPayment, $orderId]);
            $order['payment_status'] = $newPayment;
        }
    }

    // Redirect to prevent resubmission
    header('Location: ' . getAdminUrl('orders/view.php?id=' . $orderId));
    exit;
}

// Timeline statuses
$timeline = [
    'pending' => ['label' => 'Order Placed', 'icon' => 'fa-receipt'],
    'confirmed' => ['label' => 'Confirmed', 'icon' => 'fa-check-circle'],
    'preparing' => ['label' => 'Preparing', 'icon' => 'fa-fire-burner'],
    'out_for_delivery' => ['label' => 'Out for Delivery', 'icon' => 'fa-motorcycle'],
    'delivered' => ['label' => 'Delivered', 'icon' => 'fa-check-double'],
];

$statusOrder = array_keys($timeline);
$currentIdx = array_search($order['order_status'], $statusOrder);
if ($currentIdx === false) $currentIdx = -1;

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/sidebar.php';
?>

<!-- Breadcrumb -->
<ul class="breadcrumb">
    <li><a href="<?= getAdminUrl() ?>">Dashboard</a></li>
    <li class="separator"><i class="fas fa-chevron-right"></i></li>
    <li><a href="<?= getAdminUrl('orders/') ?>">Orders</a></li>
    <li class="separator"><i class="fas fa-chevron-right"></i></li>
    <li class="current"><?= e($order['order_number']) ?></li>
</ul>

<div class="page-header">
    <div>
        <h1><i class="fas fa-receipt"></i> Order <?= e($order['order_number']) ?></h1>
        <p class="page-subtitle">Placed <?= formatDateTime($order['created_at']) ?></p>
    </div>
    <div class="page-actions">
        <button onclick="window.print()" class="btn btn-outline"><i class="fas fa-print"></i> Print</button>
        <a href="<?= getAdminUrl('orders/') ?>" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
</div>

<!-- Status Bar -->
<div class="detail-section d-flex align-center justify-between gap-2" style="flex-wrap:wrap;">
    <div class="d-flex align-center gap-2">
        <span class="fw-600">Status:</span>
        <?= statusBadge($order['order_status']) ?>
        <form method="POST" style="display:inline-flex;gap:6px;align-items:center;">
            <input type="hidden" name="action" value="update_status">
            <select name="order_status" class="form-control" style="padding:5px 10px;font-size:12px;width:auto;">
                <?php foreach (['pending','confirmed','preparing','out_for_delivery','delivered','cancelled'] as $s): ?>
                    <option value="<?= $s ?>" <?= $order['order_status'] === $s ? 'selected' : '' ?>><?= ucfirst(str_replace('_',' ',$s)) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-sm btn-primary">Update</button>
        </form>
    </div>
    <div class="d-flex align-center gap-2">
        <span class="fw-600">Payment:</span>
        <?= statusBadge($order['payment_status']) ?>
        <span class="badge badge-secondary"><?= strtoupper(e($order['payment_method'])) ?></span>
        <form method="POST" style="display:inline-flex;gap:6px;align-items:center;">
            <input type="hidden" name="action" value="update_payment">
            <select name="payment_status" class="form-control" style="padding:5px 10px;font-size:12px;width:auto;">
                <?php foreach (['pending','paid','failed','refunded'] as $ps): ?>
                    <option value="<?= $ps ?>" <?= $order['payment_status'] === $ps ? 'selected' : '' ?>><?= ucfirst($ps) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-sm btn-success">Update</button>
        </form>
    </div>
</div>

<div class="grid-2 mb-3">
    <!-- Left Column -->
    <div>
        <!-- Customer Info -->
        <div class="detail-section">
            <h3><i class="fas fa-user"></i> Customer Details</h3>
            <div class="detail-grid">
                <div class="detail-item">
                    <label>Name</label>
                    <span><?= e($order['first_name'] . ' ' . $order['last_name']) ?></span>
                </div>
                <div class="detail-item">
                    <label>Email</label>
                    <span><?= e($order['email']) ?></span>
                </div>
                <div class="detail-item">
                    <label>Phone</label>
                    <span><?= e($order['phone']) ?></span>
                </div>
            </div>
        </div>

        <!-- Delivery Info -->
        <div class="detail-section">
            <h3><i class="fas fa-map-marker-alt"></i> Delivery Information</h3>
            <div class="detail-grid">
                <div class="detail-item" style="grid-column:1/-1;">
                    <label>Address</label>
                    <span><?= e($order['street_address']) ?>, <?= e($order['barangay']) ?>, <?= e($order['city']) ?></span>
                </div>
                <?php if ($order['landmark']): ?>
                <div class="detail-item">
                    <label>Landmark</label>
                    <span><?= e($order['landmark']) ?></span>
                </div>
                <?php endif; ?>
                <div class="detail-item">
                    <label>Delivery Date</label>
                    <span><?= formatDate($order['delivery_date'], 'l, F j, Y') ?></span>
                </div>
                <div class="detail-item">
                    <label>Time Slot</label>
                    <span><?= e($order['delivery_time']) ?></span>
                </div>
            </div>
            <div class="mt-1">
                <button onclick="copyToClipboard('<?= e($order['street_address'] . ', ' . $order['barangay'] . ', ' . $order['city']) ?>')" class="btn btn-sm btn-outline">
                    <i class="fas fa-copy"></i> Copy Address
                </button>
            </div>
        </div>

        <!-- Order Items -->
        <div class="detail-section">
            <h3><i class="fas fa-utensils"></i> Order Items</h3>
            <div class="table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th class="text-center">Qty</th>
                            <th class="text-right">Unit Price</th>
                            <th class="text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-center gap-1">
                                    <?php if ($item['image_url']): ?>
                                        <img src="<?= e($item['image_url']) ?>" alt="" style="width:36px;height:36px;border-radius:6px;object-fit:cover;">
                                    <?php endif; ?>
                                    <span class="cell-name"><?= e($item['item_name']) ?></span>
                                </div>
                            </td>
                            <td class="text-center"><?= (int)$item['quantity'] ?></td>
                            <td class="text-right"><?= formatPeso((float)$item['unit_price']) ?></td>
                            <td class="text-right cell-amount"><?= formatPeso((float)$item['line_total']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="text-right text-muted">Subtotal</td>
                            <td class="text-right"><?= formatPeso((float)$order['subtotal']) ?></td>
                        </tr>
                        <tr>
                            <td colspan="3" class="text-right text-muted">Delivery Fee</td>
                            <td class="text-right"><?= formatPeso((float)$order['delivery_fee']) ?></td>
                        </tr>
                        <tr>
                            <td colspan="3" class="text-right fw-700" style="font-size:15px;">Total</td>
                            <td class="text-right fw-700" style="font-size:15px;"><?= formatPeso((float)$order['total_amount']) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <?php if ($order['special_instructions']): ?>
        <div class="detail-section">
            <h3><i class="fas fa-sticky-note"></i> Special Instructions</h3>
            <p style="font-size:14px;line-height:1.7;"><?= nl2br(e($order['special_instructions'])) ?></p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Right Column: Timeline -->
    <div>
        <div class="detail-section">
            <h3><i class="fas fa-history"></i> Order Timeline</h3>
            <div class="timeline">
                <?php foreach ($timeline as $tStatus => $tInfo):
                    $idx = array_search($tStatus, $statusOrder);
                    $isDone = $idx <= $currentIdx;
                    $isCurrent = $idx === $currentIdx;
                ?>
                <div class="timeline-item">
                    <div class="timeline-dot <?= $isDone ? 'completed' : '' ?> <?= $isCurrent ? 'active' : '' ?>"></div>
                    <div class="timeline-content">
                        <strong><?= $tInfo['label'] ?></strong>
                        <span>
                            <?php if ($isDone && $tStatus === 'pending'): ?>
                                <?= formatDateTime($order['created_at']) ?>
                            <?php elseif ($isDone): ?>
                                Completed
                            <?php else: ?>
                                Pending
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
                <?php endforeach; ?>

                <?php if ($order['order_status'] === 'cancelled'): ?>
                <div class="timeline-item">
                    <div class="timeline-dot" style="background:var(--admin-danger);border-color:var(--admin-danger);"></div>
                    <div class="timeline-content">
                        <strong style="color:var(--admin-danger);">Cancelled</strong>
                        <span><?= formatDateTime($order['updated_at']) ?></span>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
