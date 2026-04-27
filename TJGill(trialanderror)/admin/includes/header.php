<?php
/**
 * TJ Grill Admin — Header Include
 * 
 * Top navigation bar with notifications, search, and profile menu.
 * Included at the top of every admin page after auth-check.
 */

$adminInfo = getAdminInfo();

// Get notification counts
$pendingOrders = $db->count('orders', "order_status = 'pending'");
$newCatering = $db->count('catering_inquiries', "status = 'new'");
$pendingReviews = $db->count('reviews', "status = 'pending'");
$unreadMessages = $db->count('contact_messages', "is_read = 0");
$totalNotifications = $pendingOrders + $newCatering + $pendingReviews + $unreadMessages;

// Current page for active menu detection
$currentPage = basename($_SERVER['PHP_SELF']);
$currentDir = basename(dirname($_SERVER['PHP_SELF']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Dashboard') ?> — TJ Grill Admin</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Oswald:wght@500;600;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- Admin CSS -->
    <link rel="stylesheet" href="<?= getAdminUrl('assets/css/admin.css') ?>">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <?php if (isset($extraHead)) echo $extraHead; ?>
</head>
<body class="admin-body">
    <!-- Top Header Bar -->
    <header class="admin-header">
        <div class="header-left">
            <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle sidebar">
                <i class="fas fa-bars"></i>
            </button>
            <div class="header-brand">
                <span class="brand-text">TJ GRILL</span>
                <span class="brand-sub">Admin</span>
            </div>
        </div>
        
        <div class="header-center">
            <div class="header-search">
                <i class="fas fa-search"></i>
                <input type="text" id="globalSearch" placeholder="Search orders, customers, menu..." autocomplete="off">
                <kbd>/</kbd>
            </div>
        </div>
        
        <div class="header-right">
            <!-- Notifications -->
            <div class="header-notifications" id="notificationsDropdown">
                <button class="notification-btn" aria-label="Notifications">
                    <i class="fas fa-bell"></i>
                    <?php if ($totalNotifications > 0): ?>
                        <span class="notification-count"><?= $totalNotifications ?></span>
                    <?php endif; ?>
                </button>
                <div class="dropdown-menu notification-dropdown">
                    <div class="dropdown-header">
                        <h4>Notifications</h4>
                        <?php if ($totalNotifications > 0): ?>
                            <span class="badge badge-danger"><?= $totalNotifications ?> new</span>
                        <?php endif; ?>
                    </div>
                    <div class="dropdown-body">
                        <?php if ($pendingOrders > 0): ?>
                        <a href="<?= getAdminUrl('orders/') ?>" class="notification-item">
                            <div class="notif-icon bg-warning"><i class="fas fa-shopping-bag"></i></div>
                            <div class="notif-content">
                                <p><strong><?= $pendingOrders ?></strong> pending order<?= $pendingOrders > 1 ? 's' : '' ?></p>
                                <span>Needs confirmation</span>
                            </div>
                        </a>
                        <?php endif; ?>
                        <?php if ($newCatering > 0): ?>
                        <a href="<?= getAdminUrl('catering/') ?>" class="notification-item">
                            <div class="notif-icon bg-accent"><i class="fas fa-utensils"></i></div>
                            <div class="notif-content">
                                <p><strong><?= $newCatering ?></strong> new catering inquiry</p>
                                <span>Awaiting review</span>
                            </div>
                        </a>
                        <?php endif; ?>
                        <?php if ($pendingReviews > 0): ?>
                        <a href="<?= getAdminUrl('reviews/pending.php') ?>" class="notification-item">
                            <div class="notif-icon bg-info"><i class="fas fa-star"></i></div>
                            <div class="notif-content">
                                <p><strong><?= $pendingReviews ?></strong> review<?= $pendingReviews > 1 ? 's' : '' ?> to moderate</p>
                                <span>Pending approval</span>
                            </div>
                        </a>
                        <?php endif; ?>
                        <?php if ($unreadMessages > 0): ?>
                        <a href="<?= getAdminUrl('messages/') ?>" class="notification-item">
                            <div class="notif-icon bg-primary"><i class="fas fa-envelope"></i></div>
                            <div class="notif-content">
                                <p><strong><?= $unreadMessages ?></strong> unread message<?= $unreadMessages > 1 ? 's' : '' ?></p>
                                <span>Contact inbox</span>
                            </div>
                        </a>
                        <?php endif; ?>
                        <?php if ($totalNotifications === 0): ?>
                        <div class="notification-empty">
                            <i class="fas fa-check-circle"></i>
                            <p>All caught up!</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Admin Profile -->
            <div class="header-profile" id="profileDropdown">
                <button class="profile-btn">
                    <div class="profile-avatar">
                        <?= strtoupper(substr($adminInfo['name'], 0, 1)) ?>
                    </div>
                    <span class="profile-name"><?= e($adminInfo['name']) ?></span>
                    <i class="fas fa-chevron-down"></i>
                </button>
                <div class="dropdown-menu profile-dropdown">
                    <div class="dropdown-header">
                        <strong><?= e($adminInfo['name']) ?></strong>
                        <span><?= e($adminInfo['email']) ?></span>
                        <span class="badge badge-primary"><?= ucfirst(str_replace('_', ' ', $adminInfo['role'])) ?></span>
                    </div>
                    <div class="dropdown-body">
                        <a href="<?= getAdminUrl('settings/admins.php') ?>"><i class="fas fa-user-cog"></i> My Profile</a>
                        <a href="<?= getAdminUrl('settings/store.php') ?>"><i class="fas fa-cog"></i> Settings</a>
                        <hr>
                        <a href="<?= getAdminUrl('logout.php') ?>" class="text-danger"><i class="fas fa-sign-out-alt"></i> Sign Out</a>
                    </div>
                </div>
            </div>
        </div>
    </header>
