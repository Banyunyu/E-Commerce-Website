<?php
require_once 'config.php';
$db = $GLOBALS['db'];

echo "<h1>🔄 RESET DATABASE PRODUK</h1>";

// HAPUS SEMUA PRODUK
$db->query("DELETE FROM products");
echo "<p>✅ Semua produk dihapus</p>";

// RESET AUTO INCREMENT
$db->query("ALTER TABLE products AUTO_INCREMENT = 1");
echo "<p>✅ Auto increment direset</p>";

// DATA BARU YANG BENAR
$products_data = [
    // iPhone (brand_id = 1)
    [1, 'iPhone 15 Pro Max', 'iPhone 15 Pro Max 256GB, Dynamic Island, A17 Pro', 22999000, 21999000, 50],
    [1, 'iPhone 15 Pro', 'iPhone 15 Pro 256GB, Titanium Design, A17 Pro', 19999000, 18999000, 65],
    [1, 'iPhone 15 Plus', 'iPhone 15 Plus 256GB, Kamera 48MP', 16999000, 15999000, 45],
    [1, 'iPhone 15', 'iPhone 15 256GB, Dynamic Island', 14999000, 13999000, 70],
    [1, 'iPhone 14 Plus', 'iPhone 14 Plus 256GB', 12999000, 11999000, 40],
    [1, 'iPhone 14', 'iPhone 14 256GB', 11999000, 10999000, 55],
    [1, 'iPhone 13', 'iPhone 13 256GB', 9999000, 8999000, 60],
    [1, 'iPhone SE (2022)', 'iPhone SE 2022 128GB, Touch ID', 6999000, 6499000, 75],
    [1, 'iPhone 12', 'iPhone 12 128GB', 8999000, 7999000, 30],
    [1, 'iPhone 11', 'iPhone 11 128GB', 7999000, 6999000, 25],
    
    // Samsung (brand_id = 2)
    [2, 'Samsung Galaxy S24 Ultra', 'Samsung Galaxy S24 Ultra 512GB, S Pen, Kamera 200MP', 22999000, 21999000, 40],
    [2, 'Samsung Galaxy S24+', 'Samsung Galaxy S24+ 256GB, Snapdragon 8 Gen 3', 17999000, 16999000, 55],
    [2, 'Samsung Galaxy S24', 'Samsung Galaxy S24 256GB, Compact Flagship', 14999000, 13999000, 60],
    [2, 'Samsung Galaxy Z Fold5', 'Samsung Galaxy Z Fold5 512GB, Foldable Phone', 29999000, 27999000, 25],
    [2, 'Samsung Galaxy Z Flip5', 'Samsung Galaxy Z Flip5 256GB, Compact Foldable', 15999000, 14999000, 35],
    [2, 'Samsung Galaxy A54', 'Samsung Galaxy A54 256GB, Mid-range King', 6999000, 6499000, 80],
    [2, 'Samsung Galaxy A34', 'Samsung Galaxy A34 128GB, Budget Performance', 4999000, 4499000, 90],
    
    // Xiaomi (brand_id = 3)
    [3, 'Xiaomi 14 Pro', 'Xiaomi 14 Pro 512GB, Snapdragon 8 Gen 3', 14999000, 13999000, 45],
    [3, 'Xiaomi 14', 'Xiaomi 14 256GB, Compact Flagship', 11999000, 10999000, 50],
    [3, 'Redmi Note 13 Pro+', 'Redmi Note 13 Pro+ 256GB, 120W Charging', 6999000, 6499000, 70],
    [3, 'Redmi Note 13 Pro', 'Redmi Note 13 Pro 128GB, Kamera 200MP', 4999000, 4499000, 85],
    
    // Oppo (brand_id = 4)
    [4, 'Oppo Find X7', 'Oppo Find X7 256GB, Flagship Camera', 14999000, 13999000, 40],
    [4, 'Oppo Reno 11 Pro', 'Oppo Reno 11 Pro 256GB, Portrait Expert', 9999000, 8999000, 55],
    [4, 'Oppo A98', 'Oppo A98 128GB, Long Battery', 4999000, 4499000, 80],
    
    // Vivo (brand_id = 5)
    [5, 'Vivo X100 Pro', 'Vivo X100 Pro 512GB, Zeiss Camera', 17999000, 16999000, 35],
    [5, 'Vivo V30 Pro', 'Vivo V30 Pro 256GB, Portrait Master', 9999000, 8999000, 60],
    [5, 'Vivo Y100', 'Vivo Y100 128GB, Stylish Design', 3999000, 3499000, 90],
    
    // Realme (brand_id = 6)
    [6, 'Realme GT5 Pro', 'Realme GT5 Pro 512GB, Snapdragon 8 Gen 3', 12999000, 11999000, 45],
    [6, 'Realme 11 Pro+', 'Realme 11 Pro+ 256GB, 200MP Camera', 6999000, 6499000, 65],
    [6, 'Realme C55', 'Realme C55 128GB, Best Budget', 2999000, 2699000, 100],
    
    // Infinix (brand_id = 7)
    [7, 'Infinix GT 20 Pro', 'Infinix GT 20 Pro 256GB, Gaming Phone', 6999000, 6499000, 55],
    [7, 'Infinix Note 40', 'Infinix Note 40 128GB, Fast Charging', 4999000, 4499000, 70],
    [7, 'Infinix Hot 40', 'Infinix Hot 40 128GB, Entry Level', 2999000, 2699000, 120]
];

// INSERT DATA BARU
$count = 0;
foreach($products_data as $product) {
    $sql = "INSERT INTO products (brand_id, name, description, price, discount_price, stock, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())";
    $stmt = $db->prepare($sql);
    $stmt->bind_param('issdii', $product[0], $product[1], $product[2], $product[3], $product[4], $product[5]);
    $stmt->execute();
    $count++;
}

echo "<p>✅ $count produk berhasil ditambahkan</p>";

// VERIFIKASI
echo "<h2>📊 Verifikasi Data:</h2>";
$result = $db->query("
    SELECT 
        b.name as brand,
        COUNT(p.id) as total,
        GROUP_CONCAT(p.name SEPARATOR '<br>') as products
    FROM products p
    JOIN brands b ON p.brand_id = b.id
    GROUP BY b.name
    ORDER BY b.name
");

while($row = $result->fetch_assoc()) {
    echo "<div style='margin: 20px 0; padding: 15px; background: #f8f9fa; border-radius: 8px;'>
            <h3>{$row['brand']} ({$row['total']} produk)</h3>
            <div style='margin-left: 20px;'>{$row['products']}</div>
          </div>";
}

echo "<hr>";
echo "<a href='index.php' style='display: inline-block; padding: 12px 24px; background: #3498db; color: white; text-decoration: none; border-radius: 5px;'>Lihat Homepage</a>";
echo "&nbsp;&nbsp;";
echo "<a href='shop.php' style='display: inline-block; padding: 12px 24px; background: #2ecc71; color: white; text-decoration: none; border-radius: 5px;'>Lihat Shop</a>";
?>