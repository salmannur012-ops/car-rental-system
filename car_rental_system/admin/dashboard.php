<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

$auth = new Auth();

// Redirect to login if not staff
if (!$auth->isLoggedIn() || !$auth->isStaff()) {
    header("Location: ../login.php");
    exit;
}

$db = (new Database())->getConnection();

// Get stats for dashboard
$total_vehicles = $db->query("SELECT COUNT(*) FROM vehicles")->fetchColumn();
$available_vehicles = $db->query("SELECT COUNT(*) FROM vehicles WHERE status = 'available'")->fetchColumn();
$total_bookings = $db->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$pending_bookings = $db->query("SELECT COUNT(*) FROM bookings WHERE booking_status = 'pending'")->fetchColumn();
$total_customers = $db->query("SELECT COUNT(*) FROM customers")->fetchColumn();

// FIXED: Calculate total revenue from approved AND completed bookings
$revenue_stmt = $db->prepare("SELECT SUM(total_cost) FROM bookings WHERE booking_status IN ('approved', 'completed')");
$revenue_stmt->execute();
$revenue = $revenue_stmt->fetchColumn();

// Get recent bookings
$recent_bookings = $db->query(
    "SELECT b.*, c.full_name, v.vehicle_name 
     FROM bookings b 
     JOIN customers c ON b.customer_id = c.customer_id 
     JOIN vehicles v ON b.vehicle_id = v.vehicle_id 
     ORDER BY b.booking_date DESC 
     LIMIT 6"
)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo SITE_NAME; ?></title>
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
                <h1>Admin Dashboard</h1>
                <p>Manage your car rental business efficiently</p>
            </div>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Vehicles</h3>
                    <p class="stat-number"><?php echo $total_vehicles; ?></p>
                    <p class="stat-subtitle"><?php echo $available_vehicles; ?> available</p>
                </div>
                <div class="stat-card">
                    <h3>Total Bookings</h3>
                    <p class="stat-number"><?php echo $total_bookings; ?></p>
                    <p class="stat-subtitle"><?php echo $pending_bookings; ?> pending</p>
                </div>
                <div class="stat-card">
                    <h3>Total Customers</h3>
                    <p class="stat-number"><?php echo $total_customers; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Total Revenue</h3>
                    <p class="stat-number">$<?php echo number_format($revenue ?: 0, 2); ?></p>
                    <p class="stat-subtitle">From approved & completed bookings</p>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="section">
                <h2>Quick Actions</h2>
                <div class="action-buttons">
                    <a href="vehicles.php" class="btn">Manage Vehicles</a>
                    <a href="bookings.php" class="btn">Manage Bookings</a>
                    <a href="vehicles.php?action=add" class="btn">Add New Vehicle</a>
                </div>
            </div>

            <!-- Recent Bookings -->
            <div class="section">
                <h2>Recent Bookings</h2>
                <?php if ($recent_bookings): ?>
                    <div class="bookings-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Customer</th>
                                    <th>Vehicle</th>
                                    <th>Dates</th>
                                    <th>Total Cost</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_bookings as $booking): ?>
                                <tr>
                                    <td><?php echo $booking['full_name']; ?></td>
                                    <td><?php echo $booking['vehicle_name']; ?></td>
                                    <td>
                                        <?php echo $booking['pickup_date']; ?><br>
                                        to <?php echo $booking['return_date']; ?>
                                    </td>
                                    <td>$<?php echo number_format($booking['total_cost'], 2); ?></td>
                                    <td>
                                        <span class="status-<?php echo $booking['booking_status']; ?>">
                                            <?php echo ucfirst($booking['booking_status']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-center" style="margin-top: 20px;">
                        <a href="bookings.php" class="btn" style="color: aliceblue;">View All Bookings</a>
                    </div>
                <?php else: ?>
                    <p>No bookings found in the system.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>