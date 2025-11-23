<?php
require_once 'includes/config.php';
require_once 'includes/database.php';

echo "<h1>🚗 Car Rental System - SQLite Test</h1>";

try {
    $db = new Database();
    echo "<p style='color: green;'>✅ SQLite Database Connected Successfully!</p>";
    
    // Show sample vehicles
    $vehicles = $db->getConnection()->query("SELECT * FROM vehicles")->fetchAll(PDO::FETCH_ASSOC);
    echo "<h3>Sample Vehicles in Database:</h3>";
    foreach ($vehicles as $vehicle) {
        echo "<p>{$vehicle['vehicle_name']} - \${$vehicle['price_per_day']}/day - Status: {$vehicle['status']}</p>";
    }
    
    echo "<p><strong>🎉 Your SQLite database is ready! You can start building your application.</strong></p>";
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>