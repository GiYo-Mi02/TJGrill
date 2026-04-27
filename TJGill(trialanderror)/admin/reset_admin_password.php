<?php
/**
 * TJ Grill Admin — Password Reset Tool
 * 
 * SECURITY WARNING: DELETE THIS FILE IMMEDIATELY AFTER USE!
 * 
 * This script allows you to reset an admin password by generating
 * a bcrypt hash and updating the database directly.
 */

// Prevent running in production
if ($_SERVER['HTTP_HOST'] !== 'localhost' && $_SERVER['HTTP_HOST'] !== '127.0.0.1') {
    die('This script can only run on localhost for security reasons.');
}

define('APP_ROOT', dirname(__DIR__));
require_once APP_ROOT . '/database/Database.php';

$db = new Database();
$message = '';
$messageType = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';
    
    if (empty($email) || empty($newPassword)) {
        $message = 'Please provide both email and new password.';
        $messageType = 'error';
    } elseif (strlen($newPassword) < 8) {
        $message = 'Password must be at least 8 characters.';
        $messageType = 'error';
    } else {
        // Check if admin exists
        $admin = $db->selectOne("SELECT admin_id, full_name FROM admins WHERE email = ?", [$email]);
        
        if (!$admin) {
            $message = "No admin found with email: {$email}";
            $messageType = 'error';
        } else {
            // Generate bcrypt hash
            $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
            
            // Update database using raw SQL
            $updated = $db->update(
                "UPDATE admins SET password = ? WHERE email = ?",
                [$hashedPassword, $email]
            );
            
            if ($updated > 0) {
                $message = "✓ Password updated successfully for {$admin['full_name']} ({$email})";
                $messageType = 'success';
            } else {
                $message = 'Database update failed. Please check your connection.';
                $messageType = 'error';
            }
        }
    }
}

// Get all admin accounts for reference
$admins = $db->selectAll("SELECT admin_id, full_name, email, role FROM admins ORDER BY role DESC, full_name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Admin Password - TJ Grill</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 600px;
            width: 100%;
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #d93025 0%, #c41e1e 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .header h1 {
            font-size: 24px;
            margin-bottom: 8px;
        }
        .header p {
            opacity: 0.9;
            font-size: 14px;
        }
        .warning {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            color: #856404;
            padding: 16px 20px;
            margin: 20px 30px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
        }
        .content {
            padding: 30px;
        }
        .admins-list {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 30px;
        }
        .admins-list h3 {
            font-size: 14px;
            color: #6c757d;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 12px;
        }
        .admin-item {
            background: white;
            border-radius: 6px;
            padding: 12px 16px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
        }
        .admin-item .role {
            background: #d93025;
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .admin-item .role.staff {
            background: #6c757d;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
            font-size: 14px;
        }
        .form-group input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e1e8ed;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        .form-group input:focus {
            outline: none;
            border-color: #d93025;
        }
        .btn {
            background: #d93025;
            color: white;
            border: none;
            padding: 14px 24px;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: background 0.3s;
        }
        .btn:hover {
            background: #c41e1e;
        }
        .message {
            padding: 16px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 500;
        }
        .message.success {
            background: #d4edda;
            border-left: 4px solid #28a745;
            color: #155724;
        }
        .message.error {
            background: #f8d7da;
            border-left: 4px solid #dc3545;
            color: #721c24;
        }
        .hint {
            font-size: 12px;
            color: #6c757d;
            margin-top: 4px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔐 Admin Password Reset</h1>
            <p>TJ Grill Admin Dashboard</p>
        </div>
        
        <div class="warning">
            ⚠️ <strong>SECURITY WARNING:</strong> Delete this file immediately after resetting your password!
        </div>
        
        <div class="content">
            <?php if ($message): ?>
                <div class="message <?= $messageType ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>
            
            <div class="admins-list">
                <h3>Available Admin Accounts</h3>
                <?php foreach ($admins as $admin): ?>
                    <div class="admin-item">
                        <div class="role <?= $admin['role'] ?>"><?= $admin['role'] === 'super_admin' ? 'Super Admin' : 'Staff' ?></div>
                        <div>
                            <strong><?= htmlspecialchars($admin['full_name']) ?></strong>
                            <br>
                            <span style="color: #6c757d; font-size: 12px;"><?= htmlspecialchars($admin['email']) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <form method="POST">
                <div class="form-group">
                    <label for="email">Admin Email Address</label>
                    <input type="email" id="email" name="email" required 
                           placeholder="admin@tjgrill.com" 
                           value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                    <div class="hint">Select an email from the list above</div>
                </div>
                
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" required 
                           placeholder="Enter new password (min 8 characters)">
                    <div class="hint">Must be at least 8 characters long</div>
                </div>
                
                <button type="submit" class="btn">Reset Password</button>
            </form>
        </div>
    </div>
</body>
</html>
