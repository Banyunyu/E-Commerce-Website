<?php
// index.php di root folder
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Redirect to login
    header('Location: login.php');
    exit();
}

// User is logged in, continue with homepage
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f8f9fa; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        
        /* HEADER */
        .header { background: white; box-shadow: 0 2px 10px rgba(0,0,0,0.1); position: sticky; top: 0; z-index: 1000; }
        .navbar { display: flex; justify-content: space-between; align-items: center; padding: 15px 0; }
        .logo a { color: #3498db; text-decoration: none; font-size: 24px; font-weight: bold; }
        .nav-links a { color: #555; margin-left: 20px; text-decoration: none; font-weight: 500; }
        .nav-links a:hover { color: #3498db; }
        
        /* HERO SECTION */
        .hero { 
            background: linear-gradient(135deg, #3498db 0%, #2c3e50 100%); 
            color: white; 
            padding: 100px 0; 
            text-align: center;
            margin-bottom: 60px;
            border-radius: 0 0 20px 20px;
        }
        .hero h1 { font-size: 48px; margin-bottom: 20px; }
        .hero p { font-size: 20px; margin-bottom: 30px; opacity: 0.9; max-width: 600px; margin-left: auto; margin-right: auto; }
        .hero-btns { display: flex; gap: 15px; justify-content: center; }
        .btn-primary { 
            background: white; 
            color: #3498db; 
            padding: 15px 30px; 
            border-radius: 8px; 
            text-decoration: none; 
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-primary:hover { background: #f8f9fa; transform: translateY(-3px); }
        .btn-secondary { 
            background: transparent; 
            color: white; 
            padding: 15px 30px; 
            border-radius: 8px; 
            text-decoration: none; 
            font-weight: 600;
            border: 2px solid white;
            transition: all 0.3s ease;
        }
        .btn-secondary:hover { background: rgba(255,255,255,0.1); transform: translateY(-3px); }
        
        /* FEATURED PRODUCTS */
        .section-title { 
            text-align: center; 
            margin: 60px 0 40px; 
            color: #2c3e50; 
            font-size: 36px;
        }
        .products-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); 
            gap: 25px; 
            margin: 30px 0;
        }
        .product-card { 
            background: white; 
            border-radius: 12px; 
            overflow: hidden; 
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .product-img { 
            height: 200px; 
            background: #f8f9fa; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            overflow: hidden;
        }
        .product-img img { max-width: 80%; max-height: 80%; object-fit: contain; }
        .product-info { padding: 20px; }
        .product-name { font-size: 18px; margin: 10px 0; color: #2c3e50; }
        .product-price { color: #e74c3c; font-size: 20px; font-weight: bold; }
        .btn-view { 
            display: block; 
            background: #3498db; 
            color: white; 
            text-align: center; 
            padding: 12px; 
            border-radius: 8px; 
            text-decoration: none; 
            margin-top: 15px;
            transition: background 0.3s ease;
        }
        .btn-view:hover { background: #2980b9; }
        
        /* FEATURES */
        .features { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); 
            gap: 30px; 
            margin: 80px 0;
        }
        .feature-card { 
            background: white; 
            padding: 30px; 
            border-radius: 12px; 
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        .feature-icon { 
            font-size: 40px; 
            color: #3498db; 
            margin-bottom: 20px;
        }
        .feature-card h3 { color: #2c3e50; margin-bottom: 15px; }
        .feature-card p { color: #7f8c8d; }
        
                /* FOOTER */
        .footer { 
            background: linear-gradient(135deg, #2c3e50 0%, #1a2530 100%); 
            color: white; 
            padding: 60px 0 30px; 
            margin-top: 60px; 
            border-top-left-radius: 30px;
            border-top-right-radius: 30px;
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
            font-size: 20px;
            font-weight: 600;
        }
        .footer-col p { 
            color: #bdc3c7; 
            line-height: 1.6;
            margin-bottom: 15px;
        }
        .footer-col a { 
            color: #ecf0f1; 
            text-decoration: none; 
            opacity: 0.9; 
            transition: opacity 0.3s ease;
            display: block;
            margin-bottom: 10px;
        }
        .footer-col a:hover { 
            opacity: 1; 
            color: #3498db;
        }
        .footer-bottom { 
            text-align: center; 
            padding-top: 30px; 
            border-top: 1px solid rgba(255,255,255,0.1); 
            color: #95a5a6;
            font-size: 14px;
        }
        
        /* RESPONSIVE */
        @media (max-width: 768px) {
            .navbar { flex-direction: column; gap: 20px; }
            .nav-links { display: flex; flex-wrap: wrap; justify-content: center; gap: 15px; }
            .nav-links a { margin: 0; }
            .hero { padding: 80px 0; }
            .hero h1 { font-size: 36px; }
            .hero-btns { flex-direction: column; align-items: center; }
            .products-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 480px) {
            .hero h1 { font-size: 32px; }
            .products-grid { grid-template-columns: 1fr; }
            .section-title { font-size: 28px; }
        }
    </style>
</head>
<body>
<!-- HEADER -->
<header class="header">
    <div class="container">
        <nav class="navbar">
            <div class="logo">
                <a href="index.php" style="display: flex; align-items: center; gap: 10px; text-decoration: none;">
                    <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #3498db 0%, #2c3e50 100%); border-radius: 10px; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 10px rgba(52, 152, 219, 0.3);">
                        <i class="fas fa-mobile-alt" style="color: white; font-size: 20px;"></i>
                    </div>
                    <span style="color: #2c3e50; font-size: 24px; font-weight: bold;"><?php echo SITE_NAME; ?></span>
                </a>
            </div>
            <div class="nav-links">
                <a href="index.php" style="color: #3498db; font-weight: 600;">
                    <i class="fas fa-home"></i> Home
                </a>
                <a href="shop.php">
                    <i class="fas fa-store"></i> Shop
                </a>
                <a href="brands.php">
                    <i class="fas fa-tags"></i> Brands
                </a>
                <a href="cart.php">
                    <i class="fas fa-shopping-cart"></i> Cart
                </a>
                <?php if(isset($_SESSION['user_id'])): ?>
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

    <!-- HERO SECTION -->
    <section class="hero">
        <div class="container">
            <h1>Temukan Smartphone Impianmu</h1>
            <p>Belanja smartphone terbaru dari brand ternama dengan harga terbaik dan garansi resmi 1 tahun.</p>
            <div class="hero-btns">
                <a href="shop.php" class="btn-primary">
                    <i class="fas fa-shopping-cart"></i> Belanja Sekarang
                </a>
                <a href="brands.php" class="btn-secondary">
                    <i class="fas fa-tags"></i> Lihat Semua Brand
                </a>
            </div>
        </div>
    </section>

    <!-- FEATURED PRODUCTS -->
    <div class="container">
        <h2 class="section-title">🔥 Produk Terbaru</h2>
        
        <?php
        // GET 6 LATEST PRODUCTS
        $db = $GLOBALS['db'];
        $products = $db->query("
            SELECT p.*, b.name as brand_name 
            FROM products p 
            JOIN brands b ON p.brand_id = b.id 
            ORDER BY p.id DESC 
            LIMIT 6
        ");
        
        if($products->num_rows > 0):
        ?>
        <div class="products-grid">
            <?php while($product = $products->fetch_assoc()): ?>
            <div class="product-card">
                <div class="product-img">
                    <?php
                    $imageName = strtolower(str_replace(' ', '', $product['name'])) . '.png';
                    $imagePath = 'assets/images/products/' . $imageName;
                    if (!file_exists($imagePath)) {
                        $imagePath = 'assets/images/products/default.png';
                        if (!file_exists($imagePath)) {
                            $imagePath = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgZmlsbD0iI2Y4ZjlmYSIvPjxwYXRoIGQ9Ik02MCA4MGg4MHY0MEg2MHptMCA2MGg4MHY0MEg2MHptODAtMjBoNDB2NDBIMTQwem0wIDYwaDQwdjQwSDE0MHpNNjAgMTQwaDQwdjQwSDYweiIgZmlsbD0iIzM0OThkYiIgb3BhY2l0eT0iMC4yIi8+PC9zdmc+';
                        }
                    }
                    ?>
                    <img src="<?php echo $imagePath; ?>" alt="<?php echo $product['name']; ?>">
                </div>
                <div class="product-info">
                    <div style="color: #7f8c8d; font-size: 14px;"><?php echo $product['brand_name']; ?></div>
                    <div class="product-name"><?php echo $product['name']; ?></div>
                    <div class="product-price"><?php echo formatPrice($product['price']); ?></div>
                    <a href="product.php?id=<?php echo $product['id']; ?>" class="btn-view">
                        <i class="fas fa-eye"></i> Lihat Detail
                    </a>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php else: ?>
        <div style="text-align: center; padding: 40px; background: white; border-radius: 10px;">
            <p style="color: #7f8c8d;">Belum ada produk tersedia.</p>
        </div>
        <?php endif; ?>
        
        <div style="text-align: center; margin: 40px 0;">
            <a href="shop.php" class="btn-view" style="width: 200px; margin: 0 auto;">
                <i class="fas fa-store"></i> Lihat Semua Produk
            </a>
        </div>
    </div>

    <!-- FEATURES -->
    <div class="container">
        <div class="features">
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h3>Garansi Resmi</h3>
                <p>Semua produk original dengan garansi resmi 1 tahun dari brand.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-shipping-fast"></i>
                </div>
                <h3>Gratis Ongkir</h3>
                <p>Gratis ongkos kirim untuk pembelian di atas Rp 2.000.000.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-headset"></i>
                </div>
                <h3>Bantuan 24/7</h3>
                <p>Customer service siap membantu kapan saja.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-undo"></i>
                </div>
                <h3>14 Hari Retur</h3>
                <p>Garansi retur 14 hari jika barang cacat atau tidak sesuai.</p>
            </div>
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
        // Simple animation for product cards
        document.addEventListener('DOMContentLoaded', function() {
            const productCards = document.querySelectorAll('.product-card');
            productCards.forEach((card, index) => {
                card.style.animationDelay = (index * 0.1) + 's';
            });
        });
    </script>
</body>
</html>