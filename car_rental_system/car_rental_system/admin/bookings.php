<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn() || !$auth->isStaff()) {
    header("Location: ../login.php");
    exit;
}

$db = (new Database())->getConnection();
$message = '';

// Handle booking actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $booking_id = $_POST['booking_id'] ?? '';
    
    if ($action === 'update_status') {
        $status = $_POST['status'] ?? '';
        
        $stmt = $db->prepare("UPDATE bookings SET booking_status = ? WHERE booking_id = ?");
        if ($stmt->execute([$status, $booking_id])) {
            $message = "Booking status updated successfully!";
            
            // If rejected or completed, make vehicle available again
            if ($status === 'rejected' || $status === 'completed') {
                $vehicle_id = $db->query("SELECT vehicle_id FROM bookings WHERE booking_id = $booking_id")->fetchColumn();
                $db->prepare("UPDATE vehicles SET status = 'available' WHERE vehicle_id = ?")->execute([$vehicle_id]);
            }
            // If approved, make vehicle booked
            elseif ($status === 'approved') {
                $vehicle_id = $db->query("SELECT vehicle_id FROM bookings WHERE booking_id = $booking_id")->fetchColumn();
                $db->prepare("UPDATE vehicles SET status = 'booked' WHERE vehicle_id = ?")->execute([$vehicle_id]);
            }
        }
    }
}

// Get all bookings with customer and vehicle info
$bookings = $db->query(
    "SELECT b.*, c.full_name, c.email, c.phone_number, v.vehicle_name, v.vehicle_model, v.plate_number
     FROM bookings b 
     JOIN customers c ON b.customer_id = c.customer_id 
     JOIN vehicles v ON b.vehicle_id = v.vehicle_id 
     ORDER BY b.booking_date DESC"
)->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$pending_count = count(array_filter($bookings, function($b) { return $b['booking_status'] === 'pending'; }));
$approved_count = count(array_filter($bookings, function($b) { return $b['booking_status'] === 'approved'; }));
$rejected_count = count(array_filter($bookings, function($b) { return $b['booking_status'] === 'rejected'; }));
$completed_count = count(array_filter($bookings, function($b) { return $b['booking_status'] === 'completed'; }));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <div class="navbar">
                <div class="logo">AutoRent Pro - Admin</div>
                <div class="nav-links">
    <a href="dashboard.php">Dashboard</a>
    <a href="vehicles.php">Manage Vehicles</a>
    <a href="bookings.php">Manage Bookings</a>
    <a href="reports.php">Reports</a>        
    <span>Welcome, <?php echo $_SESSION['user_name']; ?></span>
    <a href="../logout.php">Logout</a>
</div>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="dashboard">
            <div class="section">
                <h1>Manage Bookings</h1>
                <p>Review and manage all rental bookings</p>
            </div>

            <?php if ($message): ?>
                <div class="message"><?php echo $message; ?></div>
            <?php endif; ?>

            <!-- Bookings Summary -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Bookings</h3>
                    <p class="stat-number"><?php echo count($bookings); ?></p>
                </div>
                <div class="stat-card">
                    <h3>Pending</h3>
                    <p class="stat-number"><?php echo $pending_count; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Approved</h3>
                    <p class="stat-number"><?php echo $approved_count; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Completed</h3>
                    <p class="stat-number"><?php echo $completed_count; ?></p>
                </div>
            </div>

            <!-- Bookings List -->
            <div class="section">
                <h2>All Bookings</h2>
                <?php if ($bookings): ?>
                    <div class="bookings-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Booking ID</th>
                                    <th>Customer Details</th>
                                    <th>Vehicle Details</th>
                                    <th>Rental Period</th>
                                    <th>Total Cost</th>
                                    <th>Pickup Location</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($bookings as $booking): ?>
                                <tr>
                                    <td>#<?php echo $booking['booking_id']; ?></td>
                                    <td>
                                        <strong><?php echo $booking['full_name']; ?></strong><br>
                                        <small><?php echo $booking['email']; ?></small><br>
                                        <small><?php echo $booking['phone_number']; ?></small>
                                    </td>
                                    <td>
                                        <strong><?php echo $booking['vehicle_name']; ?></strong><br>
                                        <small><?php echo $booking['vehicle_model']; ?></small><br>
                                        <small>Plate: <?php echo $booking['plate_number']; ?></small>
                                    </td>
                                    <td>
                                        <strong>From:</strong> <?php echo $booking['pickup_date']; ?><br>
                                        <strong>To:</strong> <?php echo $booking['return_date']; ?>
                                    </td>
                                    <td>$<?php echo number_format($booking['total_cost'], 2); ?></td>
                                    <td><?php echo $booking['pickup_location'] ?: 'Not specified'; ?></td>
                                    <td>
                                        <form method="POST">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                                            <select name="status" onchange="this.form.submit()" style="padding: 6px; border-radius: 4px; border: 1px solid #ddd; width: 100%;">
                                                <option value="pending" <?php echo $booking['booking_status'] === 'pending' ? 'selected' : ''; ?>>Pending Review</option>
                                                <option value="approved" <?php echo $booking['booking_status'] === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                                <option value="rejected" <?php echo $booking['booking_status'] === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                                <option value="completed" <?php echo $booking['booking_status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                            </select>
                                        </form>
                                        <div style="margin-top: 5px; text-align: center;">
                                            <span class="status-<?php echo $booking['booking_status']; ?>">
                                                <?php echo ucfirst($booking['booking_status']); ?>
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="message">
                        <p>No bookings have been made yet. Bookings will appear here when customers make reservations.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>