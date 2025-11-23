<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn() || $auth->isStaff()) {
    header("Location: ../login.php");
    exit;
}

$db = (new Database())->getConnection();
$message = '';

// Get vehicle details
$vehicle_id = $_GET['vehicle_id'] ?? 0;
$vehicle_stmt = $db->prepare("SELECT * FROM vehicles WHERE vehicle_id = ?");
$vehicle_stmt->execute([$vehicle_id]);
$vehicle = $vehicle_stmt->fetch(PDO::FETCH_ASSOC);

if (!$vehicle) {
    header("Location: browse.php");
    exit;
}

// Handle booking form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pickup_date = $_POST['pickup_date'] ?? '';
    $return_date = $_POST['return_date'] ?? '';
    $pickup_location = $_POST['pickup_location'] ?? '';
    
    // Validate dates
    if (empty($pickup_date) || empty($return_date)) {
        $message = "Please select both pickup and return dates!";
    } elseif ($return_date <= $pickup_date) {
        $message = "Return date must be after pickup date!";
    } else {
        // Calculate days and cost
        $days = (strtotime($return_date) - strtotime($pickup_date)) / (60 * 60 * 24);
        $total_cost = $days * $vehicle['price_per_day'];
        
        if ($days < 1) {
            $message = "Minimum rental period is 1 day!";
        } else {
            // Check if vehicle is still available
            $availability_check = $db->prepare(
                "SELECT COUNT(*) FROM bookings 
                 WHERE vehicle_id = ? 
                 AND booking_status IN ('pending', 'approved')
                 AND ((pickup_date BETWEEN ? AND ?) OR (return_date BETWEEN ? AND ?))"
            );
            $availability_check->execute([$vehicle_id, $pickup_date, $return_date, $pickup_date, $return_date]);
            
            if ($availability_check->fetchColumn() > 0) {
                $message = "Sorry, this vehicle is already booked for the selected dates!";
            } else {
                $stmt = $db->prepare(
                    "INSERT INTO bookings (customer_id, vehicle_id, pickup_date, return_date, total_cost, pickup_location) 
                     VALUES (?, ?, ?, ?, ?, ?)"
                );
                
                if ($stmt->execute([$auth->getUserId(), $vehicle_id, $pickup_date, $return_date, $total_cost, $pickup_location])) {
                    $message = "Booking request submitted successfully! Total cost: $" . number_format($total_cost, 2) . " for " . $days . " days. Your booking is pending approval.";
                } else {
                    $message = "Booking failed! Please try again.";
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Vehicle - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script>
        function validateDates() {
            const pickupDate = document.querySelector('input[name="pickup_date"]').value;
            const returnDate = document.querySelector('input[name="return_date"]').value;
            
            if (pickupDate && returnDate) {
                const pickup = new Date(pickupDate);
                const returnD = new Date(returnDate);
                
                if (returnD <= pickup) {
                    alert("Return date must be after pickup date!");
                    return false;
                }
                
                // Calculate days
                const days = Math.ceil((returnD - pickup) / (1000 * 60 * 60 * 24));
                if (days < 1) {
                    alert("Minimum rental period is 1 day!");
                    return false;
                }
                
                // Show calculated cost
                const dailyRate = <?php echo $vehicle['price_per_day']; ?>;
                const totalCost = days * dailyRate;
                document.getElementById('calculated-cost').innerHTML = 
                    `<strong>Estimated Total: $${totalCost.toFixed(2)} for ${days} day(s)</strong>`;
                document.getElementById('calculated-cost').style.display = 'block';
            }
            return true;
        }
        
        function updateReturnMinDate() {
            const pickupDate = document.querySelector('input[name="pickup_date"]').value;
            if (pickupDate) {
                const pickup = new Date(pickupDate);
                pickup.setDate(pickup.getDate() + 1);
                const nextDay = pickup.toISOString().split('T')[0];
                document.querySelector('input[name="return_date"]').min = nextDay;
                document.querySelector('input[name="return_date"]').value = '';
                document.getElementById('calculated-cost').style.display = 'none';
            }
        }
    </script>
</head>
<body>
    <div class="header">
        <div class="container">
            <div class="navbar">
                <div class="logo">AutoRent Pro</div>
                <div class="nav-links">
                    <a href="dashboard.php">Dashboard</a>
                    <a href="browse.php">Browse Vehicles</a>
                    <span>Welcome, <?php echo $_SESSION['user_name']; ?></span>
                    <a href="../logout.php">Logout</a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="form-container" style="max-width: 600px;">
            <h2>Book Vehicle: <?php echo $vehicle['vehicle_name']; ?></h2>
            
            <?php if ($message): ?>
                <div class="<?php echo strpos($message, 'successful') !== false ? 'success-message' : 'error-message'; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <div class="vehicle-info">
                <h3>Vehicle Details</h3>
                
                <!-- Vehicle Image -->
                <?php if ($vehicle['image_url']): ?>
                    <img src="<?php echo $vehicle['image_url']; ?>" alt="<?php echo $vehicle['vehicle_name']; ?>" class="vehicle-image-large">
                <?php else: ?>
                    <div class="vehicle-image-large-placeholder">
                        No Image Available
                    </div>
                <?php endif; ?>
                
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-top: 15px;">
                    <div>
                        <strong>Model:</strong> <?php echo $vehicle['vehicle_model']; ?>
                    </div>
                    <div>
                        <strong>Daily Rate:</strong> $<?php echo $vehicle['price_per_day']; ?>
                    </div>
                    <div>
                        <strong>Plate Number:</strong> <?php echo $vehicle['plate_number']; ?>
                    </div>
                </div>
                <?php if ($vehicle['description']): ?>
                    <div style="margin-top: 15px; padding: 15px; background: white; border-radius: 6px;">
                        <strong>Description:</strong><br>
                        <?php echo $vehicle['description']; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <form method="POST" action="" onsubmit="return validateDates()">
                <div class="form-row">
                    <div class="form-group">
                        <label>Pickup Date:</label>
                        <input type="date" name="pickup_date" required 
                               min="<?php echo date('Y-m-d'); ?>" 
                               onchange="updateReturnMinDate()">
                    </div>
                    
                    <div class="form-group">
                        <label>Return Date:</label>
                        <input type="date" name="return_date" required 
                               min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                               onchange="validateDates()">
                        <small style="color: #666;">Must be at least 1 day after pickup</small>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Pickup Location:</label>
                    <input type="text" name="pickup_location" required placeholder="Enter your preferred pickup address">
                </div>
                
                <div id="calculated-cost" class="message" style="display: none;"></div>
                
                <button type="submit" class="btn">Submit Booking Request</button>
            </form>
            
            <div class="text-center" style="margin-top: 25px;">
                <a href="browse.php" class="btn btn-secondary">Back to Vehicles</a>
            </div>
        </div>
    </div>
</body>
</html>