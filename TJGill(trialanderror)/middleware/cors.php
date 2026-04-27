<?php
/**
 * TJ Grill — CORS Middleware
 * 
 * Handles Cross-Origin Resource Sharing headers for API endpoints.
 * Include this at the top of every API file.
 * 
 * @author TJ Grill Development Team
 * @version 1.0.0
 */

// Allow requests from the same origin (XAMPP)
$allowedOrigins = [
    'http://localhost',
    'http://127.0.0.1',
];

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if (in_array($origin, $allowedOrigins, true)) {
    header("Access-Control-Allow-Origin: {$origin}");
} else {
    // Same-origin requests in XAMPP won't have an Origin header
    header('Access-Control-Allow-Origin: *');
}

header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Max-Age: 86400');

// Handle preflight OPTIONS requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}
