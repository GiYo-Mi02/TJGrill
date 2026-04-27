<?php
/**
 * TJ Grill Admin — Sidebar Navigation
 * 
 * Left sidebar with navigation links and badge counts.
 * Uses Font Awesome icons — no emojis.
 */

// Detect active section
$activePage = $currentPage ?? '';
$activeDir = $currentDir ?? '';

function isActive(string $dir, string $page = ''): string
{
    global $activeDir, $activePage;
    if ($page && $activePage === $page) return 'active';
    if (!$page && $activeDir === $dir) return 'active';
    return '';
}
?>
    <!-- Sidebar Overlay (Mobile) -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    
    <!-- Sidebar Navigation -->
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="sidebar-brand">
            <div class="sidebar-logo">
                <span class="logo-icon"><i class="fas fa-fire"></i></span>
                <div class="logo-text">
                    <span class="logo-title">TJ GRILL</span>
                    <span class="logo-subtitle">Admin Panel</span>
                </div>
            </div>
        </div>
        
        <nav class="sidebar-nav">
            <div class="nav-section">
                <span class="nav-section-title">Main</span>
                <ul>
                    <li>
                        <a href="<?= getAdminUrl() ?>" class="nav-link <?= isActive('admin', 'index.php') ?>">
                            <i class="fas fa-th-large"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= getAdminUrl('orders/') ?>" class="nav-link <?= isActive('orders') ?>">
                            <i class="fas fa-shopping-bag"></i>
                            <span>Orders</span>
                            <?php if ($pendingOrders > 0): ?>
                                <span class="nav-badge"><?= $pendingOrders ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li>
                        <a href="<?= getAdminUrl('menu/') ?>" class="nav-link <?= isActive('menu') ?>">
                            <i class="fas fa-utensils"></i>
                            <span>Menu</span>
                        </a>
                    </li>
                </ul>
            </div>
            
            <div class="nav-section">
                <span class="nav-section-title">Engagement</span>
                <ul>
                    <li>
                        <a href="<?= getAdminUrl('catering/') ?>" class="nav-link <?= isActive('catering') ?>">
                            <i class="fas fa-concierge-bell"></i>
                            <span>Catering</span>
                            <?php if ($newCatering > 0): ?>
                                <span class="nav-badge"><?= $newCatering ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li>
                        <a href="<?= getAdminUrl('reviews/pending.php') ?>" class="nav-link <?= isActive('reviews') ?>">
                            <i class="fas fa-star"></i>
                            <span>Reviews</span>
                            <?php if ($pendingReviews > 0): ?>
                                <span class="nav-badge"><?= $pendingReviews ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li>
                        <a href="<?= getAdminUrl('customers/') ?>" class="nav-link <?= isActive('customers') ?>">
                            <i class="fas fa-users"></i>
                            <span>Customers</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= getAdminUrl('messages/') ?>" class="nav-link <?= isActive('messages') ?>">
                            <i class="fas fa-envelope"></i>
                            <span>Messages</span>
                            <?php if ($unreadMessages > 0): ?>
                                <span class="nav-badge"><?= $unreadMessages ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                </ul>
            </div>
            
            <div class="nav-section">
                <span class="nav-section-title">System</span>
                <ul>
                    <li>
                        <a href="<?= getAdminUrl('settings/store.php') ?>" class="nav-link <?= isActive('settings') ?>">
                            <i class="fas fa-cog"></i>
                            <span>Settings</span>
                        </a>
                    </li>
                </ul>
            </div>
        </nav>
        
        <div class="sidebar-footer">
            <div class="sidebar-user">
                <div class="sidebar-user-avatar">
                    <?= strtoupper(substr($adminInfo['name'], 0, 1)) ?>
                </div>
                <div class="sidebar-user-info">
                    <span class="sidebar-user-name"><?= e($adminInfo['name']) ?></span>
                    <span class="sidebar-user-role"><?= ucfirst(str_replace('_', ' ', $adminInfo['role'])) ?></span>
                </div>
            </div>
            <a href="<?= getAdminUrl('logout.php') ?>" class="sidebar-logout" title="Sign Out">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </aside>
    
    <!-- Main Content Wrapper -->
    <main class="admin-main" id="adminMain">
        <div class="admin-content">
