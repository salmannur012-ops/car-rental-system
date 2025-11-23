<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn() || !$auth->isStaff()) {
    header("Location: ../login.php");
    exit;
}

$db = (new Database())->getConnection();

// Get report data
// Financial Reports
$total_revenue = $db->query("SELECT SUM(total_cost) FROM bookings WHERE booking_status IN ('approved', 'completed')")->fetchColumn();
$monthly_revenue = $db->query("SELECT strftime('%Y-%m', booking_date) as month, SUM(total_cost) as revenue FROM bookings WHERE booking_status IN ('approved', 'completed') GROUP BY month ORDER BY month DESC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);

// Booking Reports
$total_bookings = $db->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$booking_status_counts = $db->query("SELECT booking_status, COUNT(*) as count FROM bookings GROUP BY booking_status")->fetchAll(PDO::FETCH_ASSOC);

// Vehicle Reports
$popular_vehicles = $db->query("SELECT v.vehicle_name, COUNT(b.booking_id) as booking_count FROM vehicles v LEFT JOIN bookings b ON v.vehicle_id = b.vehicle_id GROUP BY v.vehicle_id ORDER BY booking_count DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

// Customer Reports
$total_customers = $db->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$top_customers = $db->query("SELECT c.full_name, COUNT(b.booking_id) as booking_count, SUM(b.total_cost) as total_spent FROM customers c LEFT JOIN bookings b ON c.customer_id = b.customer_id GROUP BY c.customer_id ORDER BY total_spent DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - <?php echo SITE_NAME; ?></title>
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
                <h1>Business Reports</h1>
                <p>Comprehensive analytics and insights for your car rental business</p>
            </div>

            <!-- Financial Reports -->
            <div class="section">
                <h2>Financial Overview</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3>Total Revenue</h3>
                        <p class="stat-number">$<?php echo number_format($total_revenue ?: 0, 2); ?></p>
                        <p class="stat-subtitle">All-time earnings</p>
                    </div>
                    <div class="stat-card">
                        <h3>Total Bookings</h3>
                        <p class="stat-number"><?php echo $total_bookings; ?></p>
                        <p class="stat-subtitle">Completed transactions</p>
                    </div>
                    <div class="stat-card">
                        <h3>Total Customers</h3>
                        <p class="stat-number"><?php echo $total_customers; ?></p>
                        <p class="stat-subtitle">Registered users</p>
                    </div>
                    <div class="stat-card">
                        <h3>Avg. Booking</h3>
                        <p class="stat-number">$<?php echo $total_bookings > 0 ? number_format($total_revenue / $total_bookings, 2) : '0.00'; ?></p>
                        <p class="stat-subtitle">Per transaction</p>
                    </div>
                </div>
            </div>

            <!-- Booking Analytics -->
            <div class="section">
                <h2>Booking Analytics</h2>
                <div class="form-row">
                    <div class="form-group" style="flex: 1;">
                        <h3>Booking Status Distribution</h3>
                        <table>
                            <thead>
                                <tr>
                                    <th>Status</th>
                                    <th>Count</th>
                                    <th>Percentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($booking_status_counts as $status): ?>
                                <tr>
                                    <td><?php echo ucfirst($status['booking_status']); ?></td>
                                    <td><?php echo $status['count']; ?></td>
                                    <td><?php echo $total_bookings > 0 ? number_format(($status['count'] / $total_bookings) * 100, 1) : '0'; ?>%</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="form-group" style="flex: 1;">
                        <h3>Most Popular Vehicles</h3>
                        <table>
                            <thead>
                                <tr>
                                    <th>Vehicle</th>
                                    <th>Bookings</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($popular_vehicles as $vehicle): ?>
                                <tr>
                                    <td><?php echo $vehicle['vehicle_name']; ?></td>
                                    <td><?php echo $vehicle['booking_count']; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Customer Insights -->
            <div class="section">
                <h2>Customer Insights</h2>
                <div class="form-row">
                    <div class="form-group" style="flex: 1;">
                        <h3>Top Customers</h3>
                        <table>
                            <thead>
                                <tr>
                                    <th>Customer</th>
                                    <th>Bookings</th>
                                    <th>Total Spent</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($top_customers as $customer): ?>
                                <tr>
                                    <td><?php echo $customer['full_name']; ?></td>
                                    <td><?php echo $customer['booking_count']; ?></td>
                                    <td>$<?php echo number_format($customer['total_spent'] ?: 0, 2); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Monthly Revenue -->
            <div class="section">
                <h2>Revenue Trends</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Month</th>
                            <th>Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($monthly_revenue as $month): ?>
                        <tr>
                            <td><?php echo $month['month']; ?></td>
                            <td>$<?php echo number_format($month['revenue'] ?: 0, 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>