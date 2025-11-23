<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn() || $auth->isStaff()) {
    header("Location: ../login.php");
    exit;
}

$db = (new Database())->getConnection();
$vehicles = $db->query(
    "SELECT * FROM vehicles WHERE status = 'available' ORDER BY price_per_day ASC"
)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Vehicles - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <div class="navbar">
                <div class="logo">AutoRent Pro</div>
                <div class="nav-links">
                    <a href="dashboard.php">Dashboard</a>
                    <span>Welcome, <?php echo $_SESSION['user_name']; ?></span>
                    <a href="../logout.php">Logout</a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="dashboard">
            <div class="section">
                <h1>Available Vehicles</h1>
                <p>Choose from our selection of quality vehicles</p>
                
                <?php if ($vehicles): ?>
                    <div class="vehicle-grid">
                        <?php foreach ($vehicles as $vehicle): ?>
                        <div class="vehicle-card-with-image">
                            <?php if ($vehicle['image_url']): ?>
                                <img src="<?php echo $vehicle['image_url']; ?>" alt="<?php echo $vehicle['vehicle_name']; ?>" class="vehicle-card-image">
                            <?php else: ?>
                                <div class="vehicle-image-placeholder">
                                    No Image Available
                                </div>
                            <?php endif; ?>
                            <div class="vehicle-card-content">
                                <h3><?php echo $vehicle['vehicle_name']; ?></h3>
                                <p><strong>Model Year:</strong> <?php echo $vehicle['vehicle_model']; ?></p>
                                <p><strong>Daily Rate:</strong> $<?php echo $vehicle['price_per_day']; ?></p>
                                <p><strong>Plate Number:</strong> <?php echo $vehicle['plate_number']; ?></p>
                                <?php if ($vehicle['description']): ?>
                                    <div style="margin: 15px 0; padding: 15px; background: #f8f9fa; border-radius: 6px;">
                                        <p style="color: #666; line-height: 1.5; margin: 0;"><?php echo $vehicle['description']; ?></p>
                                    </div>
                                <?php endif; ?>
                                <a href="booking.php?vehicle_id=<?php echo $vehicle['vehicle_id']; ?>" class="btn">Book This Vehicle</a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="message">
                        <p>No vehicles are currently available for booking. Please check back later or contact support.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>