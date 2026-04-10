<?php
require_once '../include/config.php';
$error = ''; $success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = sanitize($_POST['email']);
    if (empty($email)) {
        $error = "Please enter your email";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format";
    } else {
        try {
            $check = $conn->prepare("SELECT id, username FROM users WHERE email = ?");
            $check->execute([$email]);
            $user = $check->fetch();
            
            if ($user) {
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                try {
                    $conn->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS reset_token VARCHAR(255) DEFAULT NULL, ADD COLUMN IF NOT EXISTS reset_expires DATETIME DEFAULT NULL");
                } catch(PDOException $e) {}
                
                $update = $conn->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE email = ?");
                $update->execute([$token, $expires, $email]);
                
                $reset_link = SITE_URL . "auth/user_reset_password.php?token=" . $token;
                $success = "<strong>Success!</strong> Reset link generated.<br><br>
                           <a href='$reset_link' target='_blank' style='color:#2d5a27; font-weight:bold;'>Click here to reset your password</a><br>
                           <small style='color:#666;'>Note: Link expires in 1 hour.</small>";
            } else {
                $error = "Email not found in our records";
            }
        } catch(PDOException $e) { $error = "Failed to generate reset link"; }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - <?php echo SITE_NAME; ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, sans-serif;
            background: linear-gradient(135deg, #1b3022 0%, #2d5a27 50%, #4e7c32 100%);
            background-attachment: fixed; min-height: 100vh;
            display: flex; justify-content: center; align-items: center; padding: 20px;
        }
        body::before {
            content: ""; position: absolute; width: 100%; height: 100%;
            background: url('https://www.transparenttextures.com/patterns/leaf.png');
            opacity: 0.1; pointer-events: none;
        }
        .container {
            background: rgba(255, 255, 255, 0.98); border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.3);
            width: 100%; max-width: 450px; padding: 40px;
            position: relative; border-top: 5px solid #2d5a27;
        }
        h2 { text-align: center; color: #1b3022; margin-bottom: 5px; }
        .user-type { text-align: center; color: #4e7c32; margin-bottom: 30px; font-size: 14px; font-weight: 600; text-transform: uppercase; }
        
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; color: #2d5a27; font-weight: 600; }
        input {
            width: 100%; padding: 12px; border: 2px solid #e0eadd; border-radius: 8px;
            font-size: 16px; background: #fdfdfd; transition: all 0.3s;
        }
        input:focus { outline: none; border-color: #4e7c32; box-shadow: 0 0 8px rgba(78, 124, 50, 0.15); }
        
        button {
            width: 100%; padding: 14px; background: #2d5a27; color: white; border: none;
            border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer; transition: all 0.3s;
        }
        button:hover { background: #1b3022; transform: translateY(-1px); }
        
        .error { background: #ffebeb; color: #8a1d1d; padding: 12px; border-left: 4px solid #d9534f; border-radius: 4px; margin-bottom: 20px; text-align: center; }
        .success { background: #f0f9eb; color: #2d5a27; padding: 15px; border-left: 4px solid #4e7c32; border-radius: 4px; margin-bottom: 20px; text-align: center; font-size: 14px; }
        
        .info-box { background: #f9fbf8; padding: 15px; border: 1px dashed #4e7c32; border-radius: 8px; margin-top: 25px; font-size: 13px; color: #555; text-align: center; }
        .links { text-align: center; margin-top: 25px; }
        .links a { color: #4e7c32; text-decoration: none; font-weight: 600; font-size: 14px; }
        .back-link { text-align: center; margin-top: 25px; padding-top: 20px; border-top: 1px solid #eee; }
        .back-link a { color: #999; text-decoration: none; font-size: 13px; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Forgot Password</h2>
        <div class="user-type">🍃 Account Recovery Portal</div>
        
        <?php if($error): ?><div class="error"><?php echo $error; ?></div><?php endif; ?>
        <?php if($success): ?><div class="success"><?php echo $success; ?></div><?php endif; ?>
        
        <?php if(!$success): ?>
        <form method="POST" action="">
            <div class="form-group">
                <label>Registered Email</label>
                <input type="email" name="email" required placeholder="example@forest.com">
            </div>
            <button type="submit">Send Reset Link</button>
        </form>
        <?php endif; ?>
        
        <div class="links"><a href="user_login.php">← Back to Login</a></div>
        <div class="info-box">💡 We'll send a secure link to your registered email to help you find your way back.</div>
        <div class="back-link"><a href="../index.php">← Back to Home</a></div>
    </div>
</body>
</html>