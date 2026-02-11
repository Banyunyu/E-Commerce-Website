<?php
session_start();
require_once 'config.php';

$db = getDB();

// FILTER PARAMETERS
$brand_id = isset($_GET['brand']) ? intval($_GET['brand']) : 0;
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Handle Add to Cart Action
if (isset($_GET['add_to_cart']) && isset($_GET['product_id'])) {
    $product_id = intval($_GET['product_id']);
    $result = addToCart($product_id, 1);
    
    $redirect_url = "shop.php";
    if ($brand_id) $redirect_url .= "?brand=$brand_id";
    if ($search) $redirect_url .= "&search=" . urlencode($search);
    if ($page > 1) $redirect_url .= "&page=$page";
    
    if (strpos($redirect_url, '?') === false) {
        $redirect_url .= "?" . ($result['success'] ? 'success' : 'error') . "=" . urlencode($result['message']);
    } else {
        $redirect_url .= "&" . ($result['success'] ? 'success' : 'error') . "=" . urlencode($result['message']);
    }
    
    header("Location: $redirect_url");
    exit;
}

// BUILD QUERY
$where = [];
$params = [];
$types = '';

if ($brand_id > 0) {
    $where[] = "p.brand_id = ?";
    $params[] = $brand_id;
    $types .= 'i';
}

if ($search) {
    $where[] = "(p.name LIKE ? OR p.description LIKE ? OR b.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= 'sss';
}

$where_clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// GET PRODUCTS
$sql = "SELECT p.*, b.name as brand_name 
        FROM products p 
        JOIN brands b ON p.brand_id = b.id 
        $where_clause 
        ORDER BY 
            CASE 
                WHEN b.name = 'Samsung' THEN 1
                WHEN b.name = 'iPhone' THEN 2
                WHEN b.name = 'Xiaomi' THEN 3
                WHEN b.name = 'Oppo' THEN 4
                WHEN b.name = 'Vivo' THEN 5
                WHEN b.name = 'Realme' THEN 6
                WHEN b.name = 'Infinix' THEN 7
                ELSE 8
            END,
            p.name ASC
        LIMIT ? OFFSET ?";

$stmt = $db->prepare($sql);
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

if ($types) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$products = $stmt->get_result();

// GET TOTAL COUNT
$count_sql = "SELECT COUNT(*) as total 
              FROM products p 
              JOIN brands b ON p.brand_id = b.id 
              $where_clause";
              
$count_stmt = $db->prepare($count_sql);
if ($where_clause) {
    $count_stmt->bind_param(substr($types, 0, -2), ...array_slice($params, 0, -2));
}
$count_stmt->execute();
$total_result = $count_stmt->get_result();
$total_row = $total_result->fetch_assoc();
$total_products = $total_row['total'];
$total_pages = ceil($total_products / $limit);

// GET BRANDS FOR FILTER
$brands_sql = "SELECT b.*, 
               (SELECT COUNT(*) FROM products p WHERE p.brand_id = b.id) as product_count 
               FROM brands b 
               ORDER BY b.name";
$brands = $db->query($brands_sql);

// Get cart count
$cart_count = getCartCount();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shop - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }
        
        body {
            background-color: #f5f5f5;
            color: #333;
            line-height: 1.6;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }
        
        /* ===== HEADER & NAVBAR ===== */
        .header {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 18px 0;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }
        
        .logo-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #3498db 0%, #2c3e50 100%);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 10px rgba(52, 152, 219, 0.3);
        }
        
        .logo-icon i {
            color: white;
            font-size: 20px;
        }
        
        .logo-text {
            color: #2c3e50;
            font-size: 24px;
            font-weight: bold;
        }
        
        .nav-links {
            display: flex;
            gap: 25px;
            align-items: center;
        }
        
        .nav-links a {
            color: #555;
            text-decoration: none;
            font-weight: 500;
            font-size: 15px;
            transition: color 0.3s;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .nav-links a:hover {
            color: #3498db;
        }
        
        .nav-links a.active {
            color: #3498db;
            font-weight: 600;
        }
        
        .cart-badge {
            background: #e74c3c;
            color: white;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 12px;
            margin-left: 5px;
        }
        
        /* ===== SHOP HEADER - POSISI ATAS BAWAH ===== */
        .shop-header {
            background: white;
            padding: 50px 0 35px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .shop-header-content {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 15px;
        }
        
        .shop-title {
            font-size: 42px;
            font-weight: 800;
            color: #2c3e50;
            position: relative;
            padding-bottom: 15px;
        }
        
        .shop-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background: linear-gradient(to right, #3498db, #2c3e50);
            border-radius: 2px;
        }
        
        .products-count {
            font-size: 18px;
            color: #7f8c8d;
            background: linear-gradient(135deg, #f8f9fa, #e8f4fc);
            padding: 10px 25px;
            border-radius: 50px;
            display: inline-block;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            border: 2px solid #e0f2ff;
        }
        
        .products-count i {
            color: #3498db;
            margin-right: 8px;
        }
        
        .products-count strong {
            color: #2c3e50;
            font-weight: 700;
        }
        
        /* ===== SEARCH BAR ===== */
        .search-container {
            background: white;
            border-radius: 8px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        
        .search-box {
            display: flex;
            gap: 10px;
        }
        
        .search-box input {
            flex: 1;
            padding: 14px 18px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 15px;
            outline: none;
            transition: border 0.3s;
        }
        
        .search-box input:focus {
            border-color: #3498db;
        }
        
        .search-btn {
            background: #3498db;
            color: white;
            border: none;
            padding: 0 25px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: background 0.3s;
        }
        
        .search-btn:hover {
            background: #2980b9;
        }
        
        /* ===== MAIN LAYOUT ===== */
        .shop-main {
            display: grid;
            grid-template-columns: 250px 1fr;
            gap: 30px;
            margin-bottom: 50px;
        }
        
        /* ===== SIDEBAR FILTER ===== */
        .sidebar {
            background: white;
            border-radius: 8px;
            padding: 20px;
            height: fit-content;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        
        .sidebar h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 1px solid #eee;
            font-size: 18px;
        }
        
        .brand-list {
            list-style: none;
        }
        
        .brand-list li {
            margin-bottom: 8px;
        }
        
        .brand-list a {
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: #555;
            text-decoration: none;
            padding: 10px 12px;
            border-radius: 6px;
            transition: all 0.3s;
        }
        
        .brand-list a:hover {
            background: #f8f9fa;
            color: #3498db;
        }
        
        .brand-list a.active {
            background: #3498db;
            color: white;
            font-weight: 500;
        }
        
        .brand-count {
            background: #eee;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 12px;
        }
        
        .brand-list a.active .brand-count {
            background: rgba(255,255,255,0.3);
        }
        
        /* ===== PRODUCTS GRID ===== */
        .products-section {
            background: white;
            border-radius: 8px;
            padding: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 25px;
        }
        
        .product-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }
        
        .product-img {
            height: 180px;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 15px;
            position: relative;
        }
        
        .product-img img {
            max-width: 80%;
            max-height: 80%;
            object-fit: contain;
        }
        
        .discount-badge {
            position: absolute;
            top: 12px;
            left: 12px;
            background: #e74c3c;
            color: white;
            padding: 5px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .product-info {
            padding: 18px;
        }
        
        .product-brand {
            color: #7f8c8d;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
            font-weight: 500;
        }
        
        .product-name {
            color: #2c3e50;
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 12px;
            line-height: 1.4;
            height: 45px;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }
        
        .product-price {
            margin: 15px 0;
        }
        
        .old-price {
            color: #95a5a6;
            text-decoration: line-through;
            font-size: 14px;
            display: block;
            margin-bottom: 4px;
        }
        
        .current-price {
            color: #e74c3c;
            font-size: 20px;
            font-weight: 700;
        }
        
        .stock-status {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 15px;
        }
        
        .stock-in {
            background: #e8f6ef;
            color: #27ae60;
        }
        
        .stock-out {
            background: #fdedec;
            color: #e74c3c;
        }
        
        .product-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .btn-view {
            flex: 1;
            background: #3498db;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 6px;
            text-decoration: none;
            text-align: center;
            font-weight: 500;
            font-size: 14px;
            cursor: pointer;
            transition: background 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn-view:hover {
            background: #2980b9;
        }
        
        .btn-add-to-cart {
            flex: 1;
            background: #27ae60;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 6px;
            font-weight: 500;
            font-size: 14px;
            cursor: pointer;
            transition: background 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn-add-to-cart:hover {
            background: #219653;
        }
        
        .btn-add-to-cart:disabled {
            background: #95a5a6;
            cursor: not-allowed;
        }
        
        /* ===== PAGINATION ===== */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin: 40px 0 30px;
        }
        
        .page-link {
            padding: 10px 16px;
            background: white;
            border: 1px solid #ddd;
            border-radius: 6px;
            color: #555;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .page-link:hover {
            background: #3498db;
            color: white;
            border-color: #3498db;
        }
        
        .page-link.active {
            background: #3498db;
            color: white;
            border-color: #3498db;
        }
        
        .page-ellipsis {
            padding: 10px 5px;
            color: #95a5a6;
        }
        
        /* ===== NO PRODUCTS ===== */
        .no-products {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
        }
        
        .no-products-icon {
            font-size: 60px;
            margin-bottom: 20px;
            color: #bdc3c7;
        }
        
        .no-products h3 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 22px;
        }
        
        .no-products p {
            color: #7f8c8d;
            margin-bottom: 25px;
        }
        
        /* ===== FOOTER ===== */
        .footer {
            background: #2c3e50;
            color: white;
            padding: 50px 0 30px;
            margin-top: 60px;
        }
        
        .footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
            margin-bottom: 40px;
        }
        
        .footer-col h3 {
            color: #3498db;
            margin-bottom: 20px;
            font-size: 18px;
            font-weight: 600;
        }
        
        .footer-col p, .footer-col a {
            color: #bdc3c7;
            line-height: 1.8;
            margin-bottom: 10px;
            text-decoration: none;
            display: block;
        }
        
        .footer-col a:hover {
            color: #3498db;
        }
        
        .footer-bottom {
            text-align: center;
            padding-top: 30px;
            border-top: 1px solid rgba(255,255,255,0.1);
            color: #95a5a6;
            font-size: 14px;
        }
        
        /* ===== FLASH MESSAGES ===== */
        .flash-message {
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: fadeIn 0.5s;
        }
        
        .flash-success {
            background: #27ae60;
            color: white;
        }
        
        .flash-error {
            background: #e74c3c;
            color: white;
        }

        .btn-add-to-cart.in-cart {
    background: #3498db;
}
.btn-add-to-cart.in-cart:hover {
    background: #2980b9;
}
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* ===== RESPONSIVE ===== */
        @media (max-width: 992px) {
            .shop-main {
                grid-template-columns: 1fr;
            }
            
            .sidebar {
                order: 2;
            }
            
            .products-section {
                order: 1;
            }
        }
        
        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                gap: 20px;
                padding: 15px 0;
            }
            
            .nav-links {
                gap: 20px;
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .shop-title {
                font-size: 32px;
            }
            
            .products-count {
                font-size: 16px;
                padding: 8px 20px;
            }
            
            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            }
            
            .product-img {
                height: 160px;
            }
        }
        
        @media (max-width: 480px) {
            .shop-title {
                font-size: 28px;
            }
            
            .products-grid {
                grid-template-columns: 1fr;
            }
            
            .search-box {
                flex-direction: column;
            }
            
            .search-btn {
                padding: 14px;
            }
        }
    </style>
</head>
<body>
    <!-- HEADER (LOGO SAMA PERSIS DENGAN HALAMAN LAIN) -->
    <header class="header">
        <div class="container">
            <nav class="navbar">
                <a href="index.php" class="logo">
                    <div class="logo-icon">
                        <i class="fas fa-mobile-alt"></i>
                    </div>
                    <span class="logo-text"><?php echo SITE_NAME; ?></span>
                </a>
                <div class="nav-links">
                    <a href="index.php">
                        <i class="fas fa-home"></i> Home
                    </a>
                    <a href="shop.php" class="active">
                        <i class="fas fa-store"></i> Shop
                    </a>
                    <a href="brands.php">
                        <i class="fas fa-tags"></i> Brands
                    </a>
                    <a href="cart.php">
                        <i class="fas fa-shopping-cart"></i> Cart
                        <?php if($cart_count > 0): ?>
                            <span id="cartBadge" class="cart-badge"><?php echo $cart_count; ?></span>
                        <?php endif; ?>
                    </a>
                    <?php if(isLoggedIn()): ?>
                        <a href="logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    <?php else: ?>
                        <a href="login.php">
                            <i class="fas fa-sign-in-alt"></i> Login
                        </a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>

    <!-- SHOP HEADER - POSISI ATAS BAWAH -->
    <section class="shop-header">
        <div class="container">
            <div class="shop-header-content">
                <h1 class="shop-title">Semua Produk</h1>
                <div class="products-count">
                    <i class="fas fa-box"></i> 
                    <strong><?php echo $total_products; ?></strong> produk ditemukan
                </div>
            </div>
        </div>
    </section>

    <div class="container">
        <!-- FLASH MESSAGES -->
        <?php if(isset($_GET['success'])): ?>
            <div class="flash-message flash-success">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($_GET['success']); ?>
            </div>
        <?php endif; ?>
        
        <?php if(isset($_GET['error'])): ?>
            <div class="flash-message flash-error">
                <i class="fas fa-times-circle"></i>
                <?php echo htmlspecialchars($_GET['error']); ?>
            </div>
        <?php endif; ?>
        
        <?php showFlash(); ?>

        <!-- SEARCH BAR -->
        <div class="search-container">
            <form method="GET" action="shop.php" class="search-box">
                <?php if($brand_id): ?>
                    <input type="hidden" name="brand" value="<?php echo $brand_id; ?>">
                <?php endif; ?>
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                       placeholder="Cari produk atau brand..." 
                       autocomplete="off">
                <button type="submit" class="search-btn">
                    <i class="fas fa-search"></i> Cari Produk
                </button>
            </form>
        </div>

        <div class="shop-main">
            <!-- SIDEBAR FILTER -->
            <aside class="sidebar">
                <h3>Brands</h3>
                <ul class="brand-list">
                    <li>
                        <a href="shop.php<?php echo $search ? '?search='.urlencode($search) : ''; ?>" 
                           class="<?php echo !$brand_id ? 'active' : ''; ?>">
                            <span>Semua Brands</span>
                            <span class="brand-count"><?php echo $total_products; ?></span>
                        </a>
                    </li>
                    <?php 
                    $brands->data_seek(0);
                    while($brand = $brands->fetch_assoc()): 
                    ?>
                    <li>
                        <a href="shop.php?brand=<?php echo $brand['id']; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>" 
                           class="<?php echo $brand_id == $brand['id'] ? 'active' : ''; ?>">
                            <span><?php echo $brand['name']; ?></span>
                            <span class="brand-count"><?php echo $brand['product_count']; ?></span>
                        </a>
                    </li>
                    <?php endwhile; ?>
                </ul>
                
                <?php if($brand_id || $search): ?>
                <div style="margin-top: 20px;">
                    <a href="shop.php" style="display: block; text-align: center; padding: 10px; background: #e74c3c; color: white; text-decoration: none; border-radius: 6px; font-weight: 500;">
                        <i class="fas fa-times-circle"></i> Hapus Filter
                    </a>
                </div>
                <?php endif; ?>
            </aside>

            <!-- PRODUCTS SECTION -->
            <main class="products-section">
                <?php if($products->num_rows > 0): ?>
                    <!-- Bagian products-count-section dihapus dari sini -->
                    
                    <div class="products-grid">
                        <?php 
                        $products->data_seek(0);
                        while($product = $products->fetch_assoc()): 
                            $discount = calculateDiscount($product['price'], $product['discount_price']);
                            $imagePath = getProductImage($product);
                        ?>
                        <div class="product-card">
                            <?php if($discount > 0): ?>
                                <div class="discount-badge">-<?php echo $discount; ?>%</div>
                            <?php endif; ?>
                            
                            <div class="product-img">
                                <img src="<?php echo $imagePath; ?>" alt="<?php echo $product['name']; ?>"
                                     onerror="this.onerror=null; this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgZmlsbD0iI2Y4ZjlmYSIvPjxwYXRoIGQ9Ik02MCA4MGg4MHY0MEg2MHptMCA2MGg4MHY0MEg2MHptODAtMjBoNDB2NDBIMTQwem0wIDYwaDQwdjQwSDE0MHpNNjAgMTQwaDQwdjQwSDYweiIgZmlsbD0iIzM0OThkYiIgb3BhY2l0eT0iMC4yIi8+PC9zdmc+';">
                            </div>
                            
                            <div class="product-info">
                                <div class="product-brand"><?php echo $product['brand_name']; ?></div>
                                <div class="product-name"><?php echo $product['name']; ?></div>
                                
                                <div class="product-price">
                                    <?php if($product['discount_price']): ?>
                                        <span class="old-price"><?php echo formatPrice($product['price']); ?></span>
                                        <span class="current-price"><?php echo formatPrice($product['discount_price']); ?></span>
                                    <?php else: ?>
                                        <span class="current-price"><?php echo formatPrice($product['price']); ?></span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="stock-status <?php echo $product['stock'] > 0 ? 'stock-in' : 'stock-out'; ?>">
                                    <i class="fas <?php echo $product['stock'] > 0 ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                                    <?php echo $product['stock'] > 0 ? 'Tersedia (' . $product['stock'] . ')' : 'Habis'; ?>
                                </div>

<div class="product-actions">
    <a href="product.php?id=<?php echo $product['id']; ?>" class="btn-view">
        <i class="fas fa-eye"></i> Detail
    </a>
    <?php if($product['stock'] > 0): ?>
        <?php 
        // Periksa apakah produk sudah ada di keranjang
        $cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : array();
        $in_cart = isset($cart[$product['id']]);
        $cart_quantity = $in_cart ? $cart[$product['id']]['quantity'] : 0;
        ?>
        <a href="shop.php?add_to_cart=1&product_id=<?php echo $product['id']; ?>&brand=<?php echo $brand_id; ?>&search=<?php echo urlencode($search); ?>&page=<?php echo $page; ?>" 
           class="btn-add-to-cart <?php echo $in_cart ? 'in-cart' : ''; ?>">
            <i class="fas fa-<?php echo $in_cart ? 'check' : 'cart-plus'; ?>"></i> 
            <?php echo $in_cart ? 'Ditambahkan (' . $cart_quantity . ')' : 'Tambah'; ?>
        </a>
    <?php else: ?>
        <button class="btn-view" style="background: #95a5a6; cursor: not-allowed;" disabled>
            <i class="fas fa-times"></i> Habis
        </button>
    <?php endif; ?>
</div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    
                    <!-- PAGINATION -->
                    <?php if($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if($page > 1): ?>
                            <a href="shop.php?page=<?php echo $page-1; ?><?php echo $brand_id ? '&brand='.$brand_id : ''; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>" 
                               class="page-link">
                                <i class="fas fa-chevron-left"></i> Prev
                            </a>
                        <?php endif; ?>
                        
                        <?php 
                        if($page > 3): ?>
                            <a href="shop.php?page=1<?php echo $brand_id ? '&brand='.$brand_id : ''; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>" 
                               class="page-link">1</a>
                            <?php if($page > 4): ?>
                                <span class="page-ellipsis">...</span>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <?php 
                        for($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): 
                            if($i == $page): ?>
                                <span class="page-link active"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="shop.php?page=<?php echo $i; ?><?php echo $brand_id ? '&brand='.$brand_id : ''; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>" 
                                   class="page-link"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php 
                        if($page < $total_pages - 2): 
                            if($page < $total_pages - 3): ?>
                                <span class="page-ellipsis">...</span>
                            <?php endif; ?>
                            <a href="shop.php?page=<?php echo $total_pages; ?><?php echo $brand_id ? '&brand='.$brand_id : ''; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>" 
                               class="page-link"><?php echo $total_pages; ?></a>
                        <?php endif; ?>
                        
                        <?php if($page < $total_pages): ?>
                            <a href="shop.php?page=<?php echo $page+1; ?><?php echo $brand_id ? '&brand='.$brand_id : ''; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>" 
                               class="page-link">
                                Next <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                <?php else: ?>
                    <div class="no-products">
                        <div class="no-products-icon">😞</div>
                        <h3>Produk tidak ditemukan</h3>
                        <p>Coba gunakan kata kunci lain atau pilih brand yang berbeda</p>
                        <a href="shop.php" class="btn-view" style="width: 200px; margin: 0 auto;">
                            <i class="fas fa-undo"></i> Lihat Semua Produk
                        </a>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>
    
    <!-- FOOTER -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <h3><?php echo SITE_NAME; ?></h3>
                    <p>Toko smartphone terlengkap dengan harga terbaik. Produk original dengan garansi resmi 1 tahun.</p>
                </div>
                <div class="footer-col">
                    <h3>Menu Cepat</h3>
                    <a href="index.php"><i class="fas fa-home"></i> Home</a>
                    <a href="shop.php"><i class="fas fa-store"></i> Semua Produk</a>
                    <a href="brands.php"><i class="fas fa-tags"></i> Brand</a>
                    <a href="cart.php"><i class="fas fa-shopping-cart"></i> Keranjang</a>
                </div>
                <div class="footer-col">
                    <h3>Kontak Kami</h3>
                    <p><i class="fas fa-phone"></i> +62 812-3456-7890</p>
                    <p><i class="fas fa-envelope"></i> info@techmobile.com</p>
                    <p><i class="fas fa-map-marker-alt"></i> Jakarta, Indonesia</p>
                </div>
                <div class="footer-col">
                    <h3>Jam Operasional</h3>
                    <p>Senin - Jumat: 09:00 - 21:00</p>
                    <p>Sabtu - Minggu: 10:00 - 18:00</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        // Add to Cart Function
        function addToCart(event, productId, productName, productPrice, productImage, productStock) {
            event.preventDefault();
            
            const button = event.target.closest('.btn-add-to-cart');
            if (!button) return false;
            
            let cart = getCartFromLocalStorage();
            
            if (cart[productId]) {
                if (cart[productId].quantity >= productStock) {
                    showNotification('Stok tidak mencukupi!', 'error');
                    return false;
                }
            }
            
            if (cart[productId]) {
                cart[productId].quantity += 1;
            } else {
                cart[productId] = {
                    id: productId,
                    name: productName,
                    price: productPrice,
                    image: productImage,
                    quantity: 1,
                    stock: productStock
                };
            }
            
            localStorage.setItem('cart', JSON.stringify(cart));
            
            updateCartBadge();
            
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menambah...';
            button.style.pointerEvents = 'none';
            
            setTimeout(() => {
                window.location.href = button.href;
            }, 800);
            
            return true;
        }

        function getCartFromLocalStorage() {
            const cartJson = localStorage.getItem('cart');
            return cartJson ? JSON.parse(cartJson) : {};
        }

        function updateCartBadge() {
            const cart = getCartFromLocalStorage();
            const totalItems = Object.values(cart).reduce((total, item) => total + (item.quantity || 0), 0);
            
            let badge = document.getElementById('cartBadge');
            const cartLink = document.querySelector('.nav-links a[href="cart.php"]');
            
            if (totalItems > 0) {
                if (!badge) {
                    badge = document.createElement('span');
                    badge.id = 'cartBadge';
                    badge.className = 'cart-badge';
                    cartLink.appendChild(badge);
                }
                badge.textContent = totalItems;
            } else if (badge) {
                badge.remove();
            }
        }

        function showNotification(message, type = 'success') {
            const notification = document.createElement('div');
            notification.className = `flash-message flash-${type}`;
            notification.style.position = 'fixed';
            notification.style.top = '80px';
            notification.style.right = '20px';
            notification.style.zIndex = '9999';
            notification.style.width = '300px';
            notification.style.animation = 'fadeIn 0.5s';
            
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check' : 'exclamation'}-circle"></i>
                ${message}
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.animation = 'fadeIn 0.5s reverse';
                setTimeout(() => notification.remove(), 500);
            }, 3000);
        }

        document.addEventListener('DOMContentLoaded', function() {
            updateCartBadge();
            
            setTimeout(() => {
                const flashMessages = document.querySelectorAll('.flash-message');
                flashMessages.forEach(msg => {
                    msg.style.opacity = '0';
                    msg.style.transition = 'opacity 0.5s ease';
                    setTimeout(() => msg.remove(), 500);
                });
            }, 5000);
        });
    </script>
</body>
</html>