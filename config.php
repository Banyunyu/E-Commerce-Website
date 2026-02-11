<?php
// ====================
// DATABASE CONFIGURATION
// ====================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ecommerce_hp');

// ====================
// SITE CONFIGURATION  
// ====================
define('SITE_NAME', 'TechMobile Store');
define('SITE_URL', 'http://localhost/ecommerce-smartphone/');
define('SITE_PATH', __DIR__ . '/');
define('ADMIN_EMAIL', 'admin@techmobile.com');
define('CURRENCY', 'Rp ');

// ====================
// PATHS
// ====================
define('ASSETS_PATH', SITE_PATH . 'assets/');
define('UPLOADS_PATH', ASSETS_PATH . 'uploads/');
define('PRODUCT_IMG_PATH', ASSETS_PATH . 'images/products/');
define('BRAND_IMG_PATH', ASSETS_PATH . 'images/brands/');

// ====================
// SESSION START
// ====================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ====================
// TIMEZONE
// ====================
date_default_timezone_set('Asia/Jakarta');

// ====================
// ERROR REPORTING (Development)
// ====================
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ====================
// DATABASE CONNECTION
// ====================
function getDB() {
    static $db = null;
    if ($db === null) {
        $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($db->connect_error) {
            die("Connection failed: " . $db->connect_error);
        }
        $db->set_charset("utf8mb4");
    }
    return $db;
}

// ====================
// CART FUNCTIONS - DATABASE VERSION
// ====================

/**
 * Add product to cart (DATABASE)
 */
function addToCart($product_id, $quantity = 1) {
    $db = getDB();
    
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        return [
            'success' => false,
            'message' => 'Silakan login terlebih dahulu untuk menambahkan ke keranjang'
        ];
    }
    
    $user_id = $_SESSION['user_id'];
    
    try {
        // 1. Check if product exists and has stock
        $product_stmt = $db->prepare("SELECT id, name, price, discount_price, stock FROM products WHERE id = ?");
        $product_stmt->bind_param("i", $product_id);
        $product_stmt->execute();
        $product_result = $product_stmt->get_result();
        
        if ($product_result->num_rows == 0) {
            return [
                'success' => false,
                'message' => 'Produk tidak ditemukan'
            ];
        }
        
        $product = $product_result->fetch_assoc();
        
        // 2. Check stock
        if ($product['stock'] < $quantity) {
            return [
                'success' => false,
                'message' => 'Stok tidak mencukupi. Stok tersedia: ' . $product['stock']
            ];
        }
        
        // 3. Check if product already in cart
        $cart_check = $db->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
        $cart_check->bind_param("ii", $user_id, $product_id);
        $cart_check->execute();
        $cart_result = $cart_check->get_result();
        
        if ($cart_result->num_rows > 0) {
            // Update existing cart item
            $cart_item = $cart_result->fetch_assoc();
            $new_quantity = $cart_item['quantity'] + $quantity;
            
            // Check stock for updated quantity
            if ($product['stock'] < $new_quantity) {
                $available = $product['stock'] - $cart_item['quantity'];
                return [
                    'success' => false,
                    'message' => 'Stok tidak mencukupi. Anda bisa menambah maksimal ' . $available . ' unit lagi'
                ];
            }
            
            $update = $db->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
            $update->bind_param("ii", $new_quantity, $cart_item['id']);
            $update->execute();
            
            $message = "Jumlah " . $product['name'] . " di keranjang diperbarui";
        } else {
            // Insert new cart item
            $insert = $db->prepare("INSERT INTO cart (user_id, product_id, quantity, added_at) VALUES (?, ?, ?, NOW())");
            $insert->bind_param("iii", $user_id, $product_id, $quantity);
            $insert->execute();
            
            $message = $product['name'] . " berhasil ditambahkan ke keranjang";
        }
        
        return [
            'success' => true,
            'message' => $message
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => 'Terjadi kesalahan: ' . $e->getMessage()
        ];
    }
}

/**
 * Remove product from cart (DATABASE)
 */
function removeFromCart($product_id) {
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    
    $db = getDB();
    $user_id = $_SESSION['user_id'];
    
    try {
        $stmt = $db->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $user_id, $product_id);
        return $stmt->execute();
    } catch (Exception $e) {
        error_log("Error removing from cart: " . $e->getMessage());
        return false;
    }
}

/**
 * Update cart item quantity (DATABASE)
 */
function updateCartQuantity($product_id, $quantity) {
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    
    $db = getDB();
    $user_id = $_SESSION['user_id'];
    
    try {
        // Check stock
        $stock_check = $db->prepare("SELECT stock FROM products WHERE id = ?");
        $stock_check->bind_param("i", $product_id);
        $stock_check->execute();
        $stock_result = $stock_check->get_result();
        
        if ($stock_result->num_rows > 0) {
            $stock = $stock_result->fetch_assoc()['stock'];
            if ($quantity > $stock) {
                return false; // Not enough stock
            }
        }
        
        if ($quantity <= 0) {
            // Remove item if quantity is 0 or less
            $stmt = $db->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
            $stmt->bind_param("ii", $user_id, $product_id);
        } else {
            // Update quantity
            $stmt = $db->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
            $stmt->bind_param("iii", $quantity, $user_id, $product_id);
        }
        
        return $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Error updating cart quantity: " . $e->getMessage());
        return false;
    }
}

/**
 * Clear user's cart (DATABASE)
 */
function clearCart() {
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    
    $db = getDB();
    $user_id = $_SESSION['user_id'];
    
    try {
        $stmt = $db->prepare("DELETE FROM cart WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        return $stmt->execute();
    } catch (Exception $e) {
        error_log("Error clearing cart: " . $e->getMessage());
        return false;
    }
}

/**
 * Get cart items from database - FIXED VERSION
 */
function getCartItems() {
    error_log("=== getCartItems() START ===");
    
    if (!isset($_SESSION['user_id'])) {
        error_log("User not logged in");
        return [];
    }
    
    $user_id = $_SESSION['user_id'];
    error_log("User ID: $user_id");
    
    $db = getDB();
    
    try {
        // Query yang lebih akurat
        $query = "
            SELECT 
                c.product_id as id,
                c.quantity,
                p.name,
                p.price,
                p.discount_price,
                p.stock,
                p.image,
                b.name as brand_name
            FROM cart c
            INNER JOIN products p ON c.product_id = p.id
            LEFT JOIN brands b ON p.brand_id = b.id
            WHERE c.user_id = ?
            ORDER BY c.added_at DESC
        ";
        
        error_log("Query: $query");
        
        $stmt = $db->prepare($query);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $cart_items = [];
        
        error_log("Number of rows: " . $result->num_rows);
        
        while ($row = $result->fetch_assoc()) {
            $product_id = $row['id'];
            
            // Tentukan harga yang benar (gunakan discount_price jika ada)
            $current_price = !empty($row['discount_price']) && $row['discount_price'] > 0 
                ? $row['discount_price'] 
                : $row['price'];
            
            $cart_items[$product_id] = [
                'id' => $product_id,
                'name' => $row['name'] ?? 'Product',
                'price' => $current_price,
                'original_price' => $row['price'],
                'discount_price' => $row['discount_price'] ?? 0,
                'quantity' => $row['quantity'] ?? 1,
                'stock' => $row['stock'] ?? 0,
                'image' => $row['image'] ?? '',
                'brand_name' => $row['brand_name'] ?? 'Brand'
            ];
            
            error_log("Added item: " . $row['name'] . " (ID: $product_id, Qty: " . $row['quantity'] . ")");
        }
        
        error_log("Total items in cart: " . count($cart_items));
        error_log("=== getCartItems() END ===");
        
        return $cart_items;
        
    } catch (Exception $e) {
        error_log("ERROR in getCartItems: " . $e->getMessage());
        error_log("SQL Error: " . ($db->error ?? 'Unknown'));
        return [];
    }
}

/**
 * Get cart count from database
 */
function getCartCount() {
    if (!isset($_SESSION['user_id'])) {
        return 0;
    }
    
    $db = getDB();
    $user_id = $_SESSION['user_id'];
    
    try {
        $stmt = $db->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            return $row['total'] ?: 0;
        }
        
        return 0;
        
    } catch (Exception $e) {
        error_log("Error getting cart count: " . $e->getMessage());
        return 0;
    }
}

/**
 * Get cart total from database
 */
function getCartTotal() {
    if (!isset($_SESSION['user_id'])) {
        return ['subtotal' => 0, 'total_items' => 0];
    }
    
    $db = getDB();
    $user_id = $_SESSION['user_id'];
    
    try {
        $query = "
            SELECT 
                p.price,
                p.discount_price,
                c.quantity
            FROM cart c
            JOIN products p ON c.product_id = p.id
            WHERE c.user_id = ?
        ";
        
        $stmt = $db->prepare($query);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $subtotal = 0;
        $total_items = 0;
        
        while ($row = $result->fetch_assoc()) {
            $price = $row['discount_price'] ?: $row['price'];
            $subtotal += $price * $row['quantity'];
            $total_items += $row['quantity'];
        }
        
        return [
            'subtotal' => $subtotal,
            'total_items' => $total_items
        ];
        
    } catch (Exception $e) {
        error_log("Error getting cart total: " . $e->getMessage());
        return ['subtotal' => 0, 'total_items' => 0];
    }
}

/**
 * Get product image with fallback
 */
function getProductImage($product) {
    if (isset($product['image']) && !empty($product['image'])) {
        $imagePath = $product['image'];
        
        // Check if it's a full URL or relative path
        if (filter_var($imagePath, FILTER_VALIDATE_URL)) {
            return $imagePath;
        }
        
        // Check if file exists
        if (file_exists($imagePath)) {
            return $imagePath;
        }
        
        // Check in product images folder
        $productPath = PRODUCT_IMG_PATH . basename($imagePath);
        if (file_exists($productPath)) {
            return $productPath;
        }
    }
    
    // Generate filename based on product name and brand
    $brand_name = strtolower($product['brand_name'] ?? '');
    $product_name = strtolower(str_replace([' ', '+', '-'], '', $product['name'] ?? ''));
    
    $possible_files = [
        "{$brand_name}{$product_name}.png",
        "{$brand_name}{$product_name}.jpg",
        "{$brand_name}{$product_name}.jpeg",
        "{$product_name}.png",
        "{$product_name}.jpg"
    ];
    
    foreach ($possible_files as $filename) {
        $filepath = PRODUCT_IMG_PATH . $filename;
        if (file_exists($filepath)) {
            return $filepath;
        }
    }
    
    // Return default image
    return 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgZmlsbD0iI2Y4ZjlmYSIvPjxwYXRoIGQ9Ik02MCA4MGg4MHY0MEg2MHptMCA2MGg4MHY0MEg2MHptODAtMjBoNDB2NDBIMTQwem0wIDYwaDQwdjQwSDE0MHpNNjAgMTQwaDQwdjQwSDYweiIgZmlsbD0iIzM0OThkYiIgb3BhY2l0eT0iMC4yIi8+PC9zdmc+';
}

// ====================
// HELPER FUNCTIONS
// ====================

/**
 * Format price with Indonesian currency
 */
function formatPrice($price) {
    return 'Rp ' . number_format($price, 0, ',', '.');
}

/**
 * Calculate discount percentage
 */
function calculateDiscount($original, $discount) {
    if (!$discount || $discount >= $original) return 0;
    return round((($original - $discount) / $original) * 100);
}

/**
 * Sanitize input
 */
function sanitize($input) {
    $db = getDB();
    return $db->real_escape_string(htmlspecialchars(trim($input)));
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Redirect with message
 */
function redirect($url, $message = '', $type = 'info') {
    if ($message) {
        $_SESSION['flash'] = [
            'type' => $type,
            'message' => $message
        ];
    }
    header("Location: " . SITE_URL . $url);
    exit();
}

/**
 * Get flash message
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Display flash message
 */
function showFlash() {
    $flash = getFlash();
    if ($flash) {
        $colors = [
            'success' => '#27ae60',
            'error' => '#e74c3c', 
            'warning' => '#f39c12',
            'info' => '#3498db'
        ];
        $color = $colors[$flash['type']] ?? '#3498db';
        
        echo '<div style="background: ' . $color . '; color: white; padding: 15px; margin: 20px 0; border-radius: 5px; display: flex; align-items: center; gap: 10px;">';
        echo '<i class="fas fa-' . ($flash['type'] === 'success' ? 'check' : ($flash['type'] === 'error' ? 'times' : 'info')) . '-circle"></i>';
        echo htmlspecialchars($flash['message']);
        echo '</div>';
    }
}

// ====================
// INITIALIZE DATABASE
// ====================
$GLOBALS['db'] = getDB();
?>