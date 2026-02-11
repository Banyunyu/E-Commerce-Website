<?php
// admin/index.php

require_once '../includes/database.php';
require_once '../includes/functions.php';

$db = $db->getConnection();

// Check if user is admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

// Get statistics for dashboard
$stats = [
    'total_products' => $db->query("SELECT COUNT(*) as total FROM products")->fetch_assoc()['total'],
    'total_orders' => $db->query("SELECT COUNT(*) as total FROM orders")->fetch_assoc()['total'],
    'total_users' => $db->query("SELECT COUNT(*) as total FROM users")->fetch_assoc()['total'],
    'total_revenue' => $db->query("SELECT SUM(total_amount) as total FROM orders WHERE payment_status = 'paid'")->fetch_assoc()['total'] ?? 0,
    'pending_orders' => $db->query("SELECT COUNT(*) as total FROM orders WHERE status = 'pending'")->fetch_assoc()['total'],
    'low_stock' => $db->query("SELECT COUNT(*) as total FROM products WHERE stock < 10")->fetch_assoc()['total']
];

// Get recent orders
$recent_orders = $db->query("
    SELECT o.*, u.full_name, u.email 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC 
    LIMIT 5
");

// Get recent products
$recent_products = $db->query("
    SELECT p.*, b.name as brand_name 
    FROM products p 
    JOIN brands b ON p.brand_id = b.id 
    ORDER BY p.created_at DESC 
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo SITE_NAME; ?></title>
    <style>
        body { 
            font-family: 'Poppins', sans-serif; 
            margin: 0; 
            background: #f8f9fa; 
        }
        .admin-container { 
            display: flex; 
            min-height: 100vh; 
        }
        .sidebar { 
            width: 250px; 
            background: #2c3e50; 
            color: white; 
            padding: 20px 0; 
        }
        .sidebar-header { 
            padding: 0 20px 20px; 
            border-bottom: 1px solid #34495e; 
        }
        .sidebar-menu { 
            list-style: none; 
            padding: 0; 
        }
        .sidebar-menu li { 
            margin: 5px 0; 
        }
        .sidebar-menu a { 
            display: block; 
            padding: 12px 20px; 
            color: white; 
            text-decoration: none; 
            transition: background 0.3s; 
        }
        .sidebar-menu a:hover, 
        .sidebar-menu a.active { 
            background: #34495e; 
        }
        .main-content { 
            flex: 1; 
            padding: 20px; 
        }
        .stats-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); 
            gap: 20px; 
            margin: 20px 0; 
        }
        .stat-card { 
            background: white; 
            padding: 20px; 
            border-radius: 10px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.1); 
        }
        .stat-value { 
            font-size: 32px; 
            font-weight: bold; 
            margin: 10px 0; 
        }
        .table { 
            width: 100%; 
            background: white; 
            border-radius: 10px; 
            overflow: hidden; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.1); 
            margin: 20px 0; 
        }
        .table th, 
        .table td { 
            padding: 15px; 
            text-align: left; 
            border-bottom: 1px solid #eee; 
        }
        .table th { 
            background: #f8f9fa; 
            font-weight: 600; 
        }
        .badge { 
            padding: 5px 10px; 
            border-radius: 3px; 
            font-size: 12px; 
            font-weight: 500; 
        }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        .badge-info { background: #d1ecf1; color: #0c5460; }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>TechMobile Admin</h2>
                <p>Welcome, <?php echo $_SESSION['user_name']; ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="index.php" class="active">📊 Dashboard</a></li>
                <li><a href="products.php">📱 Products</a></li>
                <li><a href="orders.php">📦 Orders</a></li>
                <li><a href="users.php">👥 Users</a></li>
                <li><a href="categories.php">🏷️ Categories</a></li>
                <li><a href="brands.php">🏭 Brands</a></li>
                <li><a href="reports.php">📈 Reports</a></li>
                <li><a href="settings.php">⚙️ Settings</a></li>
                <li><a href="../logout.php">🚪 Logout</a></li>
            </ul>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <h1>Dashboard Overview</h1>
            
            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div>Total Products</div>
                    <div class="stat-value"><?php echo $stats['total_products']; ?></div>
                    <a href="products.php">View All →</a>
                </div>
                <div class="stat-card">
                    <div>Total Orders</div>
                    <div class="stat-value"><?php echo $stats['total_orders']; ?></div>
                    <a href="orders.php">View All →</a>
                </div>
                <div class="stat-card">
                    <div>Total Users</div>
                    <div class="stat-value"><?php echo $stats['total_users']; ?></div>
                    <a href="users.php">View All →</a>
                </div>
                <div class="stat-card">
                    <div>Total Revenue</div>
                    <div class="stat-value">Rp <?php echo number_format($stats['total_revenue'], 0, ',', '.'); ?></div>
                    <a href="reports.php">View Reports →</a>
                </div>
                <div class="stat-card">
                    <div>Pending Orders</div>
                    <div class="stat-value"><?php echo $stats['pending_orders']; ?></div>
                    <a href="orders.php?status=pending">View Pending →</a>
                </div>
                <div class="stat-card">
                    <div>Low Stock</div>
                    <div class="stat-value"><?php echo $stats['low_stock']; ?></div>
                    <a href="products.php?stock=low">View Products →</a>
                </div>
            </div>
            
            <!-- Recent Orders -->
            <h2>Recent Orders</h2>
            <div class="table">
                <table style="width: 100%;">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($order = $recent_orders->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $order['order_number']; ?></td>
                            <td><?php echo $order['full_name']; ?><br><small><?php echo $order['email']; ?></small></td>
                            <td>Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></td>
                            <td>
                                <?php
                                $status_class = [
                                    'pending' => 'badge-warning',
                                    'processing' => 'badge-info',
                                    'shipped' => 'badge-info',
                                    'delivered' => 'badge-success',
                                    'cancelled' => 'badge-danger'
                                ];
                                ?>
                                <span class="badge <?php echo $status_class[$order['status']] ?? 'badge-warning'; ?>">
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('d/m/Y', strtotime($order['created_at'])); ?></td>
                            <td><a href="order-detail.php?id=<?php echo $order['id']; ?>">View</a></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Recent Products -->
            <h2>Recent Products</h2>
            <div class="table">
                <table style="width: 100%;">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Brand</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($product = $recent_products->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $product['name']; ?></td>
                            <td><?php echo $product['brand_name']; ?></td>
                            <td>Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></td>
                            <td><?php echo $product['stock']; ?></td>
                            <td>
                                <?php if($product['stock'] > 10): ?>
                                    <span class="badge badge-success">In Stock</span>
                                <?php elseif($product['stock'] > 0): ?>
                                    <span class="badge badge-warning">Low Stock</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Out of Stock</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="product-edit.php?id=<?php echo $product['id']; ?>">Edit</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>