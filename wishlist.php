<?php
// wishlist.php
require_once __DIR__ . '/includes/functions.php';

$wishlistItems = getWishlistItems();
?>

<?php include 'includes/header.php'; ?>

<main class="container section-padding">
    <h1 style="font-family: var(--font-title); font-size: 2rem; margin-bottom: 2rem;">My Wishlist</h1>

    <?php if (empty($wishlistItems)): ?>
        <div style="text-align:center; padding: 5rem 1.5rem; background: var(--card-bg); border-radius: var(--radius-lg); border: 1px solid var(--border-color); color:var(--text-muted); max-width: 600px; margin: 0 auto;">
            <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin-bottom:1.5rem; color:var(--text-light);"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>
            <h2>Your wishlist is empty</h2>
            <p style="margin-top:0.5rem; margin-bottom: 2rem;">Save items that you like to purchase later in your personal wishlist.</p>
            <a href="category.php" class="btn btn-primary">Start Adding Items</a>
        </div>
    <?php else: ?>
        <div class="products-grid">
            <?php foreach ($wishlistItems as $item): ?>
                <?php 
                $effPrice = $item['price'];
                if ($item['discount'] > 0) {
                    $effPrice = $item['price'] * (1 - ($item['discount'] / 100));
                }
                ?>
                <div class="product-card" id="wishlist-card-<?php echo $item['product_id']; ?>">
                    <!-- Remove Button top right -->
                    <button onclick="removeWishlistItem(<?php echo $item['product_id']; ?>)" class="product-card-wishlist-btn active" aria-label="Remove from Wishlist">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                    </button>
                    
                    <div class="product-card-image-wrapper">
                        <img src="<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>" class="product-card-image" onerror="this.src='data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%22300%22 height=%22300%22><rect width=%22300%22 height=%22300%22 fill=%22%23ccc%22/><text x=%2250%%22 y=%2250%%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-family=%22sans-serif%22 font-size=%2222%22 fill=%22%23666%22>${item['title'].charAt(0)}</text></svg>'">
                        <div class="product-card-actions-overlay">
                            <button onclick="openQuickView(<?php echo $item['product_id']; ?>)" class="btn btn-outline btn-sm" style="background:white;">Quick View</button>
                        </div>
                    </div>
                    
                    <div class="product-card-details">
                        <span class="product-card-brand"><?php echo htmlspecialchars($item['brand']); ?></span>
                        <a href="product.php?id=<?php echo $item['product_id']; ?>" class="product-card-title"><?php echo htmlspecialchars($item['title']); ?></a>
                        
                        <div class="product-card-price-row">
                            <span class="product-card-price">₹<?php echo round($effPrice); ?></span>
                            <?php if ($item['discount'] > 0): ?>
                                <span class="product-card-price-original">₹<?php echo $item['price']; ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <div style="margin-top: 1rem; display:flex; flex-direction:column; gap:0.5rem;">
                            <?php if ($item['stock'] > 0): ?>
                                <button onclick="moveItemToCart(<?php echo $item['product_id']; ?>)" class="btn btn-secondary btn-sm" style="width:100%;">Move to Cart</button>
                            <?php else: ?>
                                <button class="btn btn-outline btn-sm" style="width:100%;" disabled>Out of Stock</button>
                            <?php endif; ?>
                            <button onclick="removeWishlistItem(<?php echo $item['product_id']; ?>)" class="btn btn-outline btn-sm" style="width:100%;">Remove</button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<script>
// Remove product from wishlist via AJAX
function removeWishlistItem(productId) {
    const formData = new FormData();
    formData.append("action", "toggle");
    formData.append("product_id", productId);

    fetch("api/wishlist-actions.php", {
        method: "POST",
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "success") {
            showToast(data.message, "success");
            // Remove the card element from view
            const card = document.getElementById(`wishlist-card-${productId}`);
            if (card) {
                card.style.opacity = 0;
                card.style.transform = "scale(0.9)";
                setTimeout(() => {
                    card.remove();
                    // If no items remain, reload to show empty state
                    if (document.querySelectorAll(".product-card").length === 0) {
                        location.reload();
                    }
                }, 300);
            }
            
            // Sync badge count
            document.getElementById("wishlistBadge").innerText = data.total_items;
        } else {
            showToast(data.message, "error");
        }
    });
}

// Move product to cart (adds to cart and deletes from wishlist)
function moveItemToCart(productId) {
    // 1. Add to cart
    const cartData = new FormData();
    cartData.append("action", "add");
    cartData.append("product_id", productId);
    cartData.append("quantity", 1);

    fetch("api/cart-actions.php", {
        method: "POST",
        body: cartData
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "success") {
            // Update cart badges
            document.getElementById("cartBadge").innerText = data.total_items;
            
            // 2. Remove from wishlist
            const wishData = new FormData();
            wishData.append("action", "toggle");
            wishData.append("product_id", productId);

            fetch("api/wishlist-actions.php", {
                method: "POST",
                body: wishData
            })
            .then(res => res.json())
            .then(wdata => {
                showToast("Item moved to cart successfully!", "success");
                document.getElementById("wishlistBadge").innerText = wdata.total_items;
                
                const card = document.getElementById(`wishlist-card-${productId}`);
                if (card) {
                    card.remove();
                    if (document.querySelectorAll(".product-card").length === 0) {
                        location.reload();
                    }
                }
            });
        } else {
            showToast(data.message, "error");
        }
    });
}
</script>

<?php include 'includes/footer.php'; ?>
