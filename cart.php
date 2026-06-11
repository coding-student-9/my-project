<?php
// cart.php
require_once __DIR__ . '/includes/functions.php';

// Handle full page post actions (e.g. coupon removal)
if (isLoggedIn() || !empty($_SESSION['cart'])) {
    if (isset($_GET['remove_coupon'])) {
        unset($_SESSION['coupon']);
        setFlashMessage('info', 'Coupon removed.');
        header("Location: cart.php");
        exit();
    }
}

$cartItems = getCartItems();
$totals = getCartTotals();
?>

<?php include 'includes/header.php'; ?>

<main class="container section-padding">
    <h1 style="font-family: var(--font-title); font-size: 2rem; margin-bottom: 2rem;">Shopping Cart</h1>
    
    <?php if (empty($cartItems)): ?>
        <div style="text-align:center; padding: 5rem 1.5rem; background: var(--card-bg); border-radius: var(--radius-lg); border: 1px solid var(--border-color); color:var(--text-muted); max-width: 600px; margin: 0 auto;">
            <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin-bottom:1.5rem; color:var(--text-light);"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
            <h2>Your cart is empty</h2>
            <p style="margin-top:0.5rem; margin-bottom: 2rem;">It looks like you haven't added any products to your shopping cart yet.</p>
            <a href="category.php" class="btn btn-primary">Start Shopping</a>
        </div>
    <?php else: ?>
        <div class="cart-layout">
            <!-- 1. Left Table Column -->
            <div class="cart-table-card">
                <table class="cart-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Total</th>
                            <th>Remove</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cartItems as $item): ?>
                            <?php 
                            $effectivePrice = $item['price'];
                            if ($item['discount'] > 0) {
                                $effectivePrice = $item['price'] * (1 - ($item['discount'] / 100));
                            }
                            $itemTotal = $effectivePrice * $item['quantity'];
                            ?>
                            <tr id="cart-row-<?php echo $item['product_id']; ?>">
                                <td class="cart-product-cell">
                                    <img src="<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>" class="cart-product-cell-img" onerror="this.src='data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%2260%22 height=%2260%22><rect width=%2260%22 height=%2260%22 fill=%22%23ccc%22/><text x=%2250%%22 y=%2250%%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-family=%22sans-serif%22 font-size=%2220%22 fill=%22%23666%22>${item['title'].charAt(0)}</text></svg>'">
                                    <div>
                                        <a href="product.php?id=<?php echo $item['product_id']; ?>" class="cart-product-cell-title"><?php echo htmlspecialchars($item['title']); ?></a>
                                        <p class="cart-product-cell-brand"><?php echo htmlspecialchars($item['brand']); ?></p>
                                    </div>
                                </td>
                                
                                <td>
                                    <span style="font-weight: 700;">₹<?php echo Math.round($effectivePrice); ?></span>
                                    <?php if ($item['discount'] > 0): ?>
                                        <br><span style="text-decoration:line-through; font-size:0.75rem; color:var(--text-light);">₹<?php echo $item['price']; ?></span>
                                    <?php endif; ?>
                                </td>
                                
                                <td>
                                    <!-- Quantity selector -->
                                    <div class="qty-counter" style="display:inline-flex;">
                                        <button class="qty-btn" onclick="updateCartQty(<?php echo $item['product_id']; ?>, <?php echo $item['quantity'] - 1; ?>)">-</button>
                                        <span class="qty-val"><?php echo $item['quantity']; ?></span>
                                        <button class="qty-btn" onclick="updateCartQty(<?php echo $item['product_id']; ?>, <?php echo $item['quantity'] + 1; ?>)">+</button>
                                    </div>
                                    <br><span style="font-size: 0.7rem; color:var(--text-muted);">Max Stock: <?php echo $item['stock']; ?></span>
                                </td>
                                
                                <td>
                                    <span style="font-weight: 800; color: var(--primary-color);">₹<?php echo Math.round($itemTotal); ?></span>
                                </td>
                                
                                <td>
                                    <button onclick="removeCartItem(<?php echo $item['product_id']; ?>)" style="color:var(--text-light); cursor:pointer;" aria-label="Delete Item">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- 2. Right Checkout summary Column -->
            <div class="cart-checkout-summary-card">
                <h3>Order Summary</h3>
                
                <div class="cart-totals-summary-row">
                    <span>Total Items:</span>
                    <span><?php echo $totals['total_items']; ?></span>
                </div>
                
                <div class="cart-totals-summary-row">
                    <span>Subtotal Price:</span>
                    <span>₹<?php echo Math.round($totals['subtotal']); ?></span>
                </div>
                
                <div class="cart-totals-summary-row">
                    <span>Discount:</span>
                    <span class="text-success" style="color: var(--success-color); font-weight:600;">- ₹<?php echo Math.round($totals['discount']); ?></span>
                </div>

                <!-- Coupon Section -->
                <div style="border-top:1px solid var(--border-color); border-bottom:1px solid var(--border-color); padding: 1rem 0; margin: 1rem 0;">
                    <span style="font-size:0.85rem; font-weight:700;">Promotional Coupon</span>
                    
                    <?php if (!empty($totals['coupon_code'])): ?>
                        <div style="display:flex; justify-content:space-between; align-items:center; background-color:#ecfdf5; border:1px solid #a7f3d0; padding:0.5rem 0.8rem; border-radius:var(--radius-sm); margin-top:0.5rem;">
                            <span style="font-size:0.8rem; color:#065f46; font-weight:700;">Applied: <?php echo htmlspecialchars($totals['coupon_code']); ?></span>
                            <a href="cart.php?remove_coupon=1" style="font-size:0.75rem; color:#b91c1c; font-weight:700;">Remove</a>
                        </div>
                        <div class="cart-totals-summary-row" style="margin-top:0.6rem; font-size:0.85rem;">
                            <span>Coupon Discount:</span>
                            <span class="text-success" style="color:var(--success-color); font-weight:600;">- ₹<?php echo Math.round($totals['coupon_discount']); ?></span>
                        </div>
                    <?php else: ?>
                        <div class="coupon-section">
                            <input type="text" id="couponCodeInput" class="coupon-input" placeholder="e.g. WELCOME10">
                            <button onclick="applyCouponCode()" class="btn btn-primary btn-sm">Apply</button>
                        </div>
                        <span style="font-size:0.7rem; color:var(--text-muted);">Try coupon WELCOME10 (10% off) or SAVE100 (flat ₹100 off).</span>
                    <?php endif; ?>
                </div>
                
                <div class="cart-totals-summary-row">
                    <span>Shipping Costs:</span>
                    <span>
                        <?php echo $totals['shipping'] > 0 ? '₹' . $totals['shipping'] : '<span class="badge badge-success" style="color:white; background:var(--success-color);">FREE</span>'; ?>
                    </span>
                </div>
                
                <div class="cart-totals-summary-row total-payable">
                    <span>Grand Total:</span>
                    <span>₹<?php echo Math.round($totals['grand_total']); ?></span>
                </div>
                
                <a href="checkout.php" class="btn btn-secondary btn-lg" style="width:100%; margin-top: 1.5rem;">Proceed to Checkout</a>
                
                <a href="category.php" class="btn btn-outline btn-sm" style="width:100%; margin-top:0.8rem; text-align:center;">Continue Shopping</a>
            </div>
        </div>
    <?php endif; ?>
</main>

<script>
// Update item quantity
function updateCartQty(productId, newQty) {
    if (newQty < 1) {
        removeCartItem(productId);
        return;
    }
    
    const formData = new FormData();
    formData.append("action", "update");
    formData.append("product_id", productId);
    formData.append("quantity", newQty);

    fetch("api/cart-actions.php", {
        method: "POST",
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "success") {
            location.reload();
        } else {
            showToast(data.message, "error");
        }
    });
}

// Remove item from cart
function removeCartItem(productId) {
    const formData = new FormData();
    formData.append("action", "remove");
    formData.append("product_id", productId);

    fetch("api/cart-actions.php", {
        method: "POST",
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "success") {
            location.reload();
        } else {
            showToast(data.message, "error");
        }
    });
}

// Apply coupon code via AJAX
function applyCouponCode() {
    const code = document.getElementById("couponCodeInput").value.trim();
    if (code === "") {
        showToast("Please enter a coupon code.", "error");
        return;
    }
    
    const formData = new FormData();
    formData.append("coupon_code", code);

    fetch("api/apply-coupon.php", {
        method: "POST",
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "success") {
            showToast(data.message, "success");
            setTimeout(() => {
                location.reload();
            }, 1000);
        } else {
            showToast(data.message, "error");
        }
    });
}
</script>

<?php include 'includes/footer.php'; ?>
