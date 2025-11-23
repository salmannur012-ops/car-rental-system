<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

$auth = new Auth();

// Redirect to dashboard if already logged in
if ($auth->isLoggedIn()) {
    if ($auth->isStaff()) {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: customer/dashboard.php");
    }
    exit;
}

$db = (new Database())->getConnection();

// Get featured vehicles for the home page
$featured_vehicles = $db->query(
    "SELECT * FROM vehicles WHERE status = 'available' ORDER BY vehicle_id DESC LIMIT 3"
)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Header -->
    <div class="header home-header">
        <div class="container">
            <div class="navbar">
                <div class="logo">AutoRent Pro</div>
                <div class="nav-links">
                    <a href="#features">Features</a>
                    <a href="#vehicles">Vehicles</a>
                    <a href="login.php" class="btn btn-small" style="background: rgba(255,255,255,0.2);">Login</a>
                    <a href="register.php" class="btn btn-small">Sign Up</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="hero-content">
                <h1>Drive Your Dreams with AutoRent Pro</h1>
                <p>Discover the perfect vehicle for every journey. Easy booking, competitive prices, and exceptional service.</p>
                <div class="hero-buttons">
                    <a href="register.php" class="btn-hero btn-primary">Get Started Today</a>
                    <a href="#vehicles" class="btn-hero btn-outline">Browse Vehicles</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="features-section">
        <div class="container">
            <div class="section-title">
                <h2>Why Choose AutoRent Pro?</h2>
                <p>Experience the difference with our premium car rental service</p>
            </div>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">CAR</div>
                    <h3>Wide Vehicle Selection</h3>
                    <p>Choose from our diverse fleet of well-maintained vehicles, from economy cars to luxury SUVs.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">PRICE</div>
                    <h3>Best Prices Guaranteed</h3>
                    <p>Competitive daily rates with no hidden fees. Get the best value for your money.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">FAST</div>
                    <h3>Instant Booking</h3>
                    <p>Book your preferred vehicle in minutes with our easy-to-use online system.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">SHIELD</div>
                    <h3>Fully Insured</h3>
                    <p>All our vehicles come with comprehensive insurance coverage for your peace of mind.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">SUPPORT</div>
                    <h3>24/7 Support</h3>
                    <p>Our customer support team is available around the clock to assist you.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">LOCATION</div>
                    <h3>Convenient Locations</h3>
                    <p>Multiple pickup and drop-off locations for your convenience.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Vehicles Section -->
    <section id="vehicles" class="vehicles-section">
        <div class="container">
            <div class="section-title">
                <h2>Featured Vehicles</h2>
                <p>Explore our most popular rental cars</p>
            </div>
            
            <?php if ($featured_vehicles): ?>
                <div class="home-vehicle-grid">
                    <?php foreach ($featured_vehicles as $vehicle): ?>
                    <div class="home-vehicle-card">
                        <?php if ($vehicle['image_url']): ?>
                            <img src="<?php echo $vehicle['image_url']; ?>" alt="<?php echo $vehicle['vehicle_name']; ?>" class="home-vehicle-image">
                        <?php else: ?>
                            <div class="vehicle-image-placeholder">
                                Image Coming Soon
                            </div>
                        <?php endif; ?>
                        <div class="home-vehicle-content">
                            <h3><?php echo $vehicle['vehicle_name']; ?></h3>
                            <p><strong>Model:</strong> <?php echo $vehicle['vehicle_model']; ?></p>
                            <p><strong>Status:</strong> 
                                <span class="status-available">Available</span>
                            </p>
                            <div class="home-vehicle-price">
                                $<?php echo $vehicle['price_per_day']; ?> <span>/day</span>
                            </div>
                            <?php if ($vehicle['description']): ?>
                                <p class="vehicle-description"><?php echo $vehicle['description']; ?></p>
                            <?php endif; ?>
                            <a href="register.php" class="btn" style="width: 100%; text-align: center;">Book Now</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center" style="padding: 60px 0;">
                    <h3 style="color: #666; margin-bottom: 20px;">Vehicles Coming Soon</h3>
                    <p style="color: #999;">We're updating our fleet. Check back soon for available vehicles!</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Happy Customers</h3>
                    <p class="stat-number">1,000+</p>
                    <p class="stat-subtitle">Satisfied renters</p>
                </div>
                <div class="stat-card">
                    <h3>Vehicles Available</h3>
                    <p class="stat-number">50+</p>
                    <p class="stat-subtitle">Well-maintained cars</p>
                </div>
                <div class="stat-card">
                    <h3>Successful Rentals</h3>
                    <p class="stat-number">5,000+</p>
                    <p class="stat-subtitle">Completed trips</p>
                </div>
                <div class="stat-card">
                    <h3>Service Rating</h3>
                    <p class="stat-number">4.8/5</p>
                    <p class="stat-subtitle">Customer satisfaction</p>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container">
            <h2>Ready to Start Your Journey?</h2>
            <p>Join thousands of satisfied customers who trust AutoRent Pro for their transportation needs. Sign up today and get instant access to our entire vehicle fleet.</p>
            <div class="hero-buttons">
                <a href="register.php" class="btn-hero btn-primary">Create Your Account</a>
                <a href="login.php" class="btn-hero btn-outline">Existing User? Login</a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <div class="header home-footer">
        <div class="container">
            <div class="navbar">
                <div class="nav-links">
                    <span>&copy; 2024 AutoRent Pro. All rights reserved.</span>
                </div>
            </div>
        </div>
    </div>
</body>
</html>