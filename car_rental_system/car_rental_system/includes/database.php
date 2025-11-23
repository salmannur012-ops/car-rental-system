<?php
require_once 'config.php';

class Database {
    private $connection;
    
    public function __construct() {
        try {
            // SQLite database file
            $db_path = __DIR__ . '/car_rental.db';
            $this->connection = new PDO("sqlite:" . $db_path);
            $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Create all tables automatically
            $this->createTables();
            
        } catch(PDOException $e) {
            die("Database Error: " . $e->getMessage());
        }
    }
    
    private function createTables() {
        // Customers table
        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS customers (
                customer_id INTEGER PRIMARY KEY AUTOINCREMENT,
                full_name TEXT NOT NULL,
                email TEXT UNIQUE NOT NULL,
                phone_number TEXT,
                password TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        // Vehicles table
        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS vehicles (
                vehicle_id INTEGER PRIMARY KEY AUTOINCREMENT,
                vehicle_name TEXT NOT NULL,
                vehicle_model TEXT NOT NULL,
                plate_number TEXT UNIQUE NOT NULL,
                status TEXT DEFAULT 'available',
                price_per_day REAL NOT NULL,
                image_url TEXT,
                description TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        // Bookings table
        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS bookings (
                booking_id INTEGER PRIMARY KEY AUTOINCREMENT,
                customer_id INTEGER,
                vehicle_id INTEGER,
                booking_date DATETIME DEFAULT CURRENT_TIMESTAMP,
                pickup_date DATE,
                return_date DATE,
                booking_status TEXT DEFAULT 'pending',
                total_cost REAL,
                pickup_location TEXT,
                return_location TEXT,
                FOREIGN KEY (customer_id) REFERENCES customers(customer_id),
                FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id)
            )
        ");
        
        // Staff table
        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS staff (
                staff_id INTEGER PRIMARY KEY AUTOINCREMENT,
                staff_name TEXT NOT NULL,
                email TEXT UNIQUE NOT NULL,
                role TEXT DEFAULT 'staff',
                password TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        // Add missing columns if they don't exist
        $this->addMissingColumns();
        
        // Add sample data
        $this->addSampleData();
    }
    
    private function addMissingColumns() {
        $columns = $this->connection->query("PRAGMA table_info(vehicles)")->fetchAll(PDO::FETCH_ASSOC);
        $existing_columns = array_column($columns, 'name');
        
        $missing_columns = [
            'image_url' => "ALTER TABLE vehicles ADD COLUMN image_url TEXT"
        ];
        
        foreach ($missing_columns as $column_name => $sql) {
            if (!in_array($column_name, $existing_columns)) {
                $this->connection->exec($sql);
            }
        }
    }
    
    private function addSampleData() {
        // Always recreate the admin account to ensure it exists
        $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
        
        // Delete existing admin if any
        $this->connection->exec("DELETE FROM staff WHERE email = 'admin@autorent.com'");
        
        // Insert fresh admin account
        $stmt = $this->connection->prepare("
            INSERT INTO staff (staff_name, email, role, password) 
            VALUES ('Administrator', 'admin@autorent.com', 'admin', ?)
        ");
        $stmt->execute([$hashed_password]);
        
        // Add sample vehicles only if none exist
        $vehicle_count = $this->connection->query("SELECT COUNT(*) FROM vehicles")->fetchColumn();
        if ($vehicle_count == 0) {
           $vehicles = [
    ['Toyota Corolla', '2023', 'ABC123', 50, 'available', 'Reliable and fuel-efficient sedan perfect for city driving', 'https://images.unsplash.com/photo-1605559424843-9e4c228bf1c2?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80'],
    ['Honda Civic', '2023', 'DEF456', 45, 'available', 'Comfortable and stylish compact car with great mileage', 'https://images.unsplash.com/photo-1552519507-da3b142c6e3d?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80'],
    ['BMW X5', '2022', 'GHI788', 80, 'available', 'Luxury SUV with premium features and spacious interior', 'https://images.unsplash.com/photo-1555215695-3004980ad54e?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80'],
    ['Ford Ranger', '2023', 'JKL012', 60, 'available', 'Powerful pickup truck for all your hauling needs', 'https://images.unsplash.com/photo-1507136566006-cfc505b114fc?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80'],
    ['Mercedes C-Class', '2023', 'MNO345', 75, 'available', 'Executive luxury sedan with advanced technology', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTsRJVWqCAicIYhq7FYOTuCrxrgVCAOvZWf5w&s']
];
            
            $stmt = $this->connection->prepare(
                "INSERT INTO vehicles (vehicle_name, vehicle_model, plate_number, price_per_day, status, description, image_url) 
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            
            foreach ($vehicles as $vehicle) {
                $stmt->execute($vehicle);
            }
        }
    }
    
    public function getConnection() {
        return $this->connection;
    }
}
?>