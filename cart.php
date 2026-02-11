<?php
session_start();
require_once 'config.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_url'] = 'cart.php';
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : null;
    
    switch ($action) {
        case 'update':
            if ($product_id && isset($_POST['quantity'])) {
                $quantity = (int)$_POST['quantity'];
                updateCartQuantity($product_id, $quantity);
            }
            break;
            
        case 'remove':
            if ($product_id) {
                removeFromCart($product_id);
            }
            break;
            
        case 'clear':
            clearCart();
            break;
            
        case 'checkout':
            // Tidak redirect ke halaman terpisah, tetap di cart.php
            break;
    }
    
    header('Location: cart.php');
    exit;
}

// Get cart items directly from database
$db = getDB();
$sql = "SELECT 
            c.id as cart_id,
            c.product_id,
            c.quantity,
            c.added_at,
            p.name as product_name,
            p.price,
            p.discount_price,
            p.stock,
            b.name as brand_name
        FROM cart c
        JOIN products p ON c.product_id = p.id
        LEFT JOIN brands b ON p.brand_id = b.id
        WHERE c.user_id = ?
        ORDER BY c.added_at DESC";

$stmt = $db->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$cart_items = [];
$subtotal = 0;
$total_items = 0;

while ($row = $result->fetch_assoc()) {
    $price = $row['discount_price'] > 0 ? $row['discount_price'] : $row['price'];
    $item_total = $price * $row['quantity'];
    
    $cart_items[] = [
        'cart_id' => $row['cart_id'],
        'product_id' => $row['product_id'],
        'product_name' => $row['product_name'],
        'price' => $price,
        'original_price' => $row['price'],
        'quantity' => $row['quantity'],
        'stock' => $row['stock'],
        'brand_name' => $row['brand_name'] ?? 'Brand',
        'added_at' => $row['added_at'],
        'item_total' => $item_total
    ];
    
    $subtotal += $item_total;
    $total_items += $row['quantity'];
}

// Calculate shipping
$shipping = $subtotal < 2000000 ? 25000 : 0;
$total = $subtotal + $shipping;

// Get cart count for badge
$cart_count = $total_items;

// Ambil data untuk modal checkout
function getUserData($user_id) {
    $db = getDB();
    $sql = "SELECT id, username, email, full_name, phone, address FROM users WHERE id = ?";
    $stmt = $db->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    if ($user && isset($user['full_name'])) {
        $user['name'] = $user['full_name'];
    }
    
    return $user;
}

function getAddressesByUserId($user_id) {
    $db = getDB();
    $sql = "SELECT * FROM addresses WHERE user_id = ?";
    $stmt = $db->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $addresses = [];
    while ($row = $result->fetch_assoc()) {
        $addresses[] = $row;
    }
    return $addresses;
}

function getPaymentMethods() {
    $db = getDB();
    $sql = "SELECT * FROM payment_methods WHERE is_active = 1";
    $result = $db->query($sql);
    $methods = [];
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $methods[] = $row;
        }
    } else {
        // Default payment methods
        $methods = [
            ['id' => 1, 'name' => 'Transfer Bank', 'type' => 'bank_transfer', 'description' => 'Transfer ke rekening BCA/Mandiri/BNI'],
            ['id' => 2, 'name' => 'E-Wallet', 'type' => 'ewallet', 'description' => 'Gopay / OVO / Dana / ShopeePay'],
            ['id' => 3, 'name' => 'QRIS', 'type' => 'qris', 'description' => 'Scan QR Code'],
            ['id' => 4, 'name' => 'Virtual Account', 'type' => 'va', 'description' => 'VA BCA/Mandiri/BNI'],
            ['id' => 5, 'name' => 'COD', 'type' => 'cod', 'description' => 'Bayar di Tempat']
        ];
    }
    return $methods;
}

$user = getUserData($user_id);
$addresses = getAddressesByUserId($user_id);
$payment_methods = getPaymentMethods();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* CSS yang sudah ada TETAP */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: #f8f9fa;
            color: #333;
            line-height: 1.5;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        /* Header Styles */
        .header {
            background: white;
            box-shadow: 0 2px 15px rgba(0,0,0,0.1);
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo a {
            text-decoration: none;
            color: #2c3e50;
            font-size: 24px;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 10px;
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
        
        .cart-badge {
            background: #e74c3c;
            color: white;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 12px;
            margin-left: 5px;
        }
        
        /* Page Header */
        .page-header {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            padding: 60px 0 40px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .page-header h1 {
            font-size: 36px;
            margin-bottom: 15px;
            font-weight: 700;
        }
        
        .page-header p {
            font-size: 16px;
            opacity: 0.9;
        }
        
        /* Cart Layout */
        .cart-container {
            display: flex;
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .cart-items {
            flex: 1;
        }
        
        .cart-summary {
            width: 320px;
            flex-shrink: 0;
        }
        
        /* Cart Header */
        .cart-header {
            background: white;
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 12px;
            border: 1px solid #eef1f6;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .cart-header h2 {
            color: #2c3e50;
            font-size: 16px;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: 600;
        }
        
        .item-count {
            background: #f1f8ff;
            color: #3498db;
            padding: 2px 8px;
            border-radius: 4px;
            font-weight: 600;
            font-size: 12px;
            margin-left: 8px;
        }
        
        /* CLEAR CART BUTTON */
        .clear-cart-btn {
            background: #f8f9fa;
            color: #e74c3c;
            border: 1px solid #ffeaea;
            padding: 6px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
            font-size: 13px;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .clear-cart-btn:hover {
            background: #e74c3c;
            color: white;
            border-color: #e74c3c;
        }
        
        /* Cart Items Card */
        .cart-item {
            background: white;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 12px;
            border: 1px solid #eef1f6;
        }
        
        .product-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
        }
        
        .product-brand {
            color: #3498db;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
        }
        
        .product-name {
            font-size: 15px;
            color: #2c3e50;
            font-weight: 600;
            line-height: 1.3;
        }
        
        /* Price Styles */
        .price-container {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
            flex-wrap: wrap;
        }
        
        .current-price {
            color: #e74c3c;
            font-size: 18px;
            font-weight: 700;
        }
        
        .original-price {
            color: #95a5a6;
            text-decoration: line-through;
            font-size: 14px;
            font-weight: 500;
        }
        
        .discount-badge {
            background: #ffeaea;
            color: #e74c3c;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: 600;
        }
        
        /* Quantity Controls */
        .quantity-section {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 12px;
        }
        
        .quantity-controls {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 8px;
        }
        
        .quantity-form {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .quantity-display {
            width: 36px;
            height: 36px;
            background: #f8f9fa;
            color: #2c3e50;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            font-weight: 600;
            border: 1px solid #e0e6ed;
        }
        
        .qty-btn {
            width: 36px;
            height: 36px;
            background: white;
            color: #3498db;
            border: 1px solid #dce7f3;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }
        
        .qty-btn:hover {
            background: #3498db;
            color: white;
            border-color: #3498db;
        }
        
        .qty-btn:disabled {
            background: #f8f9fa;
            color: #bdc3c7;
            border-color: #e0e6ed;
            cursor: not-allowed;
        }
        
        /* Stock Info */
        .stock-info {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .stock-in {
            background: #e8f6ef;
            color: #27ae60;
        }
        
        .stock-low {
            background: #fff3cd;
            color: #856404;
        }
        
        .stock-out {
            background: #fdedec;
            color: #e74c3c;
        }
        
        /* Item Subtotal */
        .item-subtotal {
            text-align: right;
        }
        
        .subtotal-label {
            font-size: 12px;
            color: #7f8c8d;
            margin-bottom: 2px;
        }
        
        .subtotal-amount {
            font-size: 16px;
            font-weight: 700;
            color: #e74c3c;
        }
        
        /* REMOVE BUTTON */
        .remove-btn {
            background: transparent;
            color: #95a5a6;
            border: 1px solid #e0e6ed;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
            font-size: 13px;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        
        .remove-btn:hover {
            background: #f8f9fa;
            color: #e74c3c;
            border-color: #e74c3c;
        }
        
        /* Cart Summary */
        .summary-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            border: 1px solid #eef1f6;
            position: sticky;
            top: 80px;
        }
        
        .summary-card h3 {
            color: #2c3e50;
            font-size: 16px;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid #eef1f6;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            color: #555;
            font-size: 14px;
            padding: 6px 0;
        }
        
        .summary-row.total {
            font-size: 18px;
            font-weight: 700;
            color: #2c3e50;
            margin-top: 16px;
            padding-top: 16px;
            border-top: 2px solid #eef1f6;
        }
        
        .free-shipping-box {
            background: #e8f6ef;
            color: #27ae60;
            padding: 12px;
            border-radius: 6px;
            margin: 16px 0;
            text-align: center;
            border: 1px solid #a3e4c1;
        }
        
        .free-shipping-box i {
            font-size: 16px;
            margin-bottom: 4px;
        }
        
        .free-shipping-text {
            font-size: 14px;
            font-weight: 600;
        }
        
        .shipping-info {
            color: #7f8c8d;
            font-size: 13px;
            text-align: center;
            margin: 12px 0;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 6px;
            border: 1px dashed #dce7f3;
        }
        
        /* CHECKOUT BUTTON */
        .checkout-btn-large {
            display: block;
            width: 100%;
            background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
            color: white;
            text-align: center;
            padding: 14px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 15px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            margin-top: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 4px 15px rgba(46, 204, 113, 0.3);
        }
        
        .checkout-btn-large:hover {
            background: linear-gradient(135deg, #27ae60 0%, #219653 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(46, 204, 113, 0.4);
        }
        
        .checkout-btn-large:disabled {
            background: #95a5a6;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .security-notice {
            text-align: center;
            color: #7f8c8d;
            font-size: 12px;
            margin-top: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        
        /* Empty Cart */
        .empty-cart {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 8px;
            border: 1px solid #eef1f6;
            margin: 20px 0;
        }
        
        .empty-cart-icon {
            font-size: 60px;
            margin-bottom: 20px;
            color: #dce7f3;
        }
        
        .empty-cart h3 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 20px;
            font-weight: 600;
        }
        
        .empty-cart p {
            color: #7f8c8d;
            margin-bottom: 30px;
            max-width: 400px;
            margin-left: auto;
            margin-right: auto;
            font-size: 14px;
            line-height: 1.5;
        }
        
        .shop-btn {
            display: inline-block;
            background: #2c3e50;
            color: white;
            padding: 10px 24px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.2s ease;
        }
        
        .shop-btn:hover {
            background: #3498db;
        }
        
        /* Continue Shopping */
        .continue-shopping {
            display: block;
            text-align: center;
            margin-top: 16px;
            color: #3498db;
            text-decoration: none;
            font-weight: 500;
            font-size: 14px;
            padding: 8px;
            border-radius: 4px;
            border: 1px solid #eef1f6;
            transition: all 0.2s ease;
        }
        
        .continue-shopping:hover {
            background: #f1f8ff;
            border-color: #3498db;
        }
        
        /* MODAL CHECKOUT STYLES */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 9999;
            justify-content: center;
            align-items: center;
            padding: 20px;
            animation: fadeIn 0.3s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .modal-checkout {
            background: white;
            border-radius: 15px;
            width: 100%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            animation: modalSlideUp 0.4s ease;
        }
        
        @keyframes modalSlideUp {
            from {
                opacity: 0;
                transform: translateY(30px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        
        .modal-header {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            padding: 20px;
            border-radius: 15px 15px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 1;
        }
        
        .modal-header h2 {
            margin: 0;
            font-size: 1.4rem;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
        }
        
        .close-modal {
            background: rgba(255,255,255,0.2);
            color: white;
            border: none;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            transition: all 0.3s;
        }
        
        .close-modal:hover {
            background: rgba(255,255,255,0.3);
            transform: rotate(90deg);
        }
        
        .modal-body {
            padding: 25px;
        }
        
        /* Order Summary in Modal */
        .modal-summary {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
            border: 1px solid #e0e6ed;
        }
        
        .modal-summary h3 {
            color: #2c3e50;
            font-size: 1.1rem;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e0e6ed;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .modal-summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 0.95rem;
            color: #555;
        }
        
        .modal-total-row {
            display: flex;
            justify-content: space-between;
            font-size: 1.2rem;
            font-weight: 700;
            color: #2c3e50;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 2px solid #e0e6ed;
        }
        
        .modal-total-amount {
            color: #e74c3c;
            font-weight: 800;
        }
        
        /* Form Styles untuk Modal */
        .form-group-modal {
            margin-bottom: 20px;
        }
        
        .form-group-modal label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
            font-size: 0.95rem;
        }
        
        .form-group-modal input[type="text"],
        .form-group-modal input[type="tel"],
        .form-group-modal input[type="email"],
        .form-group-modal textarea,
        .form-group-modal select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e6ed;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
            background: #f8f9fa;
            font-family: inherit;
        }
        
        .form-group-modal textarea {
            resize: vertical;
            min-height: 80px;
        }
        
        .form-group-modal input:focus,
        .form-group-modal textarea:focus,
        .form-group-modal select:focus {
            outline: none;
            border-color: #3498db;
            background: white;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }
        
        /* Address Section */
        .address-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid #e0e6ed;
        }
        
        .address-section h4 {
            color: #2c3e50;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 1rem;
        }
        
        .address-content {
            color: #555;
            font-size: 0.9rem;
            line-height: 1.5;
        }
        
        .address-content p {
            margin-bottom: 5px;
        }
        
        .btn-add-address {
            background: #3498db;
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            margin-top: 10px;
            cursor: pointer;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-add-address:hover {
            background: #2980b9;
        }
        
        /* Payment Methods in Modal */
        .payment-options-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin-top: 10px;
        }
        
        .payment-option-card {
            border: 2px solid #e0e6ed;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s ease;
            background: white;
        }
        
        .payment-option-card:hover {
            border-color: #3498db;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.1);
        }
        
        .payment-option-card.selected {
            border-color: #2ecc71;
            background: #f0f9f4;
        }
        
        .payment-icon-modal {
            font-size: 1.8rem;
            margin-bottom: 8px;
            color: #3498db;
        }
        
        .payment-name-modal {
            font-weight: 600;
            color: #2c3e50;
            font-size: 0.9rem;
        }
        
        .payment-desc-modal {
            font-size: 0.75rem;
            color: #7f8c8d;
            margin-top: 4px;
        }
        
        /* Voucher Section */
        .voucher-section-modal {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-top: 15px;
            border: 1px dashed #dce7f3;
        }
        
        .voucher-input-modal {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }
        
        .voucher-input-modal input {
            flex: 1;
            padding: 10px 15px;
            border: 2px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }
        
        .voucher-input-modal button {
            padding: 10px 20px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: background 0.3s;
        }
        
        .voucher-input-modal button:hover {
            background: #2980b9;
        }
        
        /* Action Buttons in Modal */
        .modal-actions {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }
        
        .modal-btn {
            flex: 1;
            padding: 14px;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .modal-btn-cancel {
            background: #f8f9fa;
            color: #e74c3c;
            border: 2px solid #f8f9fa;
        }
        
        .modal-btn-cancel:hover {
            background: #e74c3c;
            color: white;
        }
        
        .modal-btn-pay {
            background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(46, 204, 113, 0.3);
        }
        
        .modal-btn-pay:hover {
            background: linear-gradient(135deg, #27ae60 0%, #219653 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(46, 204, 113, 0.4);
        }
        
        .modal-btn-pay:disabled {
            background: #95a5a6;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        /* Security Notice */
        .security-notice-modal {
            text-align: center;
            margin-top: 20px;
            padding: 15px;
            background: #f0f9f4;
            border-radius: 8px;
            color: #27ae60;
            font-size: 0.85rem;
            border: 1px solid #a3e4c1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        /* SUCCESS MODAL STYLES */
        .success-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 10000;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .success-content {
            background: white;
            border-radius: 15px;
            padding: 40px 30px;
            text-align: center;
            max-width: 450px;
            width: 100%;
            animation: successScale 0.5s ease;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
        @keyframes successScale {
            0% {
                opacity: 0;
                transform: scale(0.8);
            }
            50% {
                opacity: 1;
                transform: scale(1.05);
            }
            100% {
                transform: scale(1);
            }
        }
        
        .success-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            position: relative;
            animation: successPulse 2s infinite;
        }
        
        @keyframes successPulse {
            0% {
                box-shadow: 0 0 0 0 rgba(46, 204, 113, 0.4);
            }
            70% {
                box-shadow: 0 0 0 20px rgba(46, 204, 113, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(46, 204, 113, 0);
            }
        }
        
        .success-icon i {
            color: white;
            font-size: 40px;
        }
        
        .success-content h3 {
            color: #2c3e50;
            font-size: 1.8rem;
            margin-bottom: 15px;
            font-weight: 700;
        }
        
        .success-content p {
            color: #7f8c8d;
            margin-bottom: 25px;
            line-height: 1.6;
        }
        
        .order-details {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin: 25px 0;
            text-align: left;
            border: 1px solid #e0e6ed;
        }
        
        .order-details h4 {
            color: #2c3e50;
            margin-bottom: 15px;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .order-detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 0.95rem;
        }
        
        .order-detail-row:last-child {
            margin-bottom: 0;
        }
        
        .success-actions {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }
        
        .success-btn {
            flex: 1;
            padding: 12px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .success-btn-primary {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
        }
        
        .success-btn-primary:hover {
            background: linear-gradient(135deg, #2980b9 0%, #2573a7 100%);
            transform: translateY(-2px);
        }
        
        .success-btn-secondary {
            background: #f8f9fa;
            color: #2c3e50;
            border: 2px solid #e0e6ed;
        }
        
        .success-btn-secondary:hover {
            background: #e9ecef;
            border-color: #3498db;
        }
        
        /* Confetti Animation */
        .confetti {
            position: fixed;
            width: 10px;
            height: 20px;
            background: #f00;
            top: -20px;
            z-index: 99999;
        }
        
        @keyframes confetti-fall {
            0% {
                transform: translateY(0) rotate(0deg);
                opacity: 1;
            }
            100% {
                transform: translateY(100vh) rotate(720deg);
                opacity: 0;
            }
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .cart-container {
                flex-direction: column;
            }
            
            .cart-summary {
                width: 100%;
                position: static;
            }
            
            .quantity-section {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .product-header {
                flex-direction: column;
                gap: 8px;
            }
            
            .item-subtotal {
                text-align: left;
            }
            
            .modal-checkout {
                max-width: 95%;
                max-height: 95vh;
            }
            
            .payment-options-grid {
                grid-template-columns: 1fr;
            }
            
            .modal-actions {
                flex-direction: column;
            }
            
            .success-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- HEADER -->
    <header class="header">
        <div class="container">
            <nav class="navbar">
                <div class="logo">
                    <a href="index.php">
                        <i class="fas fa-mobile-alt"></i>
                        <span class="logo-text">TechMobile Store</span>
                    </a>
                </div>
                <div class="nav-links">
                    <a href="index.php">
                        <i class="fas fa-home"></i> Home
                    </a>
                    <a href="shop.php">
                        <i class="fas fa-store"></i> Shop
                    </a>
                    <a href="brands.php">
                        <i class="fas fa-tags"></i> Brands
                    </a>
                    <a href="cart.php" style="color: #3498db; font-weight: 700;">
                        <i class="fas fa-shopping-cart"></i> Cart
                        <?php if($cart_count > 0): ?>
                            <span id="cart-badge" class="cart-badge"><?php echo $cart_count; ?></span>
                        <?php endif; ?>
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
            <div class="page-header-content">
                <h1>Keranjang Belanja</h1>
                <p>Review produk dan lanjutkan ke checkout</p>
            </div>
        </div>
    </section>

    <div class="container">
        <?php if(empty($cart_items)): ?>
            <!-- EMPTY CART -->
            <div class="empty-cart">
                <div class="empty-cart-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <h3>Keranjang Anda Kosong</h3>
                <p>Tambahkan beberapa produk favorit Anda dan mulailah berbelanja!</p>
                <a href="shop.php" class="shop-btn">
                    <i class="fas fa-store"></i> Mulai Belanja
                </a>
            </div>
        <?php else: ?>
            <!-- CART WITH ITEMS -->
            <div class="cart-container">
                <!-- CART ITEMS -->
                <div class="cart-items">
                    <div class="cart-header">
                        <div class="cart-header-left">
                            <h2><i class="fas fa-shopping-bag"></i> Produk Anda</h2>
                            <span class="item-count"><?php echo $total_items; ?> item</span>
                        </div>
                        <form method="POST" onsubmit="return confirm('Yakin ingin mengosongkan keranjang?')">
                            <input type="hidden" name="action" value="clear">
                            <button type="submit" class="clear-cart-btn">
                                <i class="fas fa-trash-alt"></i> Kosongkan
                            </button>
                        </form>
                    </div>
                    
                    <?php foreach($cart_items as $item): 
                        $has_discount = $item['price'] < $item['original_price'];
                        $discount_percent = $has_discount ? round((($item['original_price'] - $item['price']) / $item['original_price']) * 100) : 0;
                        
                        // Determine stock status
                        $stock_class = '';
                        $stock_icon = '';
                        $stock_text = '';
                        
                        if ($item['stock'] > 10) {
                            $stock_class = 'stock-in';
                            $stock_icon = 'fa-check-circle';
                            $stock_text = 'Stok Tersedia';
                        } elseif ($item['stock'] > 0) {
                            $stock_class = 'stock-low';
                            $stock_icon = 'fa-exclamation-triangle';
                            $stock_text = 'Stok Terbatas (' . $item['stock'] . ' tersisa)';
                        } else {
                            $stock_class = 'stock-out';
                            $stock_icon = 'fa-times-circle';
                            $stock_text = 'Stok Habis';
                        }
                    ?>
                    <div class="cart-item">
                        <div class="product-header">
                            <div>
                                <div class="product-brand"><?php echo htmlspecialchars($item['brand_name']); ?></div>
                                <h3 class="product-name"><?php echo htmlspecialchars($item['product_name']); ?></h3>
                            </div>
                            <div class="item-subtotal">
                                <div class="subtotal-label">Subtotal</div>
                                <div class="subtotal-amount"><?php echo formatPrice($item['item_total']); ?></div>
                            </div>
                        </div>
                        
                        <div class="price-container">
                            <span class="current-price"><?php echo formatPrice($item['price']); ?></span>
                            <?php if($has_discount): ?>
                                <span class="original-price"><?php echo formatPrice($item['original_price']); ?></span>
                                <span class="discount-badge">-<?php echo $discount_percent; ?>%</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="quantity-section">
                            <div class="quantity-controls">
                                <div class="quantity-form">
                                    <form method="POST">
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                        <button type="submit" name="quantity" value="<?php echo $item['quantity'] - 1; ?>" 
                                                class="qty-btn" <?php echo $item['quantity'] <= 1 ? 'disabled' : ''; ?>>
                                            <i class="fas fa-minus"></i>
                                        </button>
                                    </form>
                                    
                                    <div class="quantity-display">
                                        <?php echo $item['quantity']; ?>
                                    </div>
                                    
                                    <form method="POST">
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                        <button type="submit" name="quantity" value="<?php echo $item['quantity'] + 1; ?>" 
                                                class="qty-btn" <?php echo $item['quantity'] >= $item['stock'] ? 'disabled' : ''; ?>>
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </form>
                                </div>
                                
                                <div class="stock-info <?php echo $stock_class; ?>">
                                    <i class="fas <?php echo $stock_icon; ?>"></i>
                                    <?php echo $stock_text; ?>
                                </div>
                            </div>
                        </div>
                        
                        <form method="POST" onsubmit="return confirm('Hapus <?php echo htmlspecialchars($item['product_name']); ?> dari keranjang?')">
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                            <button type="submit" class="remove-btn">
                                <i class="fas fa-trash"></i> Hapus
                            </button>
                        </form>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- CART SUMMARY -->
                <div class="cart-summary">
                    <div class="summary-card">
                        <h3><i class="fas fa-receipt"></i> Ringkasan Belanja</h3>
                        
                        <div class="summary-row">
                            <span>Subtotal (<?php echo $total_items; ?> item)</span>
                            <span><strong><?php echo formatPrice($subtotal); ?></strong></span>
                        </div>
                        
                        <div class="summary-row">
                            <span>Biaya Pengiriman</span>
                            <span>
                                <?php if($shipping == 0): ?>
                                    <strong style="color: #27ae60;">GRATIS</strong>
                                <?php else: ?>
                                    <strong><?php echo formatPrice($shipping); ?></strong>
                                <?php endif; ?>
                            </span>
                        </div>
                        
                        <?php if($shipping == 0): ?>
                            <div class="free-shipping-box">
                                <i class="fas fa-shipping-fast"></i>
                                <div class="free-shipping-text">Gratis Ongkir!</div>
                            </div>
                        <?php else: ?>
                            <?php $needed = 2000000 - $subtotal; ?>
                            <?php if($needed > 0): ?>
                                <div class="shipping-info">
                                    <i class="fas fa-info-circle"></i>
                                    <div>Belanja <strong style="color: #e74c3c;">Rp <?php echo number_format($needed, 0, ',', '.'); ?></strong> lagi untuk gratis ongkir!</div>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <div class="summary-row total">
                            <span>Total</span>
                            <span style="color: #e74c3c; font-weight: 700;"><?php echo formatPrice($total); ?></span>
                        </div>
                        
                        <!-- Tombol untuk membuka modal checkout -->
                        <button type="button" class="checkout-btn-large" id="openCheckoutModal" onclick="openCheckoutModal()">
                            <i class="fas fa-lock"></i> Lanjutkan ke Pembayaran
                        </button>
                        
                        <div class="security-notice">
                            <i class="fas fa-shield-alt"></i>
                            Pembayaran Aman & Terenkripsi
                        </div>
                        
                        <a href="shop.php" class="continue-shopping">
                            <i class="fas fa-arrow-left"></i> Lanjutkan Belanja
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- MODAL CHECKOUT -->
    <div class="modal-overlay" id="checkoutModal">
        <div class="modal-checkout">
            <div class="modal-header">
                <h2><i class="fas fa-shopping-bag"></i> Konfirmasi Pembayaran</h2>
                <button class="close-modal" onclick="closeCheckoutModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="modal-body">
                <!-- Ringkasan Pesanan -->
                <div class="modal-summary">
                    <h3><i class="fas fa-receipt"></i> Ringkasan Pesanan</h3>
                    
                    <?php foreach($cart_items as $item): ?>
                    <div class="modal-summary-row">
                        <span><?php echo htmlspecialchars($item['product_name']); ?> (x<?php echo $item['quantity']; ?>)</span>
                        <span><?php echo formatPrice($item['item_total']); ?></span>
                    </div>
                    <?php endforeach; ?>
                    
                    <div class="modal-summary-row">
                        <span>Subtotal</span>
                        <span><?php echo formatPrice($subtotal); ?></span>
                    </div>
                    
                    <div class="modal-summary-row">
                        <span>Biaya Pengiriman</span>
                        <span style="color: #27ae60;">GRATIS</span>
                    </div>
                    
                    <div class="modal-total-row">
                        <span>Total Pembayaran</span>
                        <span class="modal-total-amount"><?php echo formatPrice($total); ?></span>
                    </div>
                </div>
                
                <!-- Form Checkout -->
                <div id="checkoutForm">
                    <!-- Alamat Pengiriman -->
                    <div class="address-section">
                        <h4><i class="fas fa-map-marker-alt"></i> Alamat Pengiriman</h4>
                        <div class="address-content">
                            <?php if (!empty($user['address'])): ?>
                                <p><strong>Nama:</strong> <?php echo htmlspecialchars($user['name'] ?? ''); ?></p>
                                <p><strong>Alamat:</strong> <?php echo nl2br(htmlspecialchars($user['address'])); ?></p>
                                <p><strong>Telepon:</strong> <?php echo htmlspecialchars($user['phone'] ?? ''); ?></p>
                            <?php elseif (!empty($addresses)): ?>
                                <?php $first_address = $addresses[0]; ?>
                                <p><strong>Nama:</strong> <?php echo htmlspecialchars($first_address['recipient_name'] ?? ''); ?></p>
                                <p><strong>Alamat:</strong> <?php echo htmlspecialchars($first_address['street'] ?? ''); ?>, <?php echo htmlspecialchars($first_address['city'] ?? ''); ?>, <?php echo htmlspecialchars($first_address['province'] ?? ''); ?></p>
                                <p><strong>Kode Pos:</strong> <?php echo htmlspecialchars($first_address['postal_code'] ?? ''); ?></p>
                                <p><strong>Telepon:</strong> <?php echo htmlspecialchars($first_address['phone'] ?? ''); ?></p>
                            <?php else: ?>
                                <p style="color: #e74c3c;"><i class="fas fa-exclamation-circle"></i> Anda belum menambahkan alamat pengiriman.</p>
                                <button type="button" class="btn-add-address" onclick="addAddress()">
                                    <i class="fas fa-plus"></i> Tambah Alamat
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Input Alamat Baru (opsional) -->
                    <div class="form-group-modal" id="newAddressSection" style="display: none;">
                        <label for="new_address"><i class="fas fa-home"></i> Alamat Baru (Opsional)</label>
                        <textarea id="new_address" name="new_address" placeholder="Masukkan alamat lengkap pengiriman..."></textarea>
                    </div>
                    
                    <!-- Informasi Kontak -->
                    <div class="form-group-modal">
                        <label for="phone"><i class="fas fa-phone"></i> Nomor Telepon</label>
                        <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="+62 81234567890" required>
                        <small style="color: #7f8c8d; font-size: 0.85rem;">Untuk konfirmasi dan notifikasi</small>
                    </div>
                    
                    <!-- Email Opsional -->
                    <div class="form-group-modal">
                        <label for="email"><i class="fas fa-envelope"></i> Email (Opsional)</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" placeholder="email@example.com">
                    </div>
                    
                    <!-- Metode Pembayaran -->
                    <div class="form-group-modal">
                        <label><i class="fas fa-credit-card"></i> Metode Pembayaran</label>
                        <div class="payment-options-grid">
                            <?php foreach($payment_methods as $index => $method): ?>
                            <div class="payment-option-card <?php echo $index == 0 ? 'selected' : ''; ?>" 
                                 onclick="selectPayment(this, '<?php echo $method['id']; ?>')">
                                <div class="payment-icon-modal">
                                    <?php if (($method['type'] ?? '') == 'bank_transfer'): ?>
                                        <i class="fas fa-university"></i>
                                    <?php elseif (($method['type'] ?? '') == 'ewallet'): ?>
                                        <i class="fas fa-wallet"></i>
                                    <?php elseif (($method['type'] ?? '') == 'qris'): ?>
                                        <i class="fas fa-qrcode"></i>
                                    <?php elseif (($method['type'] ?? '') == 'va'): ?>
                                        <i class="fas fa-landmark"></i>
                                    <?php elseif (($method['type'] ?? '') == 'cod'): ?>
                                        <i class="fas fa-money-bill-wave"></i>
                                    <?php else: ?>
                                        <i class="fas fa-credit-card"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="payment-name-modal"><?php echo htmlspecialchars($method['name']); ?></div>
                                <div class="payment-desc-modal"><?php echo htmlspecialchars($method['description'] ?? ''); ?></div>
                                <input type="radio" name="payment_method" value="<?php echo $method['id']; ?>" 
                                       <?php echo $index == 0 ? 'checked' : ''; ?> style="display: none;">
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Catatan Opsional -->
                    <div class="form-group-modal">
                        <label for="notes"><i class="fas fa-sticky-note"></i> Catatan (Opsional)</label>
                        <textarea id="notes" name="notes" placeholder="Catatan tambahan untuk pengiriman..."></textarea>
                    </div>
                    
                    <!-- Tombol Aksi -->
                    <div class="modal-actions">
                        <button type="button" class="modal-btn modal-btn-cancel" onclick="closeCheckoutModal()">
                            <i class="fas fa-times"></i> Batalkan
                        </button>
                        <button type="button" class="modal-btn modal-btn-pay" id="payButton" onclick="processPayment()">
                            <i class="fas fa-lock"></i> Bayar Sekarang
                        </button>
                    </div>
                    
                    <!-- Notifikasi Keamanan -->
                    <div class="security-notice-modal">
                        <i class="fas fa-shield-alt"></i>
                        Transaksi Anda aman dan terenkripsi
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- SUCCESS MODAL -->
    <div class="success-modal" id="successModal">
        <div class="success-content">
            <div class="success-icon">
                <i class="fas fa-check"></i>
            </div>
            <h3>Pembayaran Berhasil!</h3>
            <p>Terima kasih telah berbelanja di TechMobile Store. Pesanan Anda sedang diproses.</p>
            
            <div class="order-details">
                <h4><i class="fas fa-receipt"></i> Detail Pesanan</h4>
                <div class="order-detail-row">
                    <span>Nomor Pesanan</span>
                    <span style="font-weight: 600; color: #3498db;">ORD-<?php echo date('Ymd') . rand(1000, 9999); ?></span>
                </div>
                <div class="order-detail-row">
                    <span>Total Pembayaran</span>
                    <span style="font-weight: 700; color: #e74c3c;"><?php echo formatPrice($total); ?></span>
                </div>
                <div class="order-detail-row">
                    <span>Metode Pembayaran</span>
                    <span id="successPaymentMethod">-</span>
                </div>
                <div class="order-detail-row">
                    <span>Status</span>
                    <span style="color: #27ae60; font-weight: 600;">Sedang Diproses</span>
                </div>
            </div>
            
            <div class="success-actions">
                <a href="index.php" class="success-btn success-btn-primary">
                    <i class="fas fa-home"></i> Kembali ke Beranda
                </a>
                <a href="shop.php" class="success-btn success-btn-secondary">
                    <i class="fas fa-store"></i> Lanjut Berbelanja
                </a>
            </div>
            
            <p style="margin-top: 20px; font-size: 0.85rem; color: #7f8c8d;">
                <i class="fas fa-info-circle"></i> Notifikasi akan dikirim via WhatsApp/Email
            </p>
        </div>
    </div>

    <script>
        // Auto-hide flash messages after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(() => {
                const flashMessages = document.querySelectorAll('.flash-message');
                flashMessages.forEach(msg => {
                    msg.style.transition = 'opacity 0.3s ease';
                    msg.style.opacity = '0';
                    setTimeout(() => msg.remove(), 300);
                });
            }, 5000);
        });
        
        // Modal Checkout Functions
        function openCheckoutModal() {
            document.getElementById('checkoutModal').style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
        
        function closeCheckoutModal() {
            document.getElementById('checkoutModal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }
        
        // Select payment method
        function selectPayment(element, paymentId) {
            // Remove selected class from all payment options
            document.querySelectorAll('.payment-option-card').forEach(card => {
                card.classList.remove('selected');
            });
            
            // Add selected class to clicked element
            element.classList.add('selected');
            
            // Check the corresponding radio button
            const radio = element.querySelector('input[type="radio"]');
            if (radio) {
                radio.checked = true;
            }
        }
        
        // Add address button
        function addAddress() {
            document.getElementById('newAddressSection').style.display = 'block';
        }
        
        // Process payment
        function processPayment() {
            const phone = document.getElementById('phone').value;
            const paymentMethod = document.querySelector('input[name="payment_method"]:checked');
            const payButton = document.getElementById('payButton');
            
            // Validation
            if (!phone.trim()) {
                alert('Harap masukkan nomor telepon!');
                document.getElementById('phone').focus();
                return false;
            }
            
            if (!paymentMethod) {
                alert('Harap pilih metode pembayaran!');
                return false;
            }
            
            // Show loading state
            const originalText = payButton.innerHTML;
            payButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';
            payButton.disabled = true;
            
            // Get selected payment method name
            const selectedCard = document.querySelector('.payment-option-card.selected');
            const paymentName = selectedCard.querySelector('.payment-name-modal').textContent;
            
            // Simulate payment processing (2 seconds)
            setTimeout(() => {
                // Close checkout modal
                closeCheckoutModal();
                
                // Update success modal with payment method
                document.getElementById('successPaymentMethod').textContent = paymentName;
                
                // Show success modal
                setTimeout(() => {
                    document.getElementById('successModal').style.display = 'flex';
                    
                    // Create confetti effect
                    createConfetti();
                }, 500);
                
                // Reset button state
                setTimeout(() => {
                    payButton.innerHTML = originalText;
                    payButton.disabled = false;
                }, 3000);
                
            }, 2000);
        }
        
        // Create confetti effect
        function createConfetti() {
            const colors = ['#3498db', '#2ecc71', '#e74c3c', '#f39c12', '#9b59b6'];
            const container = document.body;
            
            for (let i = 0; i < 80; i++) {
                const confetti = document.createElement('div');
                confetti.className = 'confetti';
                confetti.style.left = Math.random() * 100 + 'vw';
                confetti.style.background = colors[Math.floor(Math.random() * colors.length)];
                confetti.style.opacity = Math.random() + 0.5;
                confetti.style.width = Math.random() * 10 + 5 + 'px';
                confetti.style.height = Math.random() * 20 + 10 + 'px';
                
                const animationDuration = Math.random() * 3 + 2;
                confetti.style.animation = `confetti-fall ${animationDuration}s linear forwards`;
                
                container.appendChild(confetti);
                
                // Remove confetti after animation
                setTimeout(() => {
                    confetti.remove();
                }, animationDuration * 1000);
            }
        }
        
        // Close modals when clicking outside
        document.getElementById('checkoutModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeCheckoutModal();
            }
        });
        
        document.getElementById('successModal').addEventListener('click', function(e) {
            if (e.target === this) {
                this.style.display = 'none';
                window.location.reload(); // Refresh page to clear cart
            }
        });
        
        // Close modals with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                if (document.getElementById('checkoutModal').style.display === 'flex') {
                    closeCheckoutModal();
                }
                if (document.getElementById('successModal').style.display === 'flex') {
                    document.getElementById('successModal').style.display = 'none';
                    window.location.reload();
                }
            }
        });
    </script>
</body>
</html>