<?php
require_once 'config.php';
$db = $GLOBALS['db'];

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($product_id == 0) {
    redirect('shop.php', 'error', 'Produk tidak ditemukan');
}

$sql = "SELECT p.*, b.name as brand_name FROM products p 
        JOIN brands b ON p.brand_id = b.id 
        WHERE p.id = $product_id";
$result = $db->query($sql);

if ($result->num_rows == 0) {
    redirect('shop.php', 'error', 'Produk tidak ditemukan');
}

$product = $result->fetch_assoc();
$specs = json_decode($product['specifications'], true);
$discount = calculateDiscount($product['price'], $product['discount_price']);

// GET RELATED PRODUCTS
$related = $db->query("
    SELECT p.*, b.name as brand_name 
    FROM products p 
    JOIN brands b ON p.brand_id = b.id 
    WHERE p.brand_id = {$product['brand_id']} 
    AND p.id != {$product['id']} 
    ORDER BY RAND() 
    LIMIT 4
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $product['name']; ?> - <?php echo SITE_NAME; ?></title>
    <style>
        .product-container { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin: 40px 0; }
        .product-images { background: #f8f9fa; border-radius: 10px; padding: 40px; text-align: center; }
        .product-images i { font-size: 200px; color: #3498db; }
        .product-info { padding: 20px; }
        .product-title { font-size: 32px; margin-bottom: 10px; }
        .product-brand { color: #7f8c8d; font-size: 18px; margin-bottom: 20px; }
        .price-section { background: #f8f9fa; padding: 20px; border-radius: 10px; margin: 20px 0; }
        .current-price { font-size: 32px; color: #e74c3c; font-weight: bold; }
        .old-price { color: #95a5a6; text-decoration: line-through; margin-right: 15px; }
        .specs-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; margin: 20px 0; }
        .spec-item { background: #f8f9fa; padding: 15px; border-radius: 5px; }
        .spec-label { color: #7f8c8d; font-size: 14px; }
        .spec-value { font-weight: 500; }
        .quantity { display: flex; align-items: center; gap: 10px; margin: 20px 0; }
        .qty-btn { width: 40px; height: 40px; background: #3498db; color: white; border: none; border-radius: 5px; cursor: pointer; }
        .qty-input { width: 60px; height: 40px; text-align: center; border: 1px solid #ddd; border-radius: 5px; }
        .action-buttons { display: flex; gap: 15px; margin: 30px 0; }
        .btn-cart, .btn-buy { flex: 1; padding: 15px; border: none; border-radius: 5px; font-size: 16px; cursor: pointer; }
        .btn-cart { background: #3498db; color: white; }
        .btn-buy { background: #27ae60; color: white; }
        .related-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px; margin: 40px 0; }
    </style>
</head>
<body>
    <header class="header">
        <div class="container">
            <nav class="navbar">
                <div class="logo"><a href="index.php">📱 <?php echo SITE_NAME; ?></a></div>
                <div class="nav-links">
                    <a href="index.php">Home</a>
                    <a href="shop.php">Shop</a>
                    <a href="brands.php">Brands</a>
                    <a href="cart.php">Cart</a>
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <a href="logout.php">Logout</a>
                    <?php else: ?>
                        <a href="login.php">Login</a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>

    <?php showFlash(); ?>

    <div class="container">
        <!-- BREADCRUMB -->
        <div style="margin: 20px 0; font-size: 14px;">
            <a href="index.php" style="color: #3498db;">Home</a> / 
            <a href="shop.php" style="color: #3498db;">Shop</a> / 
            <a href="shop.php?brand=<?php echo $product['brand_id']; ?>" style="color: #3498db;"><?php echo $product['brand_name']; ?></a> / 
            <span style="color: #2c3e50;"><?php echo $product['name']; ?></span>
        </div>
        
        <div class="product-container">
            <!-- IMAGES -->
            <div class="product-images">
                <i class="fas fa-mobile-alt"></i>
                <div style="margin-top: 20px; color: #7f8c8d;"><?php echo $product['name']; ?></div>
            </div>
            
            <!-- INFO -->
            <div class="product-info">
                <h1 class="product-title"><?php echo $product['name']; ?></h1>
                <div class="product-brand"><?php echo $product['brand_name']; ?></div>
                
                <!-- PRICE -->
                <div class="price-section">
                    <?php if($discount > 0): ?>
                        <div style="margin-bottom: 10px;">
                            <span class="old-price"><?php echo formatPrice($product['price']); ?></span>
                            <span style="background: #e74c3c; color: white; padding: 5px 10px; border-radius: 3px;">-<?php echo $discount; ?>%</span>
                        </div>
                    <?php endif; ?>
                    <div class="current-price"><?php echo formatPrice($product['discount_price'] ?: $product['price']); ?></div>
                </div>
                
                <!-- STOCK -->
                <div style="margin: 20px 0; padding: 10px; background: <?php echo $product['stock'] > 0 ? '#d4edda' : '#f8d7da'; ?>; 
                     color: <?php echo $product['stock'] > 0 ? '#155724' : '#721c24'; ?>; border-radius: 5px;">
                    <?php if($product['stock'] > 0): ?>
                        ✅ Tersedia (<?php echo $product['stock']; ?> unit)
                    <?php else: ?>
                        ❌ Stok Habis
                    <?php endif; ?>
                </div>
                
                <!-- SPECS -->
                <h3>📋 Spesifikasi</h3>
                <div class="specs-grid">
                    <?php if($specs): ?>
                        <?php foreach($specs as $key => $value): ?>
                        <div class="spec-item">
                            <div class="spec-label"><?php echo ucfirst(str_replace('_', ' ', $key)); ?></div>
                            <div class="spec-value"><?php echo htmlspecialchars($value); ?></div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>Spesifikasi tidak tersedia</p>
                    <?php endif; ?>
                </div>
                
                <!-- DESCRIPTION -->
                <h3 style="margin-top: 30px;">📝 Deskripsi</h3>
                <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                
                <!-- QUANTITY -->
                <div class="quantity">
                    <label style="font-weight: 500;">Jumlah:</label>
                    <button class="qty-btn" onclick="changeQty(-1)">-</button>
                    <input type="number" id="quantity" class="qty-input" value="1" min="1" max="<?php echo $product['stock']; ?>">
                    <button class="qty-btn" onclick="changeQty(1)">+</button>
                </div>
                
                <!-- ACTIONS -->
                <div class="action-buttons">
                    <button class="btn-cart" onclick="addToCart()">
                        <i class="fas fa-cart-plus"></i> Tambah ke Keranjang
                    </button>
                    <button class="btn-buy" onclick="buyNow()">
                        <i class="fas fa-bolt"></i> Beli Sekarang
                    </button>
                </div>
            </div>
        </div>
        
        <!-- RELATED PRODUCTS -->
        <?php if($related->num_rows > 0): ?>
        <div>
            <h2 style="text-align: center; margin: 60px 0 30px;">📱 Produk Terkait</h2>
            <div class="related-grid">
                <?php while($item = $related->fetch_assoc()): 
                    $item_discount = calculateDiscount($item['price'], $item['discount_price']);
                ?>
                <div class="product-card">
                    <div class="product-img">
                        <i class="fas fa-mobile-alt"></i>
                    </div>
                    <div class="product-info">
                        <div class="product-brand"><?php echo $item['brand_name']; ?></div>
                        <div class="product-name"><?php echo $item['name']; ?></div>
                        <div class="product-price">
                            <?php if($item['discount_price']): ?>
                                <span class="current-price"><?php echo formatPrice($item['discount_price']); ?></span>
                            <?php else: ?>
                                <span class="current-price"><?php echo formatPrice($item['price']); ?></span>
                            <?php endif; ?>
                        </div>
                        <a href="product.php?id=<?php echo $item['id']; ?>" class="btn-view">Lihat Detail</a>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <h3><?php echo SITE_NAME; ?></h3>
                    <p>Toko smartphone terlengkap.</p>
                </div>
            </div>
        </div>
    </footer>
    
    <script>
    let qty = 1;
    
    function changeQty(change) {
        const max = <?php echo $product['stock']; ?>;
        qty += change;
        if (qty < 1) qty = 1;
        if (qty > max) qty = max;
        document.getElementById('quantity').value = qty;
    }
    
    function addToCart() {
        alert('Produk ditambahkan ke keranjang!');
        // AJAX call to add to cart
    }
    
    function buyNow() {
        const productId = <?php echo $product['id']; ?>;
        window.location.href = `checkout.php?product_id=${productId}&quantity=${qty}`;
    }
    </script>
</body>
</html>