<?php
// api/apply-coupon.php
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit();
}

$code = isset($_POST['coupon_code']) ? trim(strtoupper($_POST['coupon_code'])) : '';

if (empty($code)) {
    echo json_encode(['status' => 'error', 'message' => 'Please enter a coupon code.']);
    exit();
}

try {
    // Query coupon database
    $stmt = $pdo->prepare("SELECT * FROM coupons WHERE code = :code AND status = 1 AND expiry_date >= :today LIMIT 1");
    $stmt->execute([
        'code' => $code,
        'today' => date('Y-m-d')
    ]);
    
    $coupon = $stmt->fetch();
    
    if (!$coupon) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid or expired coupon code.']);
        exit();
    }
    
    // Check cart values
    $totals = getCartTotals();
    $payable = $totals['subtotal'] - $totals['discount'];
    
    if ($payable < $coupon['min_cart_value']) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Minimum purchase of ₹' . round($coupon['min_cart_value']) . ' required for this coupon.'
        ]);
        exit();
    }
    
    // Store coupon in session
    $_SESSION['coupon'] = [
        'id' => $coupon['id'],
        'code' => $coupon['code'],
        'discount_value' => $coupon['discount_value'],
        'discount_type' => $coupon['discount_type'],
        'min_cart_value' => $coupon['min_cart_value']
    ];
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Coupon "' . $coupon['code'] . '" applied successfully!'
    ]);
    
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error during coupon validation.']);
}
?>
