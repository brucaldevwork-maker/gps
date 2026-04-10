<?php
require_once '../include/config.php';

$error = '';
$success = '';

if (isUserLoggedIn()) {
    header("Location: " . SITE_URL . "index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error = "Please fill in all fields";
    } else {
        try {
            $stmt = $conn->prepare("SELECT id, username, email, full_name, password, status FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();
            
            if ($user) {
                if ($user['status'] == 'inactive') {
                    $error = "Your account is inactive. Please contact administrator.";
                } elseif (password_verify($password, $user['password'])) {
                    setUserSession($user);
                    header("Location: " . SITE_URL . "index.php");
                    exit();
                } else {
                    $error = "Invalid password";
                }
            } else {
                $error = "Username or email not found";
            }
        } catch(PDOException $e) {
            $error = "Login failed. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Login - <?php echo SITE_NAME; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            /* Forest Green Gradient with a touch of deep earthy tones */
            background: linear-gradient(135deg, #1b3022 0%, #2d5a27 50%, #4e7c32 100%);
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        /* Added a soft leaf-like texture feel */
        body::before {
            content: "";
            position: absolute;
            width: 100%;
            height: 100%;
            background: url('https://www.transparenttextures.com/patterns/leaf.png');
            opacity: 0.1;
            pointer-events: none;
        }
        .login-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.3);
            width: 400px;
            padding: 40px;
            position: relative;
            border-top: 5px solid #2d5a27;
        }
        h2 {
            text-align: center;
            color: #1b3022;
            margin-bottom: 5px;
            letter-spacing: 1px;
        }
        .user-type {
            text-align: center;
            color: #4e7c32;
            margin-bottom: 30px;
            font-size: 14px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            color: #2d5a27;
            font-weight: 600;
        }
        input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0eadd;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: #f9fbf8;
        }
        input:focus {
            outline: none;
            border-color: #4e7c32;
            box-shadow: 0 0 8px rgba(78, 124, 50, 0.2);
        }
        button {
            width: 100%;
            padding: 14px;
            background: #2d5a27;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.2s, background 0.3s;
            box-shadow: 0 4px 15px rgba(45, 90, 39, 0.3);
        }
        button:hover {
            background: #1b3022;
            transform: translateY(-1px);
        }
        button:active {
            transform: translateY(1px);
        }
        .error {
            background: #ffebeb;
            color: #8a1d1d;
            padding: 12px;
            border-left: 4px solid #d9534f;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .success {
            background: #f0f9eb;
            color: #2d5a27;
            padding: 12px;
            border-left: 4px solid #4e7c32;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .links {
            text-align: center;
            margin-top: 25px;
        }
        .links a {
            color: #4e7c32;
            text-decoration: none;
            margin: 0 10px;
            font-size: 14px;
            font-weight: 500;
        }
        .links a:hover {
            color: #1b3022;
            text-decoration: underline;
        }
        .back-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            font-size: 13px;
        }
        .back-link a {
            color: #888;
            text-decoration: none;
        }
        .back-link a:hover {
            color: #2d5a27;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>User Login</h2>
        <div class="user-type">🌿 Forest Portal Access</div>
        
        <?php if($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if($success): ?>
            <div class="success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label>Username or Email</label>
                <input type="text" name="username" placeholder="Enter your username" required autofocus>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="••••••••" required>
            </div>
            <button type="submit">Sign In</button>
        </form>
        
        <div class="links">
            <a href="user_register.php">🍃 Register</a>
            <a href="user_forgetpass.php">🍂 Recovery</a>
        </div>
        
        <div class="back-link">
            <a href="../index.php">← Return Home</a> | 
            <a href="admin_login.php">Admin Login</a>
        </div>
    </div>
</body>
</html>