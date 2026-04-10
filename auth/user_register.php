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
    $email = sanitize($_POST['email']);
    $full_name = sanitize($_POST['full_name']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if (empty($username) || empty($email) || empty($password)) {
        $error = "Please fill in all required fields";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match";
    } else {
        try {
            // Check if username or email exists
            $check = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $check->execute([$username, $email]);
            
            if ($check->rowCount() > 0) {
                $error = "Username or email already exists";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $insert = $conn->prepare("INSERT INTO users (username, email, full_name, password, status) VALUES (?, ?, ?, ?, 'active')");
                $insert->execute([$username, $email, $full_name, $hashed_password]);
                
                header("Location: user_login.php?registered=success");
                exit();
            }
        } catch(PDOException $e) {
            $error = "Registration failed. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Registration - <?php echo SITE_NAME; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            /* Matching Forest Green Gradient */
            background: linear-gradient(135deg, #1b3022 0%, #2d5a27 50%, #4e7c32 100%);
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
        }
        /* Leaf texture overlay */
        body::before {
            content: "";
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: url('https://www.transparenttextures.com/patterns/leaf.png');
            opacity: 0.1;
            pointer-events: none;
            z-index: 0;
        }
        .register-container {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 480px;
            padding: 40px;
            position: relative;
            z-index: 1;
            border-top: 5px solid #2d5a27;
        }
        h2 {
            text-align: center;
            color: #1b3022;
            margin-bottom: 5px;
            letter-spacing: 0.5px;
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
            margin-bottom: 18px;
        }
        label {
            display: block;
            margin-bottom: 6px;
            color: #2d5a27;
            font-weight: 600;
            font-size: 14px;
        }
        input {
            width: 100%;
            padding: 11px;
            border: 2px solid #e0eadd;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s ease;
            background: #fdfdfd;
        }
        input:focus {
            outline: none;
            border-color: #4e7c32;
            box-shadow: 0 0 8px rgba(78, 124, 50, 0.15);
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
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(45, 90, 39, 0.2);
            margin-top: 10px;
        }
        button:hover {
            background: #1b3022;
            transform: translateY(-1px);
        }
        .error {
            background: #fff0f0;
            color: #a94442;
            padding: 12px;
            border-left: 4px solid #d9534f;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 14px;
            text-align: center;
        }
        .links {
            text-align: center;
            margin-top: 25px;
        }
        .links a {
            color: #4e7c32;
            text-decoration: none;
            font-weight: 500;
            font-size: 14px;
        }
        .links a:hover {
            text-decoration: underline;
            color: #1b3022;
        }
        .back-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        .back-link a {
            color: #999;
            text-decoration: none;
            font-size: 13px;
        }
        .back-link a:hover {
            color: #4e7c32;
        }
        /* Style for the "min. 6 characters" helper text */
        .hint {
            font-weight: normal;
            font-size: 12px;
            color: #888;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <h2>Join the Forest</h2>
        <div class="user-type">🌿 Create Your Account</div>
        
        <?php if($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label>Username <span class="hint">(Required)</span></label>
                <input type="text" name="username" placeholder="Choose a unique name" required>
            </div>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" placeholder="example@forest.com" required>
            </div>
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" placeholder="Your display name">
            </div>
            <div class="form-group">
                <label>Password <span class="hint">(Min. 6 characters)</span></label>
                <input type="password" name="password" placeholder="••••••••" required>
            </div>
            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" placeholder="••••••••" required>
            </div>
            <button type="submit">Complete Registration</button>
        </form>
        
        <div class="links">
            <a href="user_login.php">🍃 Already have an account? Login</a>
        </div>
        
        <div class="back-link">
            <a href="../index.php">← Back to Home</a>
        </div>
    </div>
</body>
</html>