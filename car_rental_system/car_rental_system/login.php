<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

$auth = new Auth();
$error = '';

// Redirect if already logged in
if ($auth->isLoggedIn()) {
    if ($auth->isStaff()) {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: customer/dashboard.php");
    }
    exit;
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $user_type = $_POST['user_type'] ?? 'customer';
    
    if ($auth->login($email, $password, $user_type)) {
        if ($user_type === 'staff') {
            header("Location: admin/dashboard.php");
        } else {
            header("Location: customer/dashboard.php");
        }
        exit;
    } else {
        $error = "Invalid email or password!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <div class="navbar">
                <div class="logo">AutoRent Pro</div>
                <div class="nav-links">
                    <a href="home.php">Home</a>
                    <a href="register.php">Sign Up</a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="form-container">
            <h2>AutoRent Pro Login</h2>
            
            <?php if ($error): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Email Address:</label>
                    <input type="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label>Password:</label>
                    <input type="password" name="password" required>
                </div>
                
                <div class="form-group">
                    <label>Login as:</label>
                    <select name="user_type">
                        <option value="customer">Customer</option>
                        <option value="staff">Staff/Admin</option>
                    </select>
                </div>
                
                <button type="submit" class="btn">Login to System</button>
            </form>
            
            <p class="text-center">
                New to AutoRent Pro? <a href="register.php">Create an account</a>
            </p>
        </div>
    </div>
</body>
</html>