<?php
// includes/header.php

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get cart count (placeholder for now)
$cart_count = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $cart_count = count($_SESSION['cart']);
}

// Get user info if logged in
$user_name = '';
$user_email = '';
if (isset($_SESSION['user_id'])) {
    // In a real app, you would fetch from database
    $user_name = $_SESSION['user_name'] ?? 'User';
    $user_email = $_SESSION['user_email'] ?? '';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?><?php echo SITE_NAME; ?></title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="assets/images/favicon.ico">
    
    <style>
        /* Inline styles as fallback */
        .header-fallback { 
            background: white; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.1); 
            position: sticky; 
            top: 0; 
            z-index: 1000; 
        }
        .navbar-fallback { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            padding: 15px 0; 
        }
        .nav-links-fallback a { 
            margin: 0 15px; 
            color: #555; 
            text-decoration: none; 
            font-weight: 500; 
        }
        .nav-links-fallback a:hover { 
            color: #3498db; 
        }
        .cart-count-badge { 
            background: #e74c3c; 
            color: white; 
            border-radius: 50%; 
            padding: 2px 6px; 
            font-size: 12px; 
            margin-left: 5px; 
        }
    </style>
</head>
<body>
    <!-- Flash Messages -->
    <?php if (function_exists('displayFlashMessage')) displayFlashMessage(); ?>
    
    <!-- Header -->
    <header class="header-fallback">
        <div class="container">
            <nav class="navbar-fallback">
                <!-- Logo -->
                <div class="logo">
                    <a href="index.php" style="display: flex; align-items: center; text-decoration: none; color: #2c3e50;">
                        <div style="font-size: 28px; margin-right: 10px;">📱</div>
                        <div>
                            <h1 style="margin: 0; font-size: 24px; font-weight: 700;">TechMobile</h1>
                            <small style="color: #7f8c8d; font-size: 12px;">Smartphone Store</small>
                        </div>
                    </a>
                </div>
                
                <!-- Navigation Links -->
                <div class="nav-links-fallback">
                    <a href="index.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
                        <i class="fas fa-home"></i> Home
                    </a>
                    <a href="shop.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'shop.php' ? 'active' : ''; ?>">
                        <i class="fas fa-store"></i> Shop
                    </a>
                    <a href="brands.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'brands.php' ? 'active' : ''; ?>">
                        <i class="fas fa-tags"></i> Brands
                    </a>
                    <a href="categories.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active' : ''; ?>">
                        <i class="fas fa-th"></i> Categories
                    </a>
                </div>
                
                <!-- User Actions -->
                <div style="display: flex; align-items: center; gap: 15px;">
                    <!-- Search Box -->
                    <div style="position: relative;">
                        <form action="shop.php" method="GET" style="display: flex;">
                            <input type="text" name="search" placeholder="Cari produk..." 
                                   style="padding: 8px 15px; border: 1px solid #ddd; border-radius: 5px 0 0 5px; width: 200px;">
                            <button type="submit" 
                                    style="background: #3498db; color: white; border: none; padding: 8px 15px; border-radius: 0 5px 5px 0; cursor: pointer;">
                                <i class="fas fa-search"></i>
                            </button>
                        </form>
                    </div>
                    
                    <!-- Cart -->
                    <a href="cart.php" style="position: relative; color: #555; text-decoration: none;">
                        <i class="fas fa-shopping-cart" style="font-size: 20px;"></i>
                        <?php if($cart_count > 0): ?>
                            <span class="cart-count-badge"><?php echo $cart_count; ?></span>
                        <?php endif; ?>
                    </a>
                    
                    <!-- User Menu -->
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <div style="position: relative;">
                            <button onclick="toggleUserMenu()" 
                                    style="background: none; border: none; cursor: pointer; display: flex; align-items: center; gap: 5px; color: #555;">
                                <i class="fas fa-user-circle" style="font-size: 20px;"></i>
                                <span><?php echo htmlspecialchars($user_name); ?></span>
                                <i class="fas fa-chevron-down" style="font-size: 12px;"></i>
                            </button>
                            <div id="userMenu" style="display: none; position: absolute; top: 100%; right: 0; background: white; box-shadow: 0 5px 15px rgba(0,0,0,0.1); border-radius: 5px; min-width: 150px; z-index: 1000;">
                                <a href="pages/profile.php" style="display: block; padding: 10px 15px; text-decoration: none; color: #333; border-bottom: 1px solid #eee;">
                                    <i class="fas fa-user"></i> Profile
                                </a>
                                <a href="pages/orders.php" style="display: block; padding: 10px 15px; text-decoration: none; color: #333; border-bottom: 1px solid #eee;">
                                    <i class="fas fa-shopping-bag"></i> Orders
                                </a>
                                <a href="logout.php" style="display: block; padding: 10px 15px; text-decoration: none; color: #e74c3c;">
                                    <i class="fas fa-sign-out-alt"></i> Logout
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div style="display: flex; gap: 10px;">
                            <a href="login.php" 
                               style="padding: 8px 15px; border: 2px solid #3498db; color: #3498db; text-decoration: none; border-radius: 5px; font-weight: 500;">
                                Login
                            </a>
                            <a href="register.php" 
                               style="padding: 8px 15px; background: #3498db; color: white; text-decoration: none; border-radius: 5px; font-weight: 500;">
                                Register
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>
    
    <script>
    function toggleUserMenu() {
        var menu = document.getElementById('userMenu');
        menu.style.display = menu.style.display === 'block' ? 'none' : 'block';
    }
    
    // Close user menu when clicking outside
    document.addEventListener('click', function(event) {
        var menu = document.getElementById('userMenu');
        var button = event.target.closest('button');
        if (menu && !menu.contains(event.target) && button && !button.onclick) {
            menu.style.display = 'none';
        }
    });
    </script>
    
    <main style="min-height: 70vh;">