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

// Handle vehicle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_vehicle') {
        // Add new vehicle
        $name = $_POST['vehicle_name'] ?? '';
        $model = $_POST['vehicle_model'] ?? '';
        $plate = $_POST['plate_number'] ?? '';
        $price = $_POST['price_per_day'] ?? '';
        $description = $_POST['description'] ?? '';
        $image_url = $_POST['image_url'] ?? '';
        
        $stmt = $db->prepare(
            "INSERT INTO vehicles (vehicle_name, vehicle_model, plate_number, price_per_day, description, image_url) 
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        
        if ($stmt->execute([$name, $model, $plate, $price, $description, $image_url])) {
            $message = "Vehicle added successfully!";
        } else {
            $message = "Failed to add vehicle! Plate number might already exist.";
        }
    }
    elseif ($action === 'update_status') {
        // Update vehicle status
        $vehicle_id = $_POST['vehicle_id'] ?? '';
        $status = $_POST['status'] ?? '';
        
        $stmt = $db->prepare("UPDATE vehicles SET status = ? WHERE vehicle_id = ?");
        if ($stmt->execute([$status, $vehicle_id])) {
            $message = "Vehicle status updated successfully!";
        }
    }
    elseif ($action === 'delete_vehicle') {
        // Delete vehicle with smart checking
        $vehicle_id = $_POST['vehicle_id'] ?? '';
        
        // Check if vehicle has active bookings (only pending or approved)
        $active_bookings_check = $db->prepare(
            "SELECT COUNT(*) FROM bookings 
             WHERE vehicle_id = ? 
             AND booking_status IN ('pending', 'approved')"
        );
        $active_bookings_check->execute([$vehicle_id]);
        $active_bookings_count = $active_bookings_check->fetchColumn();
        
        if ($active_bookings_count > 0) {
            $message = "Cannot delete vehicle with active bookings (pending or approved)!";
        } else {
            // Vehicle can be deleted - it only has completed/cancelled/rejected bookings or no bookings
            $stmt = $db->prepare("DELETE FROM vehicles WHERE vehicle_id = ?");
            if ($stmt->execute([$vehicle_id])) {
                $message = "Vehicle deleted successfully!";
            } else {
                $message = "Failed to delete vehicle!";
            }
        }
    }
}

// Get all vehicles
$vehicles = $db->query(
    "SELECT v.*, 
            (SELECT COUNT(*) FROM bookings b WHERE b.vehicle_id = v.vehicle_id AND b.booking_status IN ('pending', 'approved')) as active_bookings
     FROM vehicles v 
     ORDER BY v.vehicle_id DESC"
)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Vehicles - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script>
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            const placeholder = document.getElementById('imagePlaceholder');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                    placeholder.style.display = 'none';
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        function updateImagePreview(url) {
            const preview = document.getElementById('imagePreview');
            const placeholder = document.getElementById('imagePlaceholder');
            
            if (url) {
                preview.src = url;
                preview.style.display = 'block';
                placeholder.style.display = 'none';
            } else {
                preview.style.display = 'none';
                placeholder.style.display = 'flex';
            }
        }
    </script>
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
                <h1>Manage Vehicles</h1>
                <p>Add, edit, or remove vehicles from your fleet</p>
            </div>

            <?php if ($message): ?>
                <div class="message"><?php echo $message; ?></div>
            <?php endif; ?>

            <!-- Add Vehicle Form -->
            <div class="section">
                <h2>Add New Vehicle</h2>
                <form method="POST" class="vehicle-form">
                    <input type="hidden" name="action" value="add_vehicle">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Vehicle Name:</label>
                            <input type="text" name="vehicle_name" placeholder="e.g., Toyota Corolla" required>
                        </div>
                        <div class="form-group">
                            <label>Model Year:</label>
                            <input type="text" name="vehicle_model" placeholder="e.g., 2023" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Plate Number:</label>
                            <input type="text" name="plate_number" placeholder="e.g., ABC123" required>
                        </div>
                        <div class="form-group">
                            <label>Price per Day ($):</label>
                            <input type="number" name="price_per_day" step="0.01" min="1" placeholder="50.00" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Vehicle Image URL:</label>
                        <input type="url" name="image_url" id="imageUrlInput" placeholder="https://example.com/vehicle-image.jpg" 
                               onchange="updateImagePreview(this.value)">
                        <small style="color: #666;">Enter a direct image URL or use image upload sites like Imgur</small>
                    </div>
                    
                    <!-- Image Preview -->
                    <div class="image-upload-container">
                        <label>Image Preview:</label>
                        <div class="image-preview">
                            <div id="imagePlaceholder" class="image-preview-text">
                                No image selected
                            </div>
                            <img id="imagePreview" src="" alt="Image Preview" style="display: none; max-width: 100%; max-height: 200px;">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Description:</label>
                        <textarea name="description" rows="3" placeholder="Describe the vehicle features and condition..."></textarea>
                    </div>
                    
                    <button type="submit" class="btn">Add Vehicle to Fleet</button>
                </form>
            </div>

            <!-- Vehicles List -->
            <div class="section">
                <h2>Vehicle Fleet (<?php echo count($vehicles); ?> vehicles)</h2>
                <?php if ($vehicles): ?>
                    <div class="vehicles-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Image</th>
                                    <th>Vehicle Details</th>
                                    <th>Model</th>
                                    <th>Plate Number</th>
                                    <th>Price/Day</th>
                                    <th>Status</th>
                                    <th>Active Bookings</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($vehicles as $vehicle): ?>
                                <tr>
                                    <td>
                                        <?php if ($vehicle['image_url']): ?>
                                            <img src="<?php echo $vehicle['image_url']; ?>" alt="<?php echo $vehicle['vehicle_name']; ?>" 
                                                 style="width: 80px; height: 60px; object-fit: cover; border-radius: 4px; border: 1px solid #ddd;">
                                        <?php else: ?>
                                            <div style="width: 80px; height: 60px; background: #f0f0f0; border-radius: 4px; display: flex; align-items: center; justify-content: center; color: #999; font-size: 0.8rem; text-align: center;">
                                                No Image
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?php echo $vehicle['vehicle_name']; ?></strong>
                                        <?php if ($vehicle['description']): ?>
                                            <br><small style="color: #666;"><?php echo substr($vehicle['description'], 0, 50); ?>...</small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $vehicle['vehicle_model']; ?></td>
                                    <td><?php echo $vehicle['plate_number']; ?></td>
                                    <td>$<?php echo $vehicle['price_per_day']; ?></td>
                                    <td>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="vehicle_id" value="<?php echo $vehicle['vehicle_id']; ?>">
                                            <select name="status" onchange="this.form.submit()" style="padding: 5px; border-radius: 4px; border: 1px solid #ddd;">
                                                <option value="available" <?php echo $vehicle['status'] === 'available' ? 'selected' : ''; ?>>Available</option>
                                                <option value="booked" <?php echo $vehicle['status'] === 'booked' ? 'selected' : ''; ?>>Booked</option>
                                                <option value="maintenance" <?php echo $vehicle['status'] === 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                                            </select>
                                        </form>
                                    </td>
                                    <td style="text-align: center;">
                                        <?php if ($vehicle['active_bookings'] > 0): ?>
                                            <span style="color: #ff9800; font-weight: 600;"><?php echo $vehicle['active_bookings']; ?> active</span>
                                        <?php else: ?>
                                            <span style="color: #4caf50;">None</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($vehicle['active_bookings'] == 0): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="delete_vehicle">
                                            <input type="hidden" name="vehicle_id" value="<?php echo $vehicle['vehicle_id']; ?>">
                                            <button type="submit" class="btn-danger" onclick="return confirm('Are you sure you want to delete this vehicle? This action cannot be undone.')">Delete</button>
                                        </form>
                                        <?php else: ?>
                                            <span style="color: #999; font-size: 0.9rem;">Cannot delete<br>Active bookings</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p>No vehicles in the fleet. Add your first vehicle using the form above.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>