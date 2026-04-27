<?php
/**
 * TJ Grill — Customer Account Dashboard
 * Session-guarded. Three tabs: Profile, Order History, Live Tracking.
 */
if (!defined('APP_ROOT')) { define('APP_ROOT', __DIR__); }
require_once APP_ROOT . '/classes/Auth.php';
require_once APP_ROOT . '/classes/User.php';
require_once APP_ROOT . '/classes/Order.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) { header('Location: login.php'); exit; }

$userId = $auth->getUserId();
$userObj = new User();
$user = $userObj->findById($userId);

$orderObj = new Order();
$orders = $orderObj->getUserOrders($userId, 50);

// Find active orders for tracking
$activeOrders = array_filter($orders, function($o) {
    return in_array($o['order_status'], ['pending','confirmed','preparing','out_for_delivery']);
});

$csrf_token = $auth->getCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Account — TJ Grill</title>
    <meta name="description" content="Manage your TJ Grill account, view orders, and track deliveries.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Oswald:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="css/account.css">
</head>
<body>
    <!-- Header -->
    <header class="account-header">
        <div class="header-inner">
            <a href="index.php" class="logo"><img src="assets/images/TJLOGO.jpg" alt="TJ Grill"><span>TJ Grill</span></a>
            <nav class="header-nav">
                <a href="menu.php">Menu</a>
                <a href="checkout.php"><i class="fas fa-shopping-cart"></i></a>
                <button class="btn-logout" id="logoutBtn"><i class="fas fa-sign-out-alt"></i> Sign Out</button>
            </nav>
        </div>
    </header>

    <main class="account-main">
        <!-- Welcome -->
        <div class="welcome-bar">
            <div class="welcome-info">
                <div class="avatar"><?= strtoupper(substr($user['first_name'] ?? 'U', 0, 1)) ?></div>
                <div>
                    <h1>Welcome, <?= htmlspecialchars($user['first_name'] ?? 'User') ?>!</h1>
                    <p>Member since <?= date('M Y', strtotime($user['created_at'] ?? 'now')) ?></p>
                </div>
            </div>
        </div>

        <!-- Tab Navigation -->
        <div class="tab-nav">
            <button class="tab-btn active" data-tab="profile"><i class="fas fa-user"></i> Profile</button>
            <button class="tab-btn" data-tab="orders"><i class="fas fa-receipt"></i> Orders</button>
            <button class="tab-btn" data-tab="tracking">
                <i class="fas fa-truck"></i> Tracking
                <?php if (!empty($activeOrders)): ?>
                    <span class="tab-badge"><?= count($activeOrders) ?></span>
                <?php endif; ?>
            </button>
        </div>

        <!-- TAB 1: Profile -->
        <div class="tab-panel active" id="tab-profile">
            <div class="panel-grid">
                <div class="card">
                    <div class="card-header"><h3><i class="fas fa-user-edit"></i> Personal Information</h3></div>
                    <div class="card-body">
                        <div class="alert-msg" id="profileMsg"></div>
                        <form id="profileForm">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label>First Name</label>
                                    <input type="text" id="prof_first" class="form-input" value="<?= htmlspecialchars($user['first_name'] ?? '') ?>">
                                </div>
                                <div class="form-group">
                                    <label>Last Name</label>
                                    <input type="text" id="prof_last" class="form-input" value="<?= htmlspecialchars($user['last_name'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Email Address <span class="badge-ro">Read Only</span></label>
                                <input type="email" class="form-input" value="<?= htmlspecialchars($user['email'] ?? '') ?>" readonly disabled>
                            </div>
                            <div class="form-group">
                                <label>Phone Number</label>
                                <input type="tel" id="prof_phone" class="form-input" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="09XX XXX XXXX">
                            </div>
                            <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Save Changes</button>
                        </form>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><h3><i class="fas fa-lock"></i> Change Password</h3></div>
                    <div class="card-body">
                        <div class="alert-msg" id="passwordMsg"></div>
                        <form id="passwordForm">
                            <div class="form-group">
                                <label>Current Password</label>
                                <input type="password" id="pw_current" class="form-input" required>
                            </div>
                            <div class="form-group">
                                <label>New Password</label>
                                <input type="password" id="pw_new" class="form-input" placeholder="Min. 8 characters" required>
                            </div>
                            <div class="form-group">
                                <label>Confirm New Password</label>
                                <input type="password" id="pw_confirm" class="form-input" required>
                            </div>
                            <button type="submit" class="btn-primary"><i class="fas fa-key"></i> Update Password</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 2: Order History -->
        <div class="tab-panel" id="tab-orders">
            <?php if (empty($orders)): ?>
                <div class="empty-state">
                    <i class="fas fa-receipt"></i>
                    <h3>No orders yet</h3>
                    <p>Your order history will appear here once you place your first order.</p>
                    <a href="menu.php" class="btn-primary"><i class="fas fa-utensils"></i>Browse Menu</a>
                </div>
            <?php else: ?>
                <div class="orders-list">
                    <?php foreach ($orders as $o): ?>
                    <div class="order-card" data-order-id="<?= $o['order_id'] ?>">
                        <div class="order-row">
                            <div class="order-info">
                                <span class="order-number"><?= htmlspecialchars($o['order_number']) ?></span>
                                <span class="order-date"><?= date('M d, Y', strtotime($o['created_at'])) ?></span>
                            </div>
                            <div class="order-meta">
                                <span class="order-total">₱<?= number_format($o['total_amount'], 2) ?></span>
                                <span class="status-badge status-<?= $o['order_status'] ?>"><?= ucfirst(str_replace('_', ' ', $o['order_status'])) ?></span>
                                <button class="btn-expand" title="View details"><i class="fas fa-chevron-down"></i></button>
                            </div>
                        </div>
                        <div class="order-details" style="display:none;">
                            <div class="details-loading"><div class="mini-spinner"></div> Loading...</div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- TAB 3: Live Tracking -->
        <div class="tab-panel" id="tab-tracking">
            <?php if (empty($activeOrders)): ?>
                <div class="empty-state">
                    <i class="fas fa-truck"></i>
                    <h3>No active orders</h3>
                    <p>When you have an order in progress, you can track it here in real-time.</p>
                </div>
            <?php else: ?>
                <?php foreach ($activeOrders as $ao): ?>
                <div class="tracking-card" data-order-number="<?= htmlspecialchars($ao['order_number']) ?>">
                    <div class="tracking-header">
                        <div>
                            <h3>Order <?= htmlspecialchars($ao['order_number']) ?></h3>
                            <p>₱<?= number_format($ao['total_amount'], 2) ?> · <?= date('M d, g:i A', strtotime($ao['created_at'])) ?></p>
                        </div>
                        <span class="status-badge status-<?= $ao['order_status'] ?>"><?= ucfirst(str_replace('_', ' ', $ao['order_status'])) ?></span>
                    </div>
                    <div class="tracker-steps">
                        <?php
                        $steps = ['pending','confirmed','preparing','out_for_delivery','delivered'];
                        $currentIdx = array_search($ao['order_status'], $steps);
                        foreach ($steps as $idx => $step):
                            $state = $idx < $currentIdx ? 'completed' : ($idx === $currentIdx ? 'active' : 'pending-step');
                            $labels = ['Pending','Confirmed','Preparing','Out for Delivery','Delivered'];
                            $icons = ['fa-clock','fa-check-circle','fa-fire','fa-motorcycle','fa-box-open'];
                        ?>
                        <div class="tracker-step <?= $state ?>" data-step="<?= $step ?>">
                            <div class="step-icon"><i class="fas <?= $icons[$idx] ?>"></i></div>
                            <span class="step-label"><?= $labels[$idx] ?></span>
                        </div>
                        <?php if ($idx < count($steps) - 1): ?>
                            <div class="step-line <?= $idx < $currentIdx ? 'completed' : '' ?>"></div>
                        <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                    <p class="tracker-note"><i class="fas fa-sync-alt fa-spin"></i> Auto-refreshes every 60 seconds</p>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        // ── Tab switching ──
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
                document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
                btn.classList.add('active');
                document.getElementById('tab-' + btn.dataset.tab).classList.add('active');
            });
        });

        // ── Profile update ──
        document.getElementById('profileForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const msgEl = document.getElementById('profileMsg');
            try {
                const res = await fetch('api/auth/profile.php', {
                    method: 'PUT', headers: {'Content-Type':'application/json'}, credentials: 'same-origin',
                    body: JSON.stringify({
                        first_name: document.getElementById('prof_first').value.trim(),
                        last_name: document.getElementById('prof_last').value.trim(),
                        phone: document.getElementById('prof_phone').value.trim()
                    })
                });
                const data = await res.json();
                msgEl.className = 'alert-msg ' + (data.success ? 'success' : 'error');
                msgEl.textContent = data.message || (data.success ? 'Profile updated!' : 'Update failed.');
                msgEl.style.display = 'block';
            } catch { msgEl.className = 'alert-msg error'; msgEl.textContent = 'Network error.'; msgEl.style.display = 'block'; }
        });

        // ── Password change ──
        document.getElementById('passwordForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const msgEl = document.getElementById('passwordMsg');
            const cur = document.getElementById('pw_current').value;
            const nw = document.getElementById('pw_new').value;
            const cf = document.getElementById('pw_confirm').value;
            if (nw.length < 8) { msgEl.className = 'alert-msg error'; msgEl.textContent = 'New password must be at least 8 characters.'; msgEl.style.display = 'block'; return; }
            if (nw !== cf) { msgEl.className = 'alert-msg error'; msgEl.textContent = 'Passwords do not match.'; msgEl.style.display = 'block'; return; }
            try {
                const res = await fetch('api/auth/change-password.php', {
                    method: 'POST', headers: {'Content-Type':'application/json'}, credentials: 'same-origin',
                    body: JSON.stringify({ current_password: cur, new_password: nw })
                });
                const data = await res.json();
                msgEl.className = 'alert-msg ' + (data.success ? 'success' : 'error');
                msgEl.textContent = data.message;
                msgEl.style.display = 'block';
                if (data.success) { document.getElementById('passwordForm').reset(); }
            } catch { msgEl.className = 'alert-msg error'; msgEl.textContent = 'Network error.'; msgEl.style.display = 'block'; }
        });

        // ── Order detail expand ──
        document.querySelectorAll('.btn-expand').forEach(btn => {
            btn.addEventListener('click', async function() {
                const card = this.closest('.order-card');
                const details = card.querySelector('.order-details');
                const icon = this.querySelector('i');
                if (details.style.display === 'none') {
                    details.style.display = 'block';
                    icon.classList.replace('fa-chevron-down', 'fa-chevron-up');
                    if (details.querySelector('.details-loading')) {
                        try {
                            const res = await fetch('api/orders/details.php?order_id=' + card.dataset.orderId, { credentials: 'same-origin' });
                            const data = await res.json();
                            if (data.success && data.data) {
                                const d = data.data;
                                let html = '<div class="details-items"><h4>Items</h4><table><thead><tr><th>Item</th><th>Qty</th><th>Price</th></tr></thead><tbody>';
                                (d.items || []).forEach(it => {
                                    html += '<tr><td>' + it.item_name + '</td><td>' + it.quantity + '</td><td>₱' + parseFloat(it.line_total).toFixed(2) + '</td></tr>';
                                });
                                html += '</tbody></table></div>';
                                html += '<div class="details-info"><p><strong>Delivery:</strong> ' + (d.street_address||'') + ', ' + (d.barangay||'') + ', ' + (d.city||'') + '</p>';
                                html += '<p><strong>Scheduled:</strong> ' + (d.delivery_date||'') + ' at ' + (d.delivery_time||'') + '</p>';
                                if (d.special_instructions) html += '<p><strong>Notes:</strong> ' + d.special_instructions + '</p>';
                                html += '</div>';
                                details.innerHTML = html;
                            } else { details.innerHTML = '<p class="text-muted">Could not load details.</p>'; }
                        } catch { details.innerHTML = '<p class="text-muted">Error loading details.</p>'; }
                    }
                } else {
                    details.style.display = 'none';
                    icon.classList.replace('fa-chevron-up', 'fa-chevron-down');
                }
            });
        });

        // ── Live tracking polling ──
        document.querySelectorAll('.tracking-card').forEach(card => {
            const orderNumber = card.dataset.orderNumber;
            if (!orderNumber) return;
            const poll = () => {
                fetch('api/orders/track.php?order_number=' + orderNumber, { credentials: 'same-origin' })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success && data.data && data.data.order_status) {
                            updateTrackerUI(card, data.data.order_status);
                            const badge = card.querySelector('.status-badge');
                            badge.className = 'status-badge status-' + data.data.order_status;
                            badge.textContent = data.data.order_status.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
                            if (data.data.order_status === 'delivered' || data.data.order_status === 'cancelled') {
                                clearInterval(interval);
                                const note = card.querySelector('.tracker-note');
                                if (note) note.innerHTML = '<i class="fas fa-check-circle"></i> ' + (data.data.order_status === 'delivered' ? 'Order delivered!' : 'Order cancelled.');
                            }
                        }
                    }).catch(() => {});
            };
            poll();
            const interval = setInterval(poll, 60000);
        });

        function updateTrackerUI(card, status) {
            const steps = ['pending','confirmed','preparing','out_for_delivery','delivered'];
            const idx = steps.indexOf(status);
            card.querySelectorAll('.tracker-step').forEach((el, i) => {
                el.classList.remove('completed','active','pending-step');
                if (i < idx) el.classList.add('completed');
                else if (i === idx) el.classList.add('active');
                else el.classList.add('pending-step');
            });
            card.querySelectorAll('.step-line').forEach((el, i) => {
                el.classList.toggle('completed', i < idx);
            });
        }

        // ── Logout ──
        document.getElementById('logoutBtn').addEventListener('click', async () => {
            await fetch('api/auth/logout.php', { method: 'POST', credentials: 'same-origin' });
            window.location.href = 'login.php';
        });
    });
    </script>
</body>
</html>
