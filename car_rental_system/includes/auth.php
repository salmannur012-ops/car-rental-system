<?php
require_once 'database.php';

class Auth {
    private $db;
    
    public function __construct() {
        $this->db = (new Database())->getConnection();
    }
    
    // Register a new customer
    public function registerCustomer($name, $email, $phone, $password) {
        try {
            // Check if email already exists
            $check_stmt = $this->db->prepare("SELECT customer_id FROM customers WHERE email = ?");
            $check_stmt->execute([$email]);
            
            if ($check_stmt->fetch()) {
                return "Email already exists!";
            }
            
            // Hash password and insert new customer
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $this->db->prepare(
                "INSERT INTO customers (full_name, email, phone_number, password) 
                 VALUES (?, ?, ?, ?)"
            );
            
            if ($stmt->execute([$name, $email, $phone, $hashed_password])) {
                return true;
            } else {
                return "Registration failed!";
            }
        } catch(PDOException $e) {
            return "Database error: " . $e->getMessage();
        }
    }
    
    // Login user (customer or staff)
    public function login($email, $password, $user_type = 'customer') {
        try {
            $table = ($user_type === 'staff') ? 'staff' : 'customers';
            $id_field = $user_type . '_id';
            $name_field = ($user_type === 'staff') ? 'staff_name' : 'full_name';
            
            $stmt = $this->db->prepare("SELECT * FROM $table WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user[$id_field];
                $_SESSION['user_type'] = $user_type;
                $_SESSION['user_name'] = $user[$name_field];
                $_SESSION['user_email'] = $user['email'];
                return true;
            }
            return false;
        } catch(PDOException $e) {
            return false;
        }
    }
    
    // Check if user is logged in
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    // Check if user is staff/admin
    public function isStaff() {
        return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'staff';
    }
    
    // Get current user ID
    public function getUserId() {
        return $_SESSION['user_id'] ?? null;
    }
    
    // Get current user type
    public function getUserType() {
        return $_SESSION['user_type'] ?? null;
    }
    
    // Logout user
    public function logout() {
        session_destroy();
        header("Location: " . BASE_URL . "/login.php");
        exit;
    }
}
?>