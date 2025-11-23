<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

$auth = new Auth();

// Redirect to login if not authenticated
if (!$auth->isLoggedIn() || $auth->isStaff()) {
    header("Location: ../login.php");
    exit;
}

$db = (new Database())->getConnection();
$message = '';

// Handle booking cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking'])) {
    $booking_id = $_POST['booking_id'] ?? '';
    
    // Check if booking belongs to current user
    $check_booking = $db->prepare("SELECT * FROM bookings WHERE booking_id = ? AND customer_id = ?");
    $check_booking->execute([$booking_id, $auth->getUserId()]);
    $booking = $check_booking->fetch(PDO::FETCH_ASSOC);
    
    if ($booking) {
        // Only allow cancellation for pending or approved bookings
        if (in_array($booking['booking_status'], ['pending', 'approved'])) {
            $update_stmt = $db->prepare("UPDATE bookings SET booking_status = 'cancelled' WHERE booking_id = ?");
            if ($update_stmt->execute([$booking_id])) {
                // If booking was approved, make vehicle available again
                if ($booking['booking_status'] === 'approved') {
                    $db->prepare("UPDATE vehicles SET status = 'available' WHERE vehicle_id = ?")->execute([$booking['vehicle_id']]);
                }
                $message = "Booking cancelled successfully!";
            } else {
                $message = "Failed to cancel booking!";
            }
        } else {
            $message = "Cannot cancel a completed or already cancelled booking!";
        }
    } else {
        $message = "Booking not found!";
    }
}

// Get available vehicles
$vehicles = $db->query(
    "SELECT * FROM vehicles WHERE status = 'available' ORDER BY vehicle_id DESC LIMIT 6"
)->fetchAll(PDO::FETCH_ASSOC);

// Get user's bookings
$user_bookings = $db->prepare(
    "SELECT b.*, v.vehicle_name, v.vehicle_model 
     FROM bookings b 
     JOIN vehicles v ON b.vehicle_id = v.vehicle_id 
     WHERE b.customer_id = ? 
     ORDER BY b.booking_date DESC LIMIT 5"
);
$user_bookings->execute([$auth->getUserId()]);
$bookings = $user_bookings->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <div class="navbar">
                <div class="logo">AutoRent Pro</div>
                <div class="nav-links">
                    <a href="browse.php">Browse Vehicles</a>
                    <span>Welcome, <?php echo $_SESSION['user_name']; ?></span>
                    <a href="../logout.php">Logout</a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="dashboard">
            <div class="section">
                <h1>Welcome to AutoRent Pro</h1>
                <p>Find your perfect vehicle for any occasion</p>
            </div>

            <?php if ($message): ?>
                <div class="message"><?php echo $message; ?></div>
            <?php endif; ?>

            <!-- Quick Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Available Vehicles</h3>
                    <p class="stat-number"><?php echo count($vehicles); ?></p>
                </div>
                <div class="stat-card">
                    <h3>Your Bookings</h3>
                    <p class="stat-number"><?php echo count($bookings); ?></p>
                </div>
                <div class="stat-card">
                    <h3>Ready to Rent</h3>
                    <p class="stat-number"><?php 
                        $available_count = $db->query("SELECT COUNT(*) FROM vehicles WHERE status = 'available'")->fetchColumn();
                        echo $available_count;
                    ?></p>
                </div>
            </div>

            <!-- Featured Vehicles -->
            <div class="section">
                <h2>Featured Vehicles</h2>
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
                                <p><strong>Model:</strong> <?php echo $vehicle['vehicle_model']; ?></p>
                                <p><strong>Daily Rate:</strong> $<?php echo $vehicle['price_per_day']; ?></p>
                                <p><strong>Availability:</strong> 
                                    <span style="color: #4caf50; font-weight: 600;">Available</span>
                                </p>
                                <?php if ($vehicle['description']): ?>
                                    <p style="margin: 15px 0; color: #666; line-height: 1.5;"><?php echo $vehicle['description']; ?></p>
                                <?php endif; ?>
                                <a href="booking.php?vehicle_id=<?php echo $vehicle['vehicle_id']; ?>" class="btn">Book This Vehicle</a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="text-center">
                        <a href="browse.php" class="btn" style="color : aliceblue">View All Vehicles</a>
                    </div>
                <?php else: ?>
                    <p>No vehicles currently available. Please check back later.</p>
                <?php endif; ?>
            </div>

            <!-- Recent Bookings -->
            <div class="section">
                <h2>Your Recent Bookings</h2>
                <?php if ($bookings): ?>
                    <div class="bookings-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Vehicle</th>
                                    <th>Pickup Date</th>
                                    <th>Return Date</th>
                                    <th>Total Cost</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($bookings as $booking): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo $booking['vehicle_name']; ?></strong><br>
                                        <small><?php echo $booking['vehicle_model']; ?></small>
                                    </td>
                                    <td><?php echo $booking['pickup_date']; ?></td>
                                    <td><?php echo $booking['return_date']; ?></td>
                                    <td>$<?php echo number_format($booking['total_cost'], 2); ?></td>
                                    <td>
                                        <span class="status-<?php echo $booking['booking_status']; ?>">
                                            <?php echo ucfirst($booking['booking_status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (in_array($booking['booking_status'], ['pending', 'approved'])): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                                            <input type="hidden" name="cancel_booking" value="1">
                                            <button type="submit" class="btn-danger btn-small" 
                                                    onclick="return confirm('Are you sure you want to cancel this booking?')">
                                                Cancel
                                            </button>
                                        </form>
                                        <?php else: ?>
                                            <span style="color: #999;">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p>You haven't made any bookings yet. <a href="browse.php">Browse our vehicles</a> to get started!</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>