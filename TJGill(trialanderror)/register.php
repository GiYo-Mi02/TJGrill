<?php
/**
 * TJ Grill — Customer Registration Page
 * Uses existing api/auth/register.php and Validator class.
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
    <title>Create Account — TJ Grill</title>
    <meta name="description" content="Create your TJ Grill account to order authentic Filipino BBQ and track your deliveries.">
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
                <p>Create your account</p>
            </div>
            <div class="alert-error" id="globalError">
                <i class="fas fa-exclamation-circle"></i>
                <span id="globalErrorText"></span>
            </div>
            <form id="registerForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="first_name">First Name</label>
                        <div class="input-wrapper">
                            <input type="text" id="first_name" name="first_name" class="form-input" placeholder="Juan" autocomplete="given-name" required>
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="field-error" id="firstNameError"><i class="fas fa-exclamation-circle"></i><span></span></div>
                    </div>
                    <div class="form-group">
                        <label for="last_name">Last Name</label>
                        <div class="input-wrapper">
                            <input type="text" id="last_name" name="last_name" class="form-input" placeholder="Dela Cruz" autocomplete="family-name" required>
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="field-error" id="lastNameError"><i class="fas fa-exclamation-circle"></i><span></span></div>
                    </div>
                </div>
                <div class="form-group">
                    <label for="reg_email">Email Address</label>
                    <div class="input-wrapper">
                        <input type="email" id="reg_email" name="email" class="form-input" placeholder="you@example.com" autocomplete="email" required>
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="field-error" id="regEmailError"><i class="fas fa-exclamation-circle"></i><span></span></div>
                </div>
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <div class="input-wrapper">
                        <input type="tel" id="phone" name="phone" class="form-input" placeholder="09XX XXX XXXX" autocomplete="tel">
                        <i class="fas fa-phone"></i>
                    </div>
                    <div class="field-error" id="phoneError"><i class="fas fa-exclamation-circle"></i><span></span></div>
                </div>
                <div class="form-group">
                    <label for="reg_password">Password</label>
                    <div class="input-wrapper">
                        <input type="password" id="reg_password" name="password" class="form-input" placeholder="Min. 8 characters" autocomplete="new-password" required>
                        <i class="fas fa-lock"></i>
                        <button type="button" class="toggle-password" aria-label="Toggle password"><i class="fas fa-eye"></i></button>
                    </div>
                    <div class="field-error" id="regPasswordError"><i class="fas fa-exclamation-circle"></i><span></span></div>
                </div>
                <div class="form-group">
                    <label for="password_confirm">Confirm Password</label>
                    <div class="input-wrapper">
                        <input type="password" id="password_confirm" name="password_confirm" class="form-input" placeholder="Re-enter password" autocomplete="new-password" required>
                        <i class="fas fa-lock"></i>
                        <button type="button" class="toggle-password" aria-label="Toggle password"><i class="fas fa-eye"></i></button>
                    </div>
                    <div class="field-error" id="confirmError"><i class="fas fa-exclamation-circle"></i><span></span></div>
                </div>
                <button type="submit" class="btn-submit" id="submitBtn" style="margin-top:6px;">
                    <span class="spinner"></span><span class="btn-text">Create Account</span>
                </button>
            </form>
            <div class="auth-footer">
                <p>Already have an account? <a href="login.php">Sign in</a></p>
                <a href="index.php" class="back-home"><i class="fas fa-arrow-left"></i> Back to TJ Grill</a>
            </div>
        </div>
    </div>
    <script src="js/auth.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        initEmbers();
        initPasswordToggles();
        const form = document.getElementById('registerForm');
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            clearErrors();
            const first = val('first_name'), last = val('last_name');
            const email = val('reg_email'), phone = val('phone');
            const pw = val('reg_password'), pw2 = val('password_confirm');
            let ok = true;
            if (!first) { showFieldError('firstNameError', 'First name is required.'); ok = false; }
            if (!last) { showFieldError('lastNameError', 'Last name is required.'); ok = false; }
            if (!email) { showFieldError('regEmailError', 'Email is required.'); ok = false; }
            else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { showFieldError('regEmailError', 'Enter a valid email.'); ok = false; }
            if (phone && !/^(\+?63|0)?9\d{9}$/.test(phone.replace(/[\s\-()]/g, ''))) {
                showFieldError('phoneError', 'Enter a valid PH phone number.'); ok = false;
            }
            if (!pw) { showFieldError('regPasswordError', 'Password is required.'); ok = false; }
            else if (pw.length < 8) { showFieldError('regPasswordError', 'Minimum 8 characters.'); ok = false; }
            if (!pw2) { showFieldError('confirmError', 'Please confirm your password.'); ok = false; }
            else if (pw !== pw2) { showFieldError('confirmError', 'Passwords do not match.'); ok = false; }
            if (!ok) return;
            setLoading(true);
            try {
                const res = await fetch('api/auth/register.php', {
                    method: 'POST', headers: {'Content-Type':'application/json'}, credentials: 'same-origin',
                    body: JSON.stringify({ first_name: first, last_name: last, email, phone: phone || null, password: pw, password_confirm: pw2 })
                });
                const data = await res.json();
                if (data.success) { window.location.href = 'account.php'; }
                else {
                    if (data.errors && typeof data.errors === 'object') {
                        Object.entries(data.errors).forEach(([k, v]) => {
                            const map = {first_name:'firstNameError',last_name:'lastNameError',email:'regEmailError',phone:'phoneError',password:'regPasswordError',password_confirm:'confirmError'};
                            if (map[k]) showFieldError(map[k], v);
                        });
                    }
                    showGlobalError(data.message || 'Registration failed.');
                    setLoading(false);
                }
            } catch(err) { showGlobalError('Network error. Please try again.'); setLoading(false); }
        });
    });
    </script>
</body>
</html>
