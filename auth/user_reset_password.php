<?php
require_once '../include/config.php';

$error = '';
$success = '';
$token = $_GET['token'] ?? '';

if (empty($token)) {
    header("Location: user_login.php");
    exit();
}

try {
    $stmt = $conn->prepare("SELECT id, email, username FROM users WHERE reset_token = ? AND reset_expires > NOW() AND reset_token IS NOT NULL");
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if (!$user) {
        $error = "Invalid or expired reset token. Please request a new password reset.";
    } else {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hash_equals($_SESSION['reset_csrf'] ?? '', $_POST['csrf_token'] ?? '')) {
                $error = "Invalid request. Please try again.";
            } else {
                $password = $_POST['password'] ?? '';
                $confirm_password = $_POST['confirm_password'] ?? '';
                
                if (strlen($password) < 8) {
                    $error = "Password must be at least 8 characters";
                } elseif (!preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
                    $error = "Password must include uppercase letter and number";
                } elseif ($password !== $confirm_password) {
                    $error = "Passwords do not match";
                } else {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $update = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL, updated_at = NOW() WHERE id = ?");
                    $success = $update->execute([$hashed_password, $user['id']]);
                    
                    if ($success) {
                        $_SESSION['login_success'] = "Password reset successful! Please login with your new password.";
                        header("Location: user_login.php");
                        exit();
                    } else {
                        $error = "Failed to reset password. Please try again.";
                    }
                }
            }
        } else {
            if (empty($_SESSION['reset_csrf'])) {
                $_SESSION['reset_csrf'] = bin2hex(random_bytes(32));
            }
        }
    }
} catch (PDOException $e) {
    error_log("Reset password error: " . $e->getMessage());
    $error = "An unexpected error occurred. Please try again later.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Reset Password - <?php echo htmlspecialchars(SITE_NAME, ENT_QUOTES, 'UTF-8'); ?></title>
    <style>
        :root {
            --forest-deep: #1b3022;
            --forest-mid: #2d5a27;
            --forest-light: #4e7c32;
            --error-bg: #ffebeb; --error-text: #8a1d1d;
            --success-bg: #f0f9eb; --success-text: #2d5a27;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: linear-gradient(135deg, #1b3022 0%, #2d5a27 50%, #4e7c32 100%);
            background-attachment: fixed;
            min-height: 100vh;
            display: flex; justify-content: center; align-items: center;
            padding: 20px;
        }
        body::before {
            content: ""; position: absolute; width: 100%; height: 100%;
            background: url('https://www.transparenttextures.com/patterns/leaf.png');
            opacity: 0.1; pointer-events: none;
        }
        .container {
            background: rgba(255, 255, 255, 0.98); border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.3);
            width: 100%; max-width: 480px; padding: 2.5rem;
            position: relative; border-top: 5px solid var(--forest-mid);
        }
        h2 { text-align: center; color: var(--forest-deep); margin-bottom: 0.5rem; }
        .user-type { text-align: center; color: var(--forest-light); font-size: 0.9rem; margin-bottom: 1rem; font-weight: 600; text-transform: uppercase; }
        .user-info { text-align: center; color: #666; font-size: 0.95rem; margin-bottom: 1.5rem; padding: 10px; background: #f9fbf8; border-radius: 8px; }
        
        .alert { padding: 1rem; border-radius: 8px; margin-bottom: 1.25rem; text-align: center; font-size: 0.95rem; border-left: 4px solid; }
        .alert.error { background: var(--error-bg); color: var(--error-text); border-color: #d9534f; }
        .alert.success { background: var(--success-bg); color: var(--success-text); border-color: var(--forest-light); }
        
        .form-group { margin-bottom: 1.25rem; }
        label { display: block; margin-bottom: 0.5rem; font-weight: 600; color: var(--forest-mid); }
        input {
            width: 100%; padding: 0.75rem 1rem; border: 2px solid #e0eadd; border-radius: 8px;
            font-size: 1rem; transition: all 0.3s; background: #fdfdfd;
        }
        input:focus { outline: none; border-color: var(--forest-light); box-shadow: 0 0 8px rgba(78, 124, 50, 0.15); }
        
        .password-hint { font-size: 0.8rem; color: #888; margin-top: 0.4rem; }
        
        button {
            width: 100%; padding: 1rem; background: var(--forest-mid); color: white; border: none;
            border-radius: 8px; font-size: 1rem; font-weight: 700; cursor: pointer; transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(45, 90, 39, 0.2);
        }
        button:hover { background: var(--forest-deep); transform: translateY(-1px); }
        
        .links { text-align: center; margin-top: 1.5rem; }
        .links a { color: var(--forest-light); text-decoration: none; font-weight: 600; }
        .links a:hover { text-decoration: underline; color: var(--forest-deep); }
        
        .back-link { text-align: center; margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid #eee; }
        .back-link a { color: #999; text-decoration: none; font-size: 0.9rem; }
        
        .strength-meter { height: 6px; background: #eee; border-radius: 3px; margin-top: 0.8rem; overflow: hidden; }
        .strength-fill { height: 100%; width: 0%; transition: all 0.3s; }
        .strength-weak { background: #ef4444; width: 33%; }
        .strength-medium { background: #f59e0b; width: 66%; }
        .strength-strong { background: #22c55e; width: 100%; }
    </style>
</head>
<body>
    <div class="container">
        <h2>🌳 Reset Password</h2>
        <div class="user-type">Secure Recovery</div>
        
        <?php if (isset($user) && !$success): ?>
            <div class="user-info">
                Identity Verified: <strong><?php echo htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8'); ?></strong>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert success">Your path is clear! Password updated.</div>
            <div class="links"><a href="user_login.php">→ Return to Login</a></div>
        <?php else: ?>
            <form method="POST" action="" id="resetForm">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['reset_csrf'] ?? ''; ?>">
                <div class="form-group">
                    <label for="password">New Password</label>
                    <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password" placeholder="••••••••">
                    <div class="password-hint">Min. 8 chars, 1 uppercase, 1 number</div>
                    <div class="strength-meter"><div class="strength-fill" id="strengthFill"></div></div>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required placeholder="••••••••">
                </div>
                <button type="submit">Update Password</button>
            </form>
            <div class="links"><a href="user_login.php">← Back to Login</a></div>
        <?php endif; ?>
        
        <div class="back-link"><a href="../index.php">← Back to Home</a></div>
    </div>

    <script>
        const passwordInput = document.getElementById('password');
        const strengthFill = document.getElementById('strengthFill');
        passwordInput?.addEventListener('input', function() {
            const val = this.value;
            let strength = 0;
            if (val.length >= 8) strength++;
            if (/[A-Z]/.test(val) && /[0-9]/.test(val)) strength++;
            if (/[^A-Za-z0-9]/.test(val)) strength++;
            strengthFill.className = 'strength-fill';
            if (strength === 1) strengthFill.classList.add('strength-weak');
            else if (strength === 2) strengthFill.classList.add('strength-medium');
            else if (strength >= 3) strengthFill.classList.add('strength-strong');
        });
    </script>
</body>
</html>