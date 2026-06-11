<?php
// checkout.php
require_once __DIR__ . '/includes/functions.php';

// Enforce login for checkout
if (!isLoggedIn()) {
    setFlashMessage('warning', 'Please sign in to proceed with checkout.');
    $_SESSION['redirect_after_login'] = 'checkout.php';
    header("Location: login.php");
    exit();
}

$cartItems = getCartItems();
$totals = getCartTotals();

// Redirect to cart if empty
if (empty($cartItems)) {
    setFlashMessage('error', 'Your shopping cart is empty.');
    header("Location: cart.php");
    exit();
}

$errors = [];
$name = $_SESSION['user_name'];
$email = $_SESSION['user_email'];
$phone = '';
$address = '';
$city = '';
$state = '';
$pin = '';
$paymentMethod = 'cod';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $city = trim($_POST['city']);
    $state = trim($_POST['state']);
    $pin = trim($_POST['pin']);
    $paymentMethod = $_POST['payment_method'];
    
    // Validation checks
    if (empty($name)) $errors[] = "Shipping name is required.";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Please provide a valid contact email.";
    if (empty($phone) || !preg_match("/^[0-9]{10}$/", $phone)) $errors[] = "10-digit mobile number is required.";
    if (empty($address)) $errors[] = "Shipping address is required.";
    if (empty($city)) $errors[] = "City name is required.";
    if (empty($state)) $errors[] = "State name is required.";
    if (empty($pin) || !preg_match("/^[0-9]{6}$/", $pin)) $errors[] = "6-digit ZIP code is required.";
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Set payment status based on chosen method
            $paymentStatus = ($paymentMethod === 'cod') ? 'Pending' : 'Paid'; // Card/UPI mock payment success
            
            // 1. Insert order record
            $stmt = $pdo->prepare("
                INSERT INTO orders (
                    user_id, total_amount, shipping_cost, discount_amount, coupon_code,
                    payment_method, payment_status, order_status, shipping_name,
                    shipping_phone, shipping_email, shipping_address, shipping_city,
                    shipping_state, shipping_pin
                ) VALUES (
                    :user_id, :total_amount, :shipping_cost, :discount_amount, :coupon_code,
                    :payment_method, :payment_status, 'Pending', :shipping_name,
                    :shipping_phone, :shipping_email, :shipping_address, :shipping_city,
                    :shipping_state, :shipping_pin
                )
            ");
            
            $stmt->execute([
                'user_id' => $_SESSION['user_id'],
                'total_amount' => $totals['grand_total'],
                'shipping_cost' => $totals['shipping'],
                'discount_amount' => $totals['discount'] + $totals['coupon_discount'],
                'coupon_code' => $totals['coupon_code'] ?: null,
                'payment_method' => strtoupper($paymentMethod),
                'payment_status' => $paymentStatus,
                'shipping_name' => $name,
                'shipping_phone' => $phone,
                'shipping_email' => $email,
                'shipping_address' => $address,
                'shipping_city' => $city,
                'shipping_state' => $state,
                'shipping_pin' => $pin
            ]);
            
            $orderId = $pdo->lastInsertId();
            
            // 2. Loop and record order items, reducing product stock
            $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, price, quantity) VALUES (:order_id, :product_id, :price, :qty)");
            $stockUpdateStmt = $pdo->prepare("UPDATE products SET stock = stock - :qty WHERE id = :pid");
            
            foreach ($cartItems as $item) {
                $effectivePrice = $item['price'];
                if ($item['discount'] > 0) {
                    $effectivePrice = $item['price'] * (1 - ($item['discount'] / 100));
                }
                
                // Check if stock is still sufficient
                $currentStock = $pdo->query("SELECT stock FROM products WHERE id = " . $item['product_id'])->fetchColumn();
                if ($currentStock < $item['quantity']) {
                    throw new Exception("Product '{$item['title']}' is out of stock.");
                }
                
                // Insert order item row
                $itemStmt->execute([
                    'order_id' => $orderId,
                    'product_id' => $item['product_id'],
                    'price' => $effectivePrice,
                    'qty' => $item['quantity']
                ]);
                
                // Decrement stock in database
                $stockUpdateStmt->execute([
                    'qty' => $item['quantity'],
                    'pid' => $item['product_id']
                ]);
            }
            
            // 3. Clear database cart for this user
            $delCart = $pdo->prepare("DELETE FROM cart WHERE user_id = :user_id");
            $delCart->execute(['user_id' => $_SESSION['user_id']]);
            
            // Clear applied session coupons
            unset($_SESSION['coupon']);
            
            $pdo->commit();
            
            setFlashMessage('success', "Order placed successfully! Order ID: #{$orderId}");
            header("Location: dashboard.php");
            exit();
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Order Placement Failed: " . $e->getMessage();
        }
    }
}
?>

<?php include 'includes/header.php'; ?>

<main class="container section-padding">
    <h1 style="font-family: var(--font-title); font-size: 2rem; margin-bottom: 2rem;">Secure Checkout</h1>

    <?php if (!empty($errors)): ?>
        <div class="toast-alert error show" style="position:static; width:100%; margin-bottom:1.5rem; transform:none; opacity:1;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
            <div style="display:flex; flex-direction:column;">
                <?php foreach ($errors as $error): ?>
                    <span style="font-size:0.85rem; font-weight:500;"><?php echo htmlspecialchars($error); ?></span>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="cart-layout">
        <!-- 1. Shipping form -->
        <div class="cart-table-card" style="padding:2.5rem; background:white;">
            <h3 style="font-size:1.25rem; font-family:var(--font-title); margin-bottom:1.5rem; border-bottom:1px solid var(--border-color); padding-bottom:0.5rem;">Shipping Information</h3>
            
            <form action="checkout.php" method="POST" id="checkoutForm">
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:1rem;">
                    <div class="form-group-block">
                        <label for="name">Recipient Name</label>
                        <input type="text" name="name" id="name" required value="<?php echo htmlspecialchars($name); ?>">
                    </div>
                    
                    <div class="form-group-block">
                        <label for="email">Contact Email</label>
                        <input type="email" name="email" id="email" required value="<?php echo htmlspecialchars($email); ?>">
                    </div>
                </div>
                
                <div class="form-group-block">
                    <label for="phone">Recipient Mobile Number</label>
                    <input type="tel" name="phone" id="phone" required placeholder="10-digit number" pattern="[0-9]{10}" value="<?php echo htmlspecialchars($phone); ?>">
                </div>

                <div class="form-group-block">
                    <label for="address">Delivery Street Address</label>
                    <textarea name="address" id="address" rows="3" required placeholder="House No, Building, Area, Landmark details" style="width:100%; border:1px solid var(--border-color); border-radius:var(--radius-md); padding:0.7rem 1rem; background-color:var(--bg-color); font-size:0.95rem; resize:vertical;"><?php echo htmlspecialchars($address); ?></textarea>
                </div>

                <div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:1rem;">
                    <div class="form-group-block">
                        <label for="city">City</label>
                        <input type="text" name="city" id="city" required value="<?php echo htmlspecialchars($city); ?>">
                    </div>
                    <div class="form-group-block">
                        <label for="state">State</label>
                        <input type="text" name="state" id="state" required value="<?php echo htmlspecialchars($state); ?>">
                    </div>
                    <div class="form-group-block">
                        <label for="pin">PIN Code</label>
                        <input type="text" name="pin" id="pin" required placeholder="6-digit ZIP" pattern="[0-9]{6}" value="<?php echo htmlspecialchars($pin); ?>">
                    </div>
                </div>

                <h3 style="font-size:1.25rem; font-family:var(--font-title); margin-top:2rem; margin-bottom:1.2rem; border-bottom:1px solid var(--border-color); padding-bottom:0.5rem;">Select Payment Method</h3>
                
                <div style="display:flex; flex-direction:column; gap:0.8rem; margin-bottom: 2rem;">
                    <label class="filter-checkbox-label" style="background-color:var(--bg-color); padding:0.8rem 1.2rem; border:1px solid var(--border-color); border-radius:var(--radius-md); font-weight:600;">
                        <input type="radio" name="payment_method" value="cod" <?php echo $paymentMethod === 'cod' ? 'checked' : ''; ?>>
                        Cash On Delivery (COD)
                    </label>
                    
                    <label class="filter-checkbox-label" style="background-color:var(--bg-color); padding:0.8rem 1.2rem; border:1px solid var(--border-color); border-radius:var(--radius-md); font-weight:600;">
                        <input type="radio" name="payment_method" value="upi" <?php echo $paymentMethod === 'upi' ? 'checked' : ''; ?>>
                        Instant UPI Payment (GPay, PhonePe, Paytm Mock)
                    </label>

                    <label class="filter-checkbox-label" style="background-color:var(--bg-color); padding:0.8rem 1.2rem; border:1px solid var(--border-color); border-radius:var(--radius-md); font-weight:600;">
                        <input type="radio" name="payment_method" value="card" <?php echo $paymentMethod === 'card' ? 'checked' : ''; ?>>
                        Debit / Credit Cards (Visa, Mastercard Mock)
                    </label>
                </div>
                
                <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Place Order (₹<?php echo Math.round($totals['grand_total']); ?>)</button>
            </form>
        </div>

        <!-- 2. Right totals Column -->
        <div class="cart-checkout-summary-card">
            <h3>Cart Review</h3>
            
            <div style="display:flex; flex-direction:column; gap:0.8rem; margin-bottom:1.5rem; max-height: 250px; overflow-y:auto; padding-right:0.3rem;">
                <?php foreach($cartItems as $citem): ?>
                    <?php 
                    $effVal = $citem['price'];
                    if ($citem['discount'] > 0) {
                        $effVal = $citem['price'] * (1 - ($citem['discount'] / 100));
                    }
                    ?>
                    <div style="display:flex; align-items:center; gap:0.8rem; font-size:0.85rem;">
                        <img src="<?php echo htmlspecialchars($citem['image']); ?>" alt="item" style="width:40px; height:40px; object-fit:cover; border-radius:var(--radius-sm);">
                        <div style="flex-grow:1; min-width:0;">
                            <span style="font-weight:600; display:block; text-overflow:ellipsis; overflow:hidden; white-space:nowrap;"><?php echo htmlspecialchars($citem['title']); ?></span>
                            <span style="color:var(--text-muted);">Qty: <?php echo $citem['quantity']; ?></span>
                        </div>
                        <span style="font-weight:700;">₹<?php echo Math.round($effVal * $citem['quantity']); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="cart-totals-summary-row" style="border-top:1px solid var(--border-color); padding-top:0.8rem;">
                <span>Subtotal:</span>
                <span>₹<?php echo Math.round($totals['subtotal']); ?></span>
            </div>
            
            <div class="cart-totals-summary-row">
                <span>Discount:</span>
                <span class="text-success" style="color:var(--success-color); font-weight:600;">- ₹<?php echo Math.round($totals['discount'] + $totals['coupon_discount']); ?></span>
            </div>
            
            <div class="cart-totals-summary-row">
                <span>Shipping:</span>
                <span><?php echo $totals['shipping'] > 0 ? '₹' . $totals['shipping'] : 'FREE'; ?></span>
            </div>
            
            <div class="cart-totals-summary-row total-payable">
                <span>Payable Amount:</span>
                <span>₹<?php echo Math.round($totals['grand_total']); ?></span>
            </div>
        </div>
    </div>
</main>

<script>
document.getElementById('checkoutForm').addEventListener('submit', function(e) {
    const phone = document.getElementById('phone').value;
    const pin = document.getElementById('pin').value;
    
    if (!/^[0-9]{10}$/.test(phone)) {
        e.preventDefault();
        showToast("Please provide a valid 10-digit mobile number.", "error");
        return;
    }
    
    if (!/^[0-9]{6}$/.test(pin)) {
        e.preventDefault();
        showToast("Please provide a valid 6-digit PIN code.", "error");
        return;
    }
});
</script>

<?php include 'includes/footer.php'; ?>
