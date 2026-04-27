<?php
/**
 * TJ Grill — Customer Login Page
 * Uses existing api/auth/login.php and Auth class.
 */
if (!defined('APP_ROOT')) { define('APP_ROOT', __DIR__); }
require_once APP_ROOT . '/classes/Auth.php';

$auth = new Auth();
if ($auth->isLoggedIn()) { header('Location: account.php'); exit; }
$csrf_token = $auth->getCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — TJ Grill</title>
    <meta name="description" content="Sign in to your TJ Grill account to view orders, track deliveries, and manage your profile.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Oswald:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="css/auth.css">
</head>
<body>
    <div class="fire-bg" id="fireBg"></div>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-logo">
                <img src="assets/images/TJLOGO.jpg" alt="TJ Grill Logo">
                <h1>TJ GRILL</h1>
                <p>Sign in to your account</p>
            </div>
            <div class="alert-error" id="globalError">
                <i class="fas fa-exclamation-circle"></i>
                <span id="globalErrorText"></span>
            </div>
            <form id="loginForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <div class="input-wrapper">
                        <input type="email" id="email" name="email" class="form-input" placeholder="you@example.com" autocomplete="email" required>
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="field-error" id="emailError"><i class="fas fa-exclamation-circle"></i><span></span></div>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <input type="password" id="password" name="password" class="form-input" placeholder="Enter your password" autocomplete="current-password" required>
                        <i class="fas fa-lock"></i>
                        <button type="button" class="toggle-password" aria-label="Toggle password"><i class="fas fa-eye"></i></button>
                    </div>
                    <div class="field-error" id="passwordError"><i class="fas fa-exclamation-circle"></i><span></span></div>
                </div>
                <div class="form-row">
                    <label class="checkbox-label"><input type="checkbox" name="remember_me"> Remember me</label>
                    <a href="#" class="forgot-link">Forgot password?</a>
                </div>
                <button type="submit" class="btn-submit" id="submitBtn">
                    <span class="spinner"></span><span class="btn-text">Sign In</span>
                </button>
            </form>
            <div class="auth-footer">
                <p>Don't have an account? <a href="register.php">Create one</a></p>
                <a href="index.php" class="back-home"><i class="fas fa-arrow-left"></i> Back to TJ Grill</a>
            </div>
        </div>
    </div>
    <script src="js/auth.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        initEmbers();
        initPasswordToggles();
        const form = document.getElementById('loginForm');
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            clearErrors();
            const email = val('email'), password = val('password');
            let ok = true;
            if (!email) { showFieldError('emailError', 'Email is required.'); ok = false; }
            else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { showFieldError('emailError', 'Enter a valid email.'); ok = false; }
            if (!password) { showFieldError('passwordError', 'Password is required.'); ok = false; }
            if (!ok) return;
            setLoading(true);
            try {
                const res = await fetch('api/auth/login.php', {
                    method: 'POST', headers: {'Content-Type':'application/json'}, credentials: 'same-origin',
                    body: JSON.stringify({ email, password })
                });
                const data = await res.json();
                if (data.success) { window.location.href = 'account.php'; }
                else { showGlobalError(data.message || 'Invalid email or password.'); setLoading(false); }
            } catch(err) { showGlobalError('Network error. Please try again.'); setLoading(false); }
        });
    });
    </script>
</body>
</html>
