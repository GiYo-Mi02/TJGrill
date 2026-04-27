<?php
/**
 * TJ Grill Admin — Orders List
 */
$pageTitle = 'Orders';
require_once dirname(__DIR__) . '/includes/auth-check.php';

// ── Filters ──
$status = $_GET['status'] ?? '';
$payment = $_GET['payment'] ?? '';
$dateFrom = $_GET['from'] ?? '';
$dateTo = $_GET['to'] ?? '';
$search = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;

// Build WHERE
$where = '1=1';
$params = [];

if ($status) {
    $where .= ' AND o.order_status = ?';
    $params[] = $status;
}
if ($payment) {
    $where .= ' AND o.payment_method = ?';
    $params[] = $payment;
}
if ($dateFrom) {
    $where .= ' AND o.delivery_date >= ?';
    $params[] = $dateFrom;
}
if ($dateTo) {
    $where .= ' AND o.delivery_date <= ?';
    $params[] = $dateTo;
}
if ($search) {
    $where .= ' AND (o.order_number LIKE ? OR o.first_name LIKE ? OR o.last_name LIKE ? OR o.phone LIKE ?)';
    $s = "%{$search}%";
    $params = array_merge($params, [$s, $s, $s, $s]);
}

$totalOrders = (int)$db->selectValue("SELECT COUNT(*) FROM orders o WHERE {$where}", $params);
$totalPages = max(1, ceil($totalOrders / $perPage));

$orders = $db->selectAll(
    "SELECT o.order_id, o.order_number, o.first_name, o.last_name, o.phone,
            o.delivery_date, o.delivery_time, o.total_amount, o.payment_method,
            o.payment_status, o.order_status, o.created_at
     FROM orders o
     WHERE {$where}
     ORDER BY o.created_at DESC
     LIMIT {$perPage} OFFSET {$offset}",
    $params
);

// Status counts
$statusCounts = $db->selectAll("SELECT order_status, COUNT(*) as cnt FROM orders GROUP BY order_status");
$counts = ['all' => 0];
foreach ($statusCounts as $sc) {
    $counts[$sc['order_status']] = (int)$sc['cnt'];
    $counts['all'] += (int)$sc['cnt'];
}

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/sidebar.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-shopping-bag"></i> Orders</h1>
        <p class="page-subtitle">Manage and track all customer orders</p>
    </div>
    <div class="page-actions">
        <a href="<?= getAdminUrl('orders/daily.php') ?>" class="btn btn-outline"><i class="fas fa-calendar-day"></i> Daily Schedule</a>
        <a href="<?= getAdminUrl('orders/analytics.php') ?>" class="btn btn-outline"><i class="fas fa-chart-bar"></i> Analytics</a>
    </div>
</div>

<!-- Status Tabs -->
<div class="tab-filters">
    <a href="?<?= http_build_query(array_diff_key($_GET, ['status'=>'','page'=>''])) ?>" class="tab-filter <?= !$status ? 'active' : '' ?>">
        All <span class="tab-count"><?= $counts['all'] ?? 0 ?></span>
    </a>
    <?php foreach (['pending','confirmed','preparing','out_for_delivery','delivered','cancelled'] as $s): ?>
    <a href="?status=<?= $s ?>&<?= http_build_query(array_diff_key($_GET, ['status'=>'','page'=>''])) ?>" class="tab-filter <?= $status === $s ? 'active' : '' ?>">
        <?= ucfirst(str_replace('_', ' ', $s)) ?> <span class="tab-count"><?= $counts[$s] ?? 0 ?></span>
    </a>
    <?php endforeach; ?>
</div>

<!-- Filters Bar -->
<div class="filters-bar">
    <div class="filter-group">
        <label>Payment:</label>
        <select onchange="updateFilter('payment', this.value)">
            <option value="">All</option>
            <option value="cod" <?= $payment === 'cod' ? 'selected' : '' ?>>COD</option>
            <option value="gcash" <?= $payment === 'gcash' ? 'selected' : '' ?>>GCash</option>
            <option value="bank" <?= $payment === 'bank' ? 'selected' : '' ?>>Bank</option>
        </select>
    </div>
    <div class="filter-group">
        <label>From:</label>
        <input type="date" value="<?= e($dateFrom) ?>" onchange="updateFilter('from', this.value)">
    </div>
    <div class="filter-group">
        <label>To:</label>
        <input type="date" value="<?= e($dateTo) ?>" onchange="updateFilter('to', this.value)">
    </div>
    <div class="filter-search">
        <i class="fas fa-search"></i>
        <input type="text" placeholder="Search order #, name, phone..." value="<?= e($search) ?>"
               onkeydown="if(event.key==='Enter') updateFilter('q', this.value)">
    </div>
</div>

<!-- Bulk Actions Bar -->
<div class="bulk-actions" id="bulkActions" style="display:none;">
    <div class="bulk-actions-inner">
        <span class="bulk-count"><span id="selectedCount">0</span> selected</span>
        <select id="bulkStatus" class="form-control">
            <option value="">— Bulk Action —</option>
            <option value="confirmed">Mark as Confirmed</option>
            <option value="preparing">Mark as Preparing</option>
            <option value="out_for_delivery">Mark as Out for Delivery</option>
            <option value="delivered">Mark as Delivered</option>
            <option value="cancelled">Mark as Cancelled</option>
        </select>
        <button class="btn btn-primary btn-sm" onclick="applyBulkAction()"><i class="fas fa-check"></i> Apply</button>
        <button class="btn btn-ghost btn-sm" onclick="clearSelection()"><i class="fas fa-times"></i> Clear</button>
    </div>
</div>

<!-- Orders Table -->
<div class="card table-card">
    <div class="table-wrapper">
        <table class="admin-table">
            <thead>
                <tr>
                    <th><input type="checkbox" class="select-all-checkbox"></th>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Phone</th>
                    <th>Delivery Date</th>
                    <th>Total</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="9" class="text-center text-muted" style="padding:40px;">No orders found</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $order): ?>
                    <tr>
                        <td><input type="checkbox" class="row-checkbox" value="<?= $order['order_id'] ?>"></td>
                        <td><span class="cell-mono"><?= e($order['order_number']) ?></span></td>
                        <td><span class="cell-name"><?= e($order['first_name'] . ' ' . substr($order['last_name'], 0, 1) . '.') ?></span></td>
                        <td class="text-muted"><?= e($order['phone']) ?></td>
                        <td>
                            <div class="cell-name"><?= formatDate($order['delivery_date']) ?></div>
                            <div class="text-sm text-muted"><?= e($order['delivery_time']) ?></div>
                        </td>
                        <td class="cell-amount"><?= formatPeso((float)$order['total_amount']) ?></td>
                        <td>
                            <span class="badge badge-secondary"><?= strtoupper(e($order['payment_method'])) ?></span>
                            <?= statusBadge($order['payment_status']) ?>
                        </td>
                        <td class="status-badge-cell"><?= statusBadge($order['order_status']) ?></td>
                        <td>
                            <div class="btn-group">
                                <a href="<?= getAdminUrl('orders/view.php?id=' . $order['order_id']) ?>" class="btn btn-sm btn-ghost" title="View"><i class="fas fa-eye"></i></a>
                                <select class="status-select form-control" style="padding:4px 8px;font-size:11px;width:auto;min-width:100px;"
                                        data-url="<?= getAdminUrl('../api/admin/orders.php') ?>"
                                        data-field="status"
                                        data-id="<?= $order['order_id'] ?>">
                                    <?php foreach (['pending','confirmed','preparing','out_for_delivery','delivered','cancelled'] as $s): ?>
                                        <option value="<?= $s ?>" <?= $order['order_status'] === $s ? 'selected' : '' ?>>
                                            <?= ucfirst(str_replace('_',' ',$s)) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="card-footer">
        <div class="pagination">
            <div class="pagination-info">
                Showing <?= $offset + 1 ?>–<?= min($offset + $perPage, $totalOrders) ?> of <?= $totalOrders ?> orders
            </div>
            <div class="pagination-links">
                <a href="?page=<?= max(1, $page - 1) ?>&<?= http_build_query(array_diff_key($_GET, ['page'=>''])) ?>" class="page-link <?= $page <= 1 ? 'disabled' : '' ?>">
                    <i class="fas fa-chevron-left"></i>
                </a>
                <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
                    <a href="?page=<?= $p ?>&<?= http_build_query(array_diff_key($_GET, ['page'=>''])) ?>" class="page-link <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
                <?php endfor; ?>
                <a href="?page=<?= min($totalPages, $page + 1) ?>&<?= http_build_query(array_diff_key($_GET, ['page'=>''])) ?>" class="page-link <?= $page >= $totalPages ? 'disabled' : '' ?>">
                    <i class="fas fa-chevron-right"></i>
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php
$extraScripts = <<<'JS'
<script>
function updateFilter(key, value) {
    const url = new URL(window.location);
    if (value) { url.searchParams.set(key, value); } else { url.searchParams.delete(key); }
    url.searchParams.delete('page');
    window.location = url;
}

// Bulk selection
const selectAll = document.querySelector('.select-all-checkbox');
const bulkBar = document.getElementById('bulkActions');
const selectedCountEl = document.getElementById('selectedCount');

function updateBulkUI() {
    const checked = document.querySelectorAll('.row-checkbox:checked');
    const count = checked.length;
    selectedCountEl.textContent = count;
    bulkBar.style.display = count > 0 ? 'block' : 'none';
}

if (selectAll) {
    selectAll.addEventListener('change', function() {
        document.querySelectorAll('.row-checkbox').forEach(cb => cb.checked = this.checked);
        updateBulkUI();
    });
}

document.querySelectorAll('.row-checkbox').forEach(cb => {
    cb.addEventListener('change', updateBulkUI);
});

function clearSelection() {
    document.querySelectorAll('.row-checkbox').forEach(cb => cb.checked = false);
    if (selectAll) selectAll.checked = false;
    updateBulkUI();
}

function applyBulkAction() {
    const checked = [...document.querySelectorAll('.row-checkbox:checked')].map(el => el.value);
    const status = document.getElementById('bulkStatus').value;
    if (!checked.length || !status) {
        Swal.fire('Oops', 'Select at least one order and a status.', 'warning');
        return;
    }
    Swal.fire({
        title: 'Confirm Bulk Update',
        text: 'Update ' + checked.length + ' order(s) to "' + status.replace(/_/g, ' ') + '"?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#d93025',
        confirmButtonText: 'Yes, update'
    }).then(result => {
        if (result.isConfirmed) {
            fetch('<?= getAdminUrl('../api/admin/bulk_update_orders.php') ?>', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ order_ids: checked, status })
            }).then(r => r.json()).then(data => {
                if (data.success) {
                    Swal.fire('Updated!', data.message, 'success').then(() => location.reload());
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            }).catch(() => Swal.fire('Error', 'Network error.', 'error'));
        }
    });
}
</script>
JS;
require_once dirname(__DIR__) . '/includes/footer.php';
