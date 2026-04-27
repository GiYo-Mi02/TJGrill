<?php
/**
 * TJ Grill Admin — View Catering Inquiry
 */
$pageTitle = 'Catering Details';
require_once dirname(__DIR__) . '/includes/auth-check.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . getAdminUrl('catering/')); exit; }

$inquiry = $db->selectOne("SELECT * FROM catering_inquiries WHERE inquiry_id = ?", [$id]);
if (!$inquiry) { header('Location: ' . getAdminUrl('catering/')); exit; }

$message = '';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $newStatus = $_POST['status'];
    $validStatuses = ['new', 'reviewed', 'quoted', 'confirmed', 'declined'];
    if (in_array($newStatus, $validStatuses)) {
        $db->update('catering_inquiries', ['status' => $newStatus], 'inquiry_id = ?', [$id]);
        $inquiry['status'] = $newStatus;
        $message = 'Status updated successfully.';
    }
}

// Handle quote + notes update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_details'])) {
    $quotedPrice = $_POST['quoted_price'] !== '' ? (float)$_POST['quoted_price'] : null;
    $adminNotes = trim($_POST['admin_notes'] ?? '');
    $data = ['admin_notes' => $adminNotes ?: null];
    if ($quotedPrice !== null) {
        $data['quoted_price'] = $quotedPrice;
        if ($inquiry['status'] === 'new' || $inquiry['status'] === 'reviewed') {
            $data['status'] = 'quoted';
        }
    }
    $db->update('catering_inquiries', $data, 'inquiry_id = ?', [$id]);
    $inquiry = $db->selectOne("SELECT * FROM catering_inquiries WHERE inquiry_id = ?", [$id]);
    $message = 'Details updated successfully.';
}

// Handle send quote email
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_quote_email'])) {
    require_once APP_ROOT . '/classes/Mailer.php';
    
    $quotedPrice = $inquiry['quoted_price'] ?? null;
    if ($quotedPrice && $inquiry['email']) {
        $mailer = new Mailer();
        
        $eventDate = date('F d, Y', strtotime($inquiry['event_date']));
        $formattedPrice = '₱' . number_format((float)$quotedPrice, 2);
        
        $emailBody = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                <div style='background: #d93025; color: #fff; padding: 20px; text-align: center;'>
                    <h1 style='margin:0;'>TJ Grill</h1>
                    <p style='margin:5px 0 0;'>Catering Quote</p>
                </div>
                <div style='padding: 24px; background: #f9f9f9;'>
                    <h2>Kumusta, {$inquiry['full_name']}!</h2>
                    <p>Thank you for your catering inquiry. We're excited to be part of your <strong>" . ucfirst($inquiry['event_type']) . "</strong> event!</p>
                    <div style='background: #fff; border: 1px solid #eee; border-radius: 8px; padding: 20px; margin: 20px 0;'>
                        <h3 style='color: #d93025; margin-top:0;'>Your Quote Details</h3>
                        <p><strong>Event Date:</strong> {$eventDate}</p>
                        <p><strong>Guest Count:</strong> {$inquiry['guest_count']} guests</p>
                        <p><strong>Location:</strong> {$inquiry['event_location']}</p>
                        <hr style='border: none; border-top: 1px solid #eee; margin: 16px 0;'>
                        <p style='font-size: 24px; color: #d93025; font-weight: bold; margin: 0;'>Total: {$formattedPrice}</p>
                        <p style='color: #666; font-size: 13px;'>(" . '₱' . number_format($quotedPrice / max(1, $inquiry['guest_count']), 2) . " per guest)</p>
                    </div>
                    <p>To confirm this booking, simply reply to this email or call us at <strong>(+63) 917 980 7269</strong>.</p>
                    <p style='color: #666; font-size: 13px;'>This quote is valid for 7 days.</p>
                </div>
                <div style='background: #333; color: #aaa; padding: 15px; text-align: center; font-size: 12px;'>
                    TJ Grill — Authentic Filipino BBQ<br>
                    7624 Guijo St. San Antonio Village, Makati City
                </div>
            </div>";
        
        $sent = $mailer->send(
            $inquiry['email'],
            'TJ Grill — Your Catering Quote is Ready!',
            $emailBody
        );
        
        if ($sent) {
            // Update status to quoted if not already
            if ($inquiry['status'] !== 'quoted' && $inquiry['status'] !== 'confirmed') {
                $db->update('catering_inquiries', ['status' => 'quoted'], 'inquiry_id = ?', [$id]);
                $inquiry['status'] = 'quoted';
            }
            $message = 'Quote email sent successfully!';
        } else {
            $message = 'Failed to send email. Please try again.';
        }
    } else {
        $message = 'Please set a quoted price before sending the email.';
    }
}

$statusMap = [
    'new' => 'warning', 'reviewed' => 'info',
    'quoted' => 'primary', 'confirmed' => 'success', 'declined' => 'danger'
];

// Mark as reviewed if new
if ($inquiry['status'] === 'new') {
    $db->update('catering_inquiries', ['status' => 'reviewed'], 'inquiry_id = ?', [$id]);
    $inquiry['status'] = 'reviewed';
}

require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/sidebar.php';
?>

<ul class="breadcrumb">
    <li><a href="<?= getAdminUrl() ?>">Dashboard</a></li>
    <li class="separator"><i class="fas fa-chevron-right"></i></li>
    <li><a href="<?= getAdminUrl('catering/') ?>">Catering</a></li>
    <li class="separator"><i class="fas fa-chevron-right"></i></li>
    <li class="current">Inquiry #<?= $id ?></li>
</ul>

<?php if ($message): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= e($message) ?></div>
<?php endif; ?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-concierge-bell"></i> Catering Inquiry #<?= $id ?></h1>
        <p class="page-subtitle">
            <span class="badge badge-<?= $statusMap[$inquiry['status']] ?? 'secondary' ?>"><?= ucfirst($inquiry['status']) ?></span>
            <span class="text-muted ml-2">Submitted <?= timeAgoAdmin($inquiry['created_at']) ?></span>
        </p>
    </div>
    <div class="page-actions">
        <button onclick="window.print()" class="btn btn-outline"><i class="fas fa-print"></i> Print</button>
    </div>
</div>

<div class="grid-2">
    <!-- Left: Inquiry Details -->
    <div>
        <div class="card mb-3">
            <div class="card-header"><h3><i class="fas fa-user"></i> Customer Information</h3></div>
            <div class="card-body">
                <div class="detail-grid">
                    <div class="detail-row">
                        <span class="detail-label">Full Name</span>
                        <span class="detail-value"><?= e($inquiry['full_name']) ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Email</span>
                        <span class="detail-value"><a href="mailto:<?= e($inquiry['email']) ?>"><?= e($inquiry['email']) ?></a></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Phone</span>
                        <span class="detail-value"><a href="tel:<?= e($inquiry['phone']) ?>"><?= e($inquiry['phone']) ?></a></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><h3><i class="fas fa-calendar-check"></i> Event Details</h3></div>
            <div class="card-body">
                <div class="detail-grid">
                    <div class="detail-row">
                        <span class="detail-label">Event Type</span>
                        <span class="detail-value"><span class="badge badge-info"><?= ucfirst(e($inquiry['event_type'])) ?></span></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Event Date</span>
                        <span class="detail-value"><?= formatDate($inquiry['event_date']) ?>
                            <?php 
                            $daysUntil = (int)((strtotime($inquiry['event_date']) - time()) / 86400);
                            if ($daysUntil > 0): ?>
                                <small class="text-muted">(in <?= $daysUntil ?> days)</small>
                            <?php elseif ($daysUntil === 0): ?>
                                <small class="badge badge-warning">Today</small>
                            <?php else: ?>
                                <small class="text-muted">(<?= abs($daysUntil) ?> days ago)</small>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Guest Count</span>
                        <span class="detail-value"><strong><?= $inquiry['guest_count'] ?></strong> guests</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Location</span>
                        <span class="detail-value"><?= e($inquiry['event_location']) ?></span>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($inquiry['special_requests']): ?>
        <div class="card mb-3">
            <div class="card-header"><h3><i class="fas fa-comment-alt"></i> Special Requests</h3></div>
            <div class="card-body">
                <p><?= nl2br(e($inquiry['special_requests'])) ?></p>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Right: Actions -->
    <div>
        <!-- Status Update -->
        <div class="card mb-3">
            <div class="card-header"><h3><i class="fas fa-tasks"></i> Update Status</h3></div>
            <div class="card-body">
                <form method="post">
                    <div class="form-group">
                        <select name="status" class="form-select">
                            <?php foreach (['new','reviewed','quoted','confirmed','declined'] as $s): ?>
                            <option value="<?= $s ?>" <?= $inquiry['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" name="update_status" class="btn btn-primary btn-block">
                        <i class="fas fa-sync-alt"></i> Update Status
                    </button>
                </form>
            </div>
        </div>

        <!-- Quote & Notes -->
        <div class="card mb-3">
            <div class="card-header"><h3><i class="fas fa-file-invoice-dollar"></i> Quote & Notes</h3></div>
            <div class="card-body">
                <form method="post">
                    <div class="form-group">
                        <label class="form-label">Quoted Price (₱)</label>
                        <input type="number" name="quoted_price" class="form-input" step="0.01" min="0"
                               value="<?= e($inquiry['quoted_price'] ?? '') ?>" placeholder="Enter quote amount">
                        <?php if ($inquiry['guest_count'] && $inquiry['quoted_price']): ?>
                            <small class="form-hint">
                                <?= formatPeso($inquiry['quoted_price'] / $inquiry['guest_count']) ?> per guest
                            </small>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Admin Notes</label>
                        <textarea name="admin_notes" class="form-textarea" rows="4" 
                                  placeholder="Internal notes (not visible to customer)"><?= e($inquiry['admin_notes'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" name="update_details" class="btn btn-primary btn-block">
                        <i class="fas fa-save"></i> Save Details
                    </button>
                </form>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header"><h3><i class="fas fa-bolt"></i> Quick Actions</h3></div>
            <div class="card-body">
                <?php if ($inquiry['quoted_price']): ?>
                <form method="post" class="mb-2">
                    <button type="submit" name="send_quote_email" class="btn btn-primary btn-block"
                            onclick="return confirm('Send the catering quote email to <?= e($inquiry['email']) ?>?');">
                        <i class="fas fa-paper-plane"></i> Send Quote Email
                    </button>
                </form>
                <?php else: ?>
                <div class="alert alert-info" style="margin-bottom:12px;font-size:12px;padding:10px;border-radius:8px;background:rgba(59,130,246,0.1);border:1px solid rgba(59,130,246,0.2);color:#93c5fd;">
                    <i class="fas fa-info-circle"></i> Set a quoted price above to enable the email button.
                </div>
                <?php endif; ?>
                <a href="mailto:<?= e($inquiry['email']) ?>?subject=TJ%20Grill%20Catering%20-%20Inquiry%20%23<?= $id ?>" 
                   class="btn btn-outline btn-block mb-2">
                    <i class="fas fa-envelope"></i> Email Customer
                </a>
                <a href="tel:<?= e($inquiry['phone']) ?>" class="btn btn-outline btn-block">
                    <i class="fas fa-phone"></i> Call Customer
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
