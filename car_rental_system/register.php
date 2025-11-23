<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

$auth = new Auth();
$message = '';

// Redirect if already logged in
if ($auth->isLoggedIn()) {
    header("Location: customer/dashboard.php");
    exit;
}

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['full_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone_number'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if ($password !== $confirm_password) {
        $message = "Passwords do not match!";
    } elseif (strlen($password) < 6) {
        $message = "Password must be at least 6 characters long!";
    } else {
        $result = $auth->registerCustomer($name, $email, $phone, $password);
        if ($result === true) {
            $message = "Registration successful! You can now login to your account.";
        } else {
            $message = $result;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <div class="navbar">
                <div class="logo">AutoRent Pro</div>
                <div class="nav-links">
                    <a href="home.php">Home</a>
                    <a href="login.php">Login</a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="form-container">
            <h2>Join AutoRent Pro</h2>
            
            <?php if ($message): ?>
                <div class="<?php echo strpos($message, 'successful') !== false ? 'success-message' : 'error-message'; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Full Name:</label>
                    <input type="text" name="full_name" required>
                </div>
                
                <div class="form-group">
                    <label>Email Address:</label>
                    <input type="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label>Phone Number:</label>
                    <input type="text" name="phone_number" required>
                </div>
                
                <div class="form-group">
                    <label>Password:</label>
                    <input type="password" name="password" required minlength="6">
                    <small style="color: #666; font-size: 0.9rem;">Must be at least 6 characters</small>
                </div>
                
                <div class="form-group">
                    <label>Confirm Password:</label>
                    <input type="password" name="confirm_password" required>
                </div>
                
                <button type="submit" class="btn">Create Account</button>
            </form>
            
            <p class="text-center">
                Already have an account? <a href="login.php">Sign in here</a>
            </p>
        </div>
    </div>
</body>
</html>