<?php
/**
 * TJ Grill Admin — Authentication Guard
 * 
 * Include this file at the top of every admin page to ensure
 * only authenticated administrators can access the dashboard.
 */

if (!defined('ADMIN_ROOT')) {
    define('ADMIN_ROOT', dirname(__DIR__));
}
if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(ADMIN_ROOT));
}

require_once APP_ROOT . '/classes/Auth.php';

$auth = new Auth();

// Check if admin is logged in
if (!$auth->isAdmin()) {
    header('Location: ' . getAdminUrl('login.php'));
    exit;
}

// Session timeout: 30 minutes of inactivity
$sessionTimeout = 1800;
if (isset($_SESSION['admin_last_activity'])) {
    if (time() - $_SESSION['admin_last_activity'] > $sessionTimeout) {
        $auth->logout();
        header('Location: ' . getAdminUrl('login.php?timeout=1'));
        exit;
    }
}
$_SESSION['admin_last_activity'] = time();

// Helper: Get admin URL
function getAdminUrl(string $path = ''): string
{
    $config = require APP_ROOT . '/config/app.php';
    $baseUrl = $config['app_url'] ?? '';
    return rtrim($baseUrl, '/') . '/admin/' . ltrim($path, '/');
}

// Helper: Get current admin info
function getAdminInfo(): array
{
    return [
        'id'    => $_SESSION['admin_id'] ?? 0,
        'name'  => $_SESSION['admin_name'] ?? 'Admin',
        'email' => $_SESSION['admin_email'] ?? '',
        'role'  => $_SESSION['admin_role'] ?? 'staff',
    ];
}

// Helper: Check if super admin
function isSuperAdmin(): bool
{
    return ($_SESSION['admin_role'] ?? '') === 'super_admin';
}

// Helper: Require super admin permission
function requireSuperAdmin(): void
{
    if (!isSuperAdmin()) {
        http_response_code(403);
        echo '<div style="text-align:center;padding:60px;font-family:sans-serif;">';
        echo '<h1>Access Denied</h1>';
        echo '<p>You do not have permission to access this page.</p>';
        echo '<a href="' . getAdminUrl() . '">Return to Dashboard</a>';
        echo '</div>';
        exit;
    }
}

// Helper: Format currency
function formatPeso(float $amount): string
{
    return '₱' . number_format($amount, 2);
}

// Helper: Format date
function formatDate(string $date, string $format = 'M d, Y'): string
{
    return date($format, strtotime($date));
}

// Helper: Format datetime
function formatDateTime(string $datetime): string
{
    return date('M d, Y g:i A', strtotime($datetime));
}

// Helper: Time ago
function timeAgoAdmin(string $datetime): string
{
    $now = new DateTime();
    $past = new DateTime($datetime);
    $diff = $now->diff($past);

    if ($diff->y > 0) return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
    if ($diff->m > 0) return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
    if ($diff->d > 0) return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
    if ($diff->h > 0) return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    if ($diff->i > 0) return $diff->i . ' min' . ($diff->i > 1 ? 's' : '') . ' ago';
    return 'Just now';
}

// Helper: Sanitize output
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Helper: Generate CSRF hidden input
function csrfField(): string
{
    global $auth;
    $token = $auth->getCsrfToken();
    return '<input type="hidden" name="csrf_token" value="' . e($token) . '">';
}

// Helper: Get status badge HTML
function statusBadge(string $status, string $type = 'order'): string
{
    $classes = [
        'pending'          => 'badge-warning',
        'confirmed'        => 'badge-info',
        'preparing'        => 'badge-primary',
        'out_for_delivery' => 'badge-accent',
        'delivered'        => 'badge-success',
        'cancelled'        => 'badge-danger',
        'paid'             => 'badge-success',
        'failed'           => 'badge-danger',
        'refunded'         => 'badge-secondary',
        'new'              => 'badge-danger',
        'reviewed'         => 'badge-info',
        'quoted'           => 'badge-primary',
        'declined'         => 'badge-secondary',
        'approved'         => 'badge-success',
        'rejected'         => 'badge-danger',
    ];

    $labels = [
        'pending'          => 'Pending',
        'confirmed'        => 'Confirmed',
        'preparing'        => 'Preparing',
        'out_for_delivery' => 'Out for Delivery',
        'delivered'        => 'Delivered',
        'cancelled'        => 'Cancelled',
        'paid'             => 'Paid',
        'failed'           => 'Failed',
        'refunded'         => 'Refunded',
        'new'              => 'New',
        'reviewed'         => 'Reviewed',
        'quoted'           => 'Quoted',
        'declined'         => 'Declined',
        'approved'         => 'Approved',
        'rejected'         => 'Rejected',
    ];

    $class = $classes[$status] ?? 'badge-secondary';
    $label = $labels[$status] ?? ucfirst(str_replace('_', ' ', $status));

    return '<span class="badge ' . $class . '">' . e($label) . '</span>';
}

// Initialize database
require_once APP_ROOT . '/database/Database.php';
$db = new Database();
