<?php
require_once 'config.php';
$db = $GLOBALS['db'];

$brands = $db->query("
    SELECT b.*, COUNT(p.id) as product_count
    FROM brands b
    LEFT JOIN products p ON b.id = p.brand_id
    GROUP BY b.id
    ORDER BY b.name
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Brands - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); min-height: 100vh; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        
        /* HEADER */
        .header { background: white; box-shadow: 0 2px 20px rgba(0,0,0,0.1); position: sticky; top: 0; z-index: 1000; }
        .navbar { display: flex; justify-content: space-between; align-items: center; padding: 15px 0; }
        .logo a { color: #3498db; text-decoration: none; font-size: 26px; font-weight: bold; letter-spacing: -0.5px; }
        .nav-links a { color: #555; margin-left: 25px; text-decoration: none; font-weight: 500; font-size: 16px; transition: color 0.3s ease; }
        .nav-links a:hover { color: #3498db; }
        
        /* PAGE HEADER */
        .page-header { text-align: center; padding: 80px 0 40px; }
        .page-header h1 { font-size: 48px; color: #2c3e50; margin-bottom: 15px; background: linear-gradient(135deg, #3498db 0%, #2c3e50 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .page-header p { font-size: 18px; color: #7f8c8d; max-width: 600px; margin: 0 auto; line-height: 1.6; }
        
        /* BRANDS GRID */
        .brands-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); 
            gap: 25px; 
            margin: 40px 0 80px;
        }
        
        /* BRAND CARD */
        .brand-card { 
            background: white; 
            border-radius: 16px; 
            padding: 30px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(52, 152, 219, 0.1);
        }
        .brand-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        .brand-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, #3498db, #2c3e50);
        }
        
        /* BRAND HEADER */
        .brand-header { 
            display: flex; 
            align-items: center; 
            gap: 20px; 
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f8f9fa;
        }
        .brand-logo { 
            width: 70px; 
            height: 70px; 
            border-radius: 14px; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-size: 28px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            background: white;
            padding: 5px;
            flex-shrink: 0;
        }
        .brand-logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 8px;
        }
        .brand-name { 
            font-size: 24px; 
            color: #2c3e50; 
            margin: 0 0 5px; 
            font-weight: 700;
        }
        .brand-desc { 
            margin: 0; 
            color: #7f8c8d; 
            font-size: 14px;
            line-height: 1.5;
        }
        
        /* BRAND STATS */
        .brand-stats { 
            display: grid; 
            grid-template-columns: repeat(2, 1fr); 
            gap: 15px; 
            margin: 25px 0 30px;
        }
        .stat-item { 
            text-align: center; 
            padding: 20px 15px; 
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); 
            border-radius: 12px;
            transition: all 0.3s ease;
            border: 1px solid #eee;
        }
        .stat-item:hover {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            transform: scale(1.05);
        }
        .stat-number { 
            font-size: 28px; 
            font-weight: 800; 
            color: #3498db; 
            margin-bottom: 5px;
        }
        .stat-label { 
            font-size: 13px; 
            color: #7f8c8d; 
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }
        
        /* VIEW BUTTON */
        .view-btn { 
            display: flex; 
            align-items: center; 
            justify-content: center;
            gap: 10px;
            background: linear-gradient(135deg, #3498db 0%, #2c3e50 100%); 
            color: white; 
            padding: 14px; 
            border-radius: 10px; 
            text-decoration: none; 
            font-weight: 600;
            font-size: 16px;
            transition: all 0.3s ease;
            border: none;
            width: 100%;
            cursor: pointer;
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
        }
        .view-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(52, 152, 219, 0.4);
            color: white;
        }
        
        /* BRAND SPECIFIC COLORS */
        .brand-infinix .view-btn { background: linear-gradient(135deg, #3d6eff 0%, #1a56db 100%); }
        .brand-iphone .view-btn { background: linear-gradient(135deg, #000 0%, #333 100%); }
        .brand-oppo .view-btn { background: linear-gradient(135deg, #008c3a 0%, #006628 100%); }
        .brand-realme .view-btn { background: linear-gradient(135deg, #ff5a1f 0%, #e04400 100%); }
        .brand-samsung .view-btn { background: linear-gradient(135deg, #1428a0 0%, #0d1b6a 100%); }
        .brand-vivo .view-btn { background: linear-gradient(135deg, #5c2d91 0%, #3d1d5e 100%); }
        .brand-xiaomi .view-btn { background: linear-gradient(135deg, #ff6900 0%, #cc5500 100%); }
        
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
            .page-header { padding: 60px 0 30px; }
            .page-header h1 { font-size: 36px; }
            .brands-grid { grid-template-columns: 1fr; }
            .brand-logo { width: 60px; height: 60px; }
            .brand-name { font-size: 22px; }
        }
        
        @media (max-width: 480px) {
            .page-header h1 { font-size: 32px; }
            .page-header p { font-size: 16px; padding: 0 15px; }
            .brand-card { padding: 20px; }
            .brand-stats { grid-template-columns: 1fr; }
            .brand-header { flex-direction: column; text-align: center; }
            .brand-logo { width: 80px; height: 80px; }
        }
        
        /* ANIMATIONS */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .brand-card {
            animation: fadeInUp 0.6s ease forwards;
            opacity: 0;
        }
        
        .brand-card:nth-child(1) { animation-delay: 0.1s; }
        .brand-card:nth-child(2) { animation-delay: 0.2s; }
        .brand-card:nth-child(3) { animation-delay: 0.3s; }
        .brand-card:nth-child(4) { animation-delay: 0.4s; }
        .brand-card:nth-child(5) { animation-delay: 0.5s; }
        .brand-card:nth-child(6) { animation-delay: 0.6s; }
        .brand-card:nth-child(7) { animation-delay: 0.7s; }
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
                    <a href="index.php">
                        <i class="fas fa-home"></i> Home
                    </a>
                    <a href="shop.php">
                        <i class="fas fa-store"></i> Shop
                    </a>
                    <a href="brands.php" style="color: #3498db; font-weight: 600;">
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

    <!-- PAGE HEADER -->
    <section class="page-header">
        <div class="container">
            <h1>🏆 Brand Smartphone Terbaik</h1>
            <p>Temukan smartphone impian dari brand-brand ternama dengan kualitas terjamin dan harga terbaik.</p>
        </div>
    </section>

    <!-- BRANDS GRID -->
    <div class="container">
        <div class="brands-grid">
            <?php 
            $counter = 0;
            while($brand = $brands->fetch_assoc()): 
                $counter++;
                $brand_lower = strtolower($brand['name']);
                $brand_class = 'brand-' . $brand_lower;
                
                // Brand descriptions
                $brand_descriptions = [
                    'infinix' => 'Smartphone muda & stylish dengan performa gaming',
                    'iphone' => 'Desain premium & performa optimal iOS',
                    'oppo' => 'Camera phone dengan inovasi fotografi terdepan',
                    'realme' => 'Dare to Leap, smartphone performa tinggi',
                    'samsung' => 'Inovasi teknologi terdepan Galaxy Series',
                    'vivo' => 'Smartphone dengan teknologi terkini & stylish',
                    'xiaomi' => 'Value for money dengan spesifikasi tinggi'
                ];
                
                $description = $brand_descriptions[$brand_lower] ?? $brand['description'];
                
                // Logo paths
                $logo_paths = [
                    'infinix' => 'assets/images/brands/infinix_logo.jpg',
                    'iphone' => 'assets/images/brands/iphone_logo.jpg',
                    'oppo' => 'assets/images/brands/oppo.logo.png',
                    'realme' => 'assets/images/brands/realme.logo.png',
                    'samsung' => 'assets/images/brands/samsung_logo.png',
                    'vivo' => 'assets/images/brands/vivo_logo.jpeg',
                    'xiaomi' => 'assets/images/brands/xiaomi_logo.jpg' // Fallback jika ada
                ];
                
                $logo_path = $logo_paths[$brand_lower] ?? 'assets/images/brands/default.png';
                
                // Check if file exists, if not use fallback
                if (!file_exists($logo_path)) {
                    $logo_path = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100"><rect width="100" height="100" fill="#f8f9fa" rx="10"/><text x="50" y="55" font-size="30" text-anchor="middle" fill="#3498db">📱</text></svg>');
                    $is_svg = true;
                } else {
                    $is_svg = false;
                }
            ?>
            <div class="brand-card <?php echo $brand_class; ?>">
                <div class="brand-header">
                    <div class="brand-logo">
                        <?php if($is_svg): ?>
                            <img src="<?php echo $logo_path; ?>" alt="<?php echo $brand['name']; ?> Logo">
                        <?php else: ?>
                            <img src="<?php echo $logo_path; ?>" alt="<?php echo $brand['name']; ?> Logo" 
                                 onerror="this.onerror=null; this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgdmlld0JveD0iMCAwIDEwMCAxMDAiPjxyZWN0IHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIiBmaWxsPSIjZjhmOWZhIiByeD0iMTAiLz48dGV4dCB4PSI1MCIgeT0iNTUiIGZvbnQtc2l6ZT0iMzAiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGZpbGw9IiMzNDk4ZGIiPuKdpDwvdGV4dD48L3N2Zz4=';">
                        <?php endif; ?>
                    </div>
                    <div>
                        <h2 class="brand-name"><?php echo $brand['name']; ?></h2>
                        <p class="brand-desc"><?php echo $description; ?></p>
                    </div>
                </div>
                
                <div class="brand-stats">
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $brand['product_count']; ?></div>
                        <div class="stat-label">PRODUK TERSEDIA</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">✓</div>
                        <div class="stat-label">GARANSI RESMI</div>
                    </div>
                </div>
                
                <a href="shop.php?brand=<?php echo $brand['id']; ?>" class="view-btn">
                    <i class="fas fa-eye"></i> Lihat <?php echo $brand['product_count']; ?> Produk
                </a>
            </div>
            <?php endwhile; ?>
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
        // Add hover effect to brand cards
        document.addEventListener('DOMContentLoaded', function() {
            const brandCards = document.querySelectorAll('.brand-card');
            
            brandCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.zIndex = '10';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.zIndex = '1';
                });
            });
            
            // Animate stats on hover
            const statItems = document.querySelectorAll('.stat-item');
            statItems.forEach(item => {
                item.addEventListener('mouseenter', function() {
                    this.style.transform = 'scale(1.05)';
                });
                
                item.addEventListener('mouseleave', function() {
                    this.style.transform = 'scale(1)';
                });
            });
            
            // Handle logo image errors
            const brandLogos = document.querySelectorAll('.brand-logo img');
            brandLogos.forEach(logo => {
                logo.onerror = function() {
                    this.src = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgdmlld0JveD0iMCAwIDEwMCAxMDAiPjxyZWN0IHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIiBmaWxsPSIjZjhmOWZhIiByeD0iMTAiLz48dGV4dCB4PSI1MCIgeT0iNTUiIGZvbnQtc2l6ZT0iMzAiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGZpbGw9IiMzNDk4ZGIiPuKdpDwvdGV4dD48L3N2Zz4=';
                };
            });
        });
    </script>
</body>
</html>