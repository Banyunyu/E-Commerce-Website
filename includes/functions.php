<?php
// includes/functions.php

// Definisikan SITE_URL jika belum ada
if (!defined('SITE_URL')) {
    // Otomatis deteksi URL aplikasi
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $project_folder = dirname($_SERVER['SCRIPT_NAME']);
    
    // Hapus double slashes
    $project_folder = rtrim($project_folder, '/');
    
    define('SITE_URL', $protocol . '://' . $host . $project_folder . '/');
}

// Definisikan SITE_NAME jika belum ada
if (!defined('SITE_NAME')) {
    define('SITE_NAME', 'E-Commerce Smartphone');
}

/**
 * Calculate discount percentage
 * @param float $original_price
 * @param float|null $discount_price
 * @return int
 */
function calculateDiscount($original_price, $discount_price) {
    if (!$discount_price || $discount_price >= $original_price) {
        return 0;
    }
    $discount = (($original_price - $discount_price) / $original_price) * 100;
    return round($discount);
}

/**
 * Format price with Indonesian currency
 * @param float $price
 * @return string
 */
function formatPrice($price) {
    if ($price >= 1000000) {
        $formatted = number_format($price / 1000000, 1, ',', '.');
        return 'Rp ' . $formatted . ' jt';
    }
    return 'Rp ' . number_format($price, 0, ',', '.');
}

/**
 * Get product rating (placeholder for now)
 * @param int $product_id
 * @return array
 */
function getProductRating($product_id) {
    global $db;
    
    // For now, return random rating
    // TODO: Implement actual rating system
    return [
        'rating' => rand(35, 50) / 10, // 3.5 - 5.0
        'reviews' => rand(5, 150),
        'stars' => [
            '5' => rand(20, 80),
            '4' => rand(10, 40),
            '3' => rand(5, 20),
            '2' => rand(1, 10),
            '1' => rand(0, 5)
        ]
    ];
}

/**
 * Generate star rating HTML
 * @param float $rating
 * @return string
 */
function generateStarRating($rating) {
    $html = '';
    $fullStars = floor($rating);
    $halfStar = ($rating - $fullStars) >= 0.5;
    $emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0);
    
    for ($i = 0; $i < $fullStars; $i++) {
        $html .= '<i class="fas fa-star" style="color: #f39c12;"></i>';
    }
    
    if ($halfStar) {
        $html .= '<i class="fas fa-star-half-alt" style="color: #f39c12;"></i>';
    }
    
    for ($i = 0; $i < $emptyStars; $i++) {
        $html .= '<i class="far fa-star" style="color: #f39c12;"></i>';
    }
    
    return $html;
}

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current user ID
 * @return int
 */
function getUserId() {
    return $_SESSION['user_id'] ?? 0;
}

/**
 * Sanitize input data
 * @param string $data
 * @return string
 */
function sanitize($data) {
    if (!isset($GLOBALS['db'])) {
        // Fallback sanitization if db not available
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        return $data;
    }
    
    global $db;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $db->escape($data);
}

/**
 * Redirect to URL with optional message
 * @param string $url
 * @param string $message
 * @param string $type success|error|warning|info
 */
function redirect($url, $message = '', $type = 'info') {
    if (!isset($_SESSION)) {
        session_start();
    }
    
    if ($message) {
        $_SESSION['flash_message'] = [
            'text' => $message,
            'type' => $type
        ];
    }
    header("Location: " . SITE_URL . $url);
    exit();
}

/**
 * Get and clear flash message
 * @return array|null
 */
function getFlashMessage() {
    if (!isset($_SESSION)) {
        session_start();
    }
    
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

/**
 * Display flash message if exists
 */
function displayFlashMessage() {
    $message = getFlashMessage();
    if ($message) {
        $type = $message['type'];
        $colors = [
            'success' => '#27ae60',
            'error' => '#e74c3c',
            'warning' => '#f39c12',
            'info' => '#3498db'
        ];
        $color = $colors[$type] ?? '#3498db';
        
        echo '<div style="background: ' . $color . '; color: white; padding: 15px; margin: 20px 0; border-radius: 5px;">';
        echo htmlspecialchars($message['text']);
        echo '</div>';
    }
}

/**
 * Get product specifications as array
 * @param string $specifications JSON string
 * @return array
 */
function getProductSpecs($specifications) {
    if (empty($specifications)) {
        return [];
    }
    
    $specs = json_decode($specifications, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return [];
    }
    
    return $specs;
}

/**
 * Format product specifications for display
 * @param string $specifications
 * @return string HTML
 */
function formatProductSpecs($specifications) {
    $specs = getProductSpecs($specifications);
    if (empty($specs)) {
        return '<p>Spesifikasi tidak tersedia</p>';
    }
    
    $html = '<div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px;">';
    
    $icon_map = [
        'ram' => 'fas fa-memory',
        'storage' => 'fas fa-hdd',
        'screen' => 'fas fa-mobile-alt',
        'processor' => 'fas fa-microchip',
        'camera' => 'fas fa-camera',
        'battery' => 'fas fa-battery-full',
        'os' => 'fas fa-robot',
        'network' => 'fas fa-wifi'
    ];
    
    foreach ($specs as $key => $value) {
        $icon = $icon_map[$key] ?? 'fas fa-info-circle';
        $label = ucfirst(str_replace('_', ' ', $key));
        
        $html .= '<div style="background: #f8f9fa; padding: 10px; border-radius: 5px;">';
        $html .= '<div style="color: #7f8c8d; font-size: 12px;"><i class="' . $icon . '"></i> ' . $label . '</div>';
        $html .= '<div style="font-weight: 500;">' . htmlspecialchars($value) . '</div>';
        $html .= '</div>';
    }
    
    $html .= '</div>';
    return $html;
}

/**
 * Truncate text with ellipsis
 * @param string $text
 * @param int $length
 * @return string
 */
function truncateText($text, $length = 100) {
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . '...';
}

/**
 * Generate breadcrumb navigation
 * @param array $items [['title' => '', 'url' => '']]
 * @return string HTML
 */
function generateBreadcrumb($items = []) {
    if (empty($items)) {
        return '';
    }
    
    $html = '<nav style="margin: 20px 0; font-size: 14px;">';
    $html .= '<a href="' . SITE_URL . '" style="color: #3498db; text-decoration: none;">Home</a>';
    
    foreach ($items as $item) {
        $html .= ' <span style="color: #7f8c8d;">/</span> ';
        if (isset($item['url'])) {
            $html .= '<a href="' . $item['url'] . '" style="color: #3498db; text-decoration: none;">' . $item['title'] . '</a>';
        } else {
            $html .= '<span style="color: #2c3e50;">' . $item['title'] . '</span>';
        }
    }
    
    $html .= '</nav>';
    return $html;
}

/**
 * Validate email address
 * @param string $email
 * @return bool
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Generate random string
 * @param int $length
 * @return string
 */
function generateRandomString($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $randomString;
}
?>