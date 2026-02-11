<?php
session_start();
require_once 'config.php';

// Redirect jika belum login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$db = getDB();

// HANYA definisikan fungsi yang TIDAK ADA di config.php
if (!function_exists('getAddressesByUserId')) {
    function getAddressesByUserId($user_id) {
        global $db;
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
}

if (!function_exists('getPaymentMethods')) {
    function getPaymentMethods() {
        global $db;
        $sql = "SELECT * FROM payment_methods WHERE is_active = 1";
        $result = $db->query($sql);
        $methods = [];
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $methods[] = $row;
            }
        } else {
            // Default payment methods jika tidak ada di database
            $methods = [
                ['id' => 1, 'name' => 'Transfer Bank', 'type' => 'bank_transfer', 'description' => 'Transfer ke rekening BCA/Mandiri/BNI'],
                ['id' => 2, 'name' => 'E-Wallet', 'type' => 'ewallet', 'description' => 'Gopay / OVO / Dana / ShopeePay'],
                ['id' => 3, 'name' => 'COD', 'type' => 'cod', 'description' => 'Bayar di Tempat (Cash on Delivery)'],
                ['id' => 4, 'name' => 'Kartu Kredit', 'type' => 'credit_card', 'description' => 'Visa / Mastercard']
            ];
        }
        return $methods;
    }
}

if (!function_exists('validateVoucher')) {
    function validateVoucher($code) {
        global $db;
        $sql = "SELECT * FROM vouchers WHERE code = ? AND status = 'active' AND expiry_date >= CURDATE()";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("s", $code);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
}

// PERBAIKI INI: Gunakan kolom yang benar sesuai database Anda
if (!function_exists('getUserData')) {
    function getUserData($user_id) {
        global $db;
        // Gunakan full_name bukan name
        $sql = "SELECT id, username, email, full_name, phone FROM users WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        // Tambahkan 'name' untuk kompatibilitas dengan kode HTML
        if ($user && isset($user['full_name'])) {
            $user['name'] = $user['full_name'];
        }
        
        return $user;
    }
}

// Proses voucher (jika ada)
$voucher_error = '';
$voucher_success = '';
$discount = 0;
$voucher_code = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['apply_voucher'])) {
        $voucher_code = trim($_POST['voucher_code']);
        $voucher = validateVoucher($voucher_code);
        
        if ($voucher) {
            $discount = $voucher['discount_amount'];
            $voucher_success = "Voucher berhasil diterapkan! Diskon: Rp " . number_format($discount, 0, ',', '.');
        } else {
            $voucher_error = "Kode voucher tidak valid atau sudah kadaluarsa.";
        }
    }
    
    if (isset($_POST['cancel_order'])) {
        header("Location: cart.php");
        exit();
    }
    
    if (isset($_POST['place_order'])) {
        // Proses pembuatan order
        $selected_address = $_POST['shipping_address'] ?? '';
        $selected_payment = $_POST['payment_method'] ?? '';
        
        // Simpan ke database (contoh sederhana)
        $cart_total_data = getCartTotal(); // Gunakan fungsi dari config.php
        $cart_total = $cart_total_data['subtotal'] ?? 0;
        $final_total = $cart_total - $discount;
        
        $sql = "INSERT INTO orders (user_id, address_id, payment_method_id, subtotal, discount, total, status) 
                VALUES (?, ?, ?, ?, ?, ?, 'pending')";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("iiiddd", $user_id, $selected_address, $selected_payment, $cart_total, $discount, $final_total);
        
        if ($stmt->execute()) {
            $order_id = $stmt->insert_id;
            
            // Clear cart setelah order dibuat
            $sql = "DELETE FROM cart WHERE user_id = ?";
            $stmt = $db->prepare($sql);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            
            header("Location: order_confirmation.php?order_id=" . $order_id);
            exit();
        }
    }
}

// Ambil data
$user = getUserData($user_id);
$addresses = getAddressesByUserId($user_id);
$payment_methods = getPaymentMethods();

// Gunakan fungsi dari config.php
$cart_total_data = getCartTotal();
$cart_total = $cart_total_data['subtotal'] ?? 0;
$cart_count = $cart_total_data['total_items'] ?? 0;

$final_total = $cart_total - $discount;
if ($final_total < 0) $final_total = 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* KODE CSS CHECKOUT TETAP SAMA */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
        }

        .checkout-container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
            display: flex;
            flex-direction: column;
            gap: 30px;
        }

        .checkout-header {
            text-align: center;
            padding-bottom: 20px;
            border-bottom: 2px solid #eaeaea;
        }

        .checkout-header h1 {
            font-size: 2.5rem;
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .checkout-header p {
            color: #7f8c8d;
            font-size: 1.1rem;
        }

        .checkout-content {
            display: flex;
            gap: 30px;
            flex-wrap: wrap;
        }

        .checkout-form {
            flex: 2;
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }

        .order-summary {
            flex: 1;
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            align-self: flex-start;
            position: sticky;
            top: 20px;
        }

        .section-title {
            font-size: 1.5rem;
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title i {
            color: #3498db;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
        }

        .address-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .address-option {
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 15px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .address-option:hover {
            border-color: #3498db;
            background-color: #f8fafd;
        }

        .address-option.selected {
            border-color: #2ecc71;
            background-color: #f0f9f4;
        }

        .address-option input {
            margin-right: 10px;
        }

        .address-details h4 {
            margin-bottom: 5px;
            color: #2c3e50;
        }

        .address-details p {
            color: #666;
            font-size: 0.95rem;
        }

        .payment-methods {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
        }

        .payment-option {
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }

        .payment-option:hover {
            border-color: #3498db;
            transform: translateY(-3px);
        }

        .payment-option.selected {
            border-color: #2ecc71;
            background-color: #f0f9f4;
        }

        .payment-icon {
            font-size: 2rem;
            margin-bottom: 10px;
            color: #3498db;
        }

        .payment-name {
            font-weight: 600;
            color: #2c3e50;
        }

        .voucher-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
        }

        .voucher-input {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }

        .voucher-input input {
            flex: 1;
            padding: 12px 15px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
        }

        .voucher-input button {
            padding: 12px 25px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: background 0.3s;
        }

        .voucher-input button:hover {
            background: #2980b9;
        }

        .alert {
            padding: 12px 15px;
            border-radius: 8px;
            margin-top: 15px;
            font-size: 0.9rem;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .order-summary .item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px dashed #eee;
        }

        .order-summary .total {
            display: flex;
            justify-content: space-between;
            font-size: 1.3rem;
            font-weight: 700;
            color: #2c3e50;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 2px solid #eee;
        }

        .discount {
            color: #2ecc71;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }

        .btn {
            padding: 15px 30px;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
            flex: 1;
            text-decoration: none;
            display: inline-block;
        }

        .btn-cancel {
            background: #e74c3c;
            color: white;
            border: none;
        }

        .btn-cancel:hover {
            background: #c0392b;
        }

        .btn-place-order {
            background: #2ecc71;
            color: white;
            border: none;
        }

        .btn-place-order:hover {
            background: #27ae60;
        }

        .secure-notice {
            text-align: center;
            margin-top: 20px;
            color: #7f8c8d;
            font-size: 0.9rem;
        }

        .secure-notice i {
            color: #2ecc71;
            margin-right: 5px;
        }

        @media (max-width: 992px) {
            .checkout-content {
                flex-direction: column;
            }
            
            .payment-methods {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 576px) {
            .payment-methods {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="checkout-container">
        <div class="checkout-header">
            <h1><i class="fas fa-shopping-bag"></i> Checkout</h1>
            <p>Selesaikan pembelian Anda dengan aman dan mudah</p>
        </div>

        <form method="POST" action="checkout.php">
            <div class="checkout-content">
                <div class="checkout-form">
                    <!-- Alamat Pengiriman -->
                    <div class="form-group">
                        <h3 class="section-title"><i class="fas fa-map-marker-alt"></i> Alamat Pengiriman</h3>
                        <div class="address-list">
                            <?php if (!empty($addresses)): ?>
                                <?php foreach ($addresses as $index => $address): ?>
                                    <label class="address-option <?php echo $index == 0 ? 'selected' : ''; ?>">
                                        <input type="radio" name="shipping_address" value="<?php echo $address['id']; ?>" <?php echo $index == 0 ? 'checked' : ''; ?> required>
                                        <div class="address-details">
                                            <h4><?php echo htmlspecialchars($address['recipient_name'] ?? 'Nama Penerima'); ?> (<?php echo htmlspecialchars($address['label'] ?? 'Utama'); ?>)</h4>
                                            <p><?php echo htmlspecialchars($address['street'] ?? 'Jl. Contoh No. 123'); ?>, <?php echo htmlspecialchars($address['city'] ?? 'Kota'); ?></p>
                                            <p><?php echo htmlspecialchars($address['province'] ?? 'Provinsi'); ?>, <?php echo htmlspecialchars($address['postal_code'] ?? '12345'); ?></p>
                                            <p><strong>Telp:</strong> <?php echo htmlspecialchars($address['phone'] ?? '081234567890'); ?></p>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p>Belum ada alamat.</p>
                                <div class="address-option" style="background:#f8f9fa; border-style: dashed;">
                                    <div class="address-details" style="text-align: center;">
                                        <h4><i class="fas fa-map-marker-alt"></i> Tambahkan Alamat</h4>
                                        <p>Anda belum memiliki alamat pengiriman</p>
                                        <button type="button" onclick="window.location.href='profile.php?tab=address'" style="background:#f1c40f; color:#333; padding:10px 20px; border:none; border-radius:5px; margin-top:10px; cursor:pointer;">
                                            <i class="fas fa-plus"></i> Tambah Alamat Baru
                                        </button>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Metode Pembayaran -->
                    <div class="form-group">
                        <h3 class="section-title"><i class="fas fa-credit-card"></i> Metode Pembayaran</h3>
                        <div class="payment-methods">
                            <?php if (!empty($payment_methods)): ?>
                                <?php foreach ($payment_methods as $index => $method): ?>
                                    <label class="payment-option <?php echo $index == 0 ? 'selected' : ''; ?>">
                                        <input type="radio" name="payment_method" value="<?php echo $method['id']; ?>" <?php echo $index == 0 ? 'checked' : ''; ?> required>
                                        <div class="payment-icon">
                                            <?php if (($method['type'] ?? '') == 'bank_transfer'): ?>
                                                <i class="fas fa-university"></i>
                                            <?php elseif (($method['type'] ?? '') == 'ewallet'): ?>
                                                <i class="fas fa-wallet"></i>
                                            <?php elseif (($method['type'] ?? '') == 'cod'): ?>
                                                <i class="fas fa-money-bill-wave"></i>
                                            <?php else: ?>
                                                <i class="fas fa-credit-card"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div class="payment-name"><?php echo htmlspecialchars($method['name']); ?></div>
                                        <div style="font-size:0.8rem; color:#666; margin-top:5px;">
                                            <?php echo htmlspecialchars($method['description'] ?? ''); ?>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p>Metode pembayaran tidak tersedia.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Voucher -->
                    <div class="form-group">
                        <h3 class="section-title"><i class="fas fa-ticket-alt"></i> Kode Voucher / Promo</h3>
                        <div class="voucher-section">
                            <p>Masukkan kode voucher jika Anda memilikinya.</p>
                            <div class="voucher-input">
                                <input type="text" name="voucher_code" placeholder="Masukkan kode voucher" value="<?php echo htmlspecialchars($voucher_code); ?>">
                                <button type="submit" name="apply_voucher">Terapkan</button>
                            </div>
                            
                            <?php if ($voucher_success): ?>
                                <div class="alert alert-success">
                                    <i class="fas fa-check-circle"></i> <?php echo $voucher_success; ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($voucher_error): ?>
                                <div class="alert alert-error">
                                    <i class="fas fa-exclamation-circle"></i> <?php echo $voucher_error; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Ringkasan Pesanan -->
                <div class="order-summary">
                    <h3 class="section-title"><i class="fas fa-receipt"></i> Ringkasan Pesanan</h3>
                    
                    <div class="item">
                        <span>Subtotal (<?php echo $cart_count; ?> item)</span>
                        <span><?php echo formatPrice($cart_total); ?></span>
                    </div>
                    
                    <div class="item">
                        <span>Biaya Pengiriman</span>
                        <span style="color:#2ecc71;">GRATIS</span>
                    </div>
                    
                    <?php if ($discount > 0): ?>
                        <div class="item discount">
                            <span>Diskon Voucher</span>
                            <span>- <?php echo formatPrice($discount); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="total">
                        <span>Total Pembayaran</span>
                        <span><?php echo formatPrice($final_total); ?></span>
                    </div>
                    
                    <div class="action-buttons">
                        <button type="submit" name="cancel_order" class="btn btn-cancel">
                            <i class="fas fa-times"></i> Batalkan
                        </button>
                        <button type="submit" name="place_order" class="btn btn-place-order" <?php echo (empty($addresses) || $cart_total <= 0) ? 'disabled' : ''; ?>>
                            <i class="fas fa-lock"></i> Bayar Sekarang
                        </button>
                    </div>
                    
                    <div class="secure-notice">
                        <p><i class="fas fa-shield-alt"></i> Pembayaran Aman & Terenkripsi</p>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script>
        // Select address animation
        document.querySelectorAll('.address-option').forEach(option => {
            option.addEventListener('click', function() {
                document.querySelectorAll('.address-option').forEach(opt => {
                    opt.classList.remove('selected');
                });
                this.classList.add('selected');
                this.querySelector('input').checked = true;
            });
        });

        // Select payment method animation
        document.querySelectorAll('.payment-option').forEach(option => {
            option.addEventListener('click', function() {
                document.querySelectorAll('.payment-option').forEach(opt => {
                    opt.classList.remove('selected');
                });
                this.classList.add('selected');
                this.querySelector('input').checked = true;
            });
        });

        // Konfirmasi sebelum membatalkan
        document.querySelector('button[name="cancel_order"]')?.addEventListener('click', function(e) {
            if (!confirm('Anda yakin ingin membatalkan checkout?')) {
                e.preventDefault();
            }
        });

        // Aktifkan tombol checkout jika ada alamat
        document.querySelectorAll('input[name="shipping_address"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const placeOrderBtn = document.querySelector('button[name="place_order"]');
                if (placeOrderBtn) {
                    placeOrderBtn.disabled = false;
                }
            });
        });
    </script>
</body>
</html>