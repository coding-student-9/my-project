<?php
// api/quick-view.php
require_once __DIR__ . '/../includes/functions.php';

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($productId <= 0) {
    echo '<p class="text-center text-muted">Invalid product ID.</p>';
    exit();
}

$product = getProductById($productId);
if (!$product) {
    echo '<p class="text-center text-muted">Product not found.</p>';
    exit();
}

// Calculate price variables
$price = $product['price'];
$discount = $product['discount'];
$effectivePrice = $price;
if ($discount > 0) {
    $effectivePrice = $price * (1 - ($discount / 100));
}

// Fetch rating average
$stmt = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as count FROM reviews WHERE product_id = :pid");
$stmt->execute(['pid' => $productId]);
$reviewStats = $stmt->fetch();
$avgRating = $reviewStats['avg_rating'] ? round($reviewStats['avg_rating'], 1) : 0;
$reviewCount = $reviewStats['count'];
?>

<div class="product-details-grid" style="grid-template-columns: 1fr 1fr; gap: 2rem;">
    <!-- Gallery -->
    <div class="details-gallery-column" style="display:flex; justify-content:center; align-items:center; background-color:var(--bg-color); border-radius:var(--radius-md); padding:1rem; border:1px solid var(--border-color);">
        <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['title']); ?>" style="max-height: 300px; object-fit: contain; width: 100%;" onerror="this.src='data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%22300%22 height=%22300%22><rect width=%22300%22 height=%22300%22 fill=%22%23f3f4f6%22/><text x=%2250%%22 y=%2250%%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-family=%22sans-serif%22 font-size=%2222%22 fill=%22%239CA3AF%22>${product['title'].charAt(0)}</text></svg>'">
    </div>
    
    <!-- Product Specs -->
    <div class="details-info-column" style="display:flex; flex-direction:column; justify-content:center;">
        <span class="product-card-brand" style="font-size:0.8rem; letter-spacing:1px;"><?php echo htmlspecialchars($product['brand']); ?></span>
        <h2 class="details-title" style="font-size:1.6rem; margin-bottom:0.5rem; line-height:1.3;"><?php echo htmlspecialchars($product['title']); ?></h2>
        
        <!-- Ratings -->
        <div class="details-meta-row" style="margin-bottom:1rem; gap: 0.5rem;">
            <div class="product-card-rating">
                <span class="rating-stars-fill">
                    <?php for($i=1; $i<=5; $i++): ?>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="<?php echo ($i <= round($avgRating)) ? 'currentColor' : 'none'; ?>" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                    <?php endfor; ?>
                </span>
                <span class="rating-count-label">(<?php echo $reviewCount; ?> Reviews)</span>
            </div>
            &bull;
            <span class="badge <?php echo ($product['stock'] > 0) ? 'badge-success' : 'badge-danger'; ?>">
                <?php echo ($product['stock'] > 0) ? 'In Stock' : 'Out of Stock'; ?>
            </span>
        </div>
        
        <!-- Pricing -->
        <div class="details-price-row" style="margin-bottom:1rem; padding:0.8rem;">
            <span class="details-price" style="font-size:1.6rem;">₹<?php echo round($effectivePrice); ?></span>
            <?php if($discount > 0): ?>
                <span class="details-price-original" style="font-size:1.05rem;">₹<?php echo $price; ?></span>
                <span class="badge badge-accent"><?php echo $discount; ?>% OFF</span>
            <?php endif; ?>
        </div>
        
        <!-- Description -->
        <div class="details-description-block" style="margin-bottom:1.2rem;">
            <p style="font-size:0.88rem; line-height:1.5; color:var(--text-muted);">
                <?php echo htmlspecialchars(substr($product['description'], 0, 180)); ?>...
            </p>
        </div>
        
        <!-- Action Buttons -->
        <div class="details-actions-block" style="gap: 0.8rem; margin-bottom: 0;">
            <?php if ($product['stock'] > 0): ?>
                <button onclick="addToCartAjax(<?php echo $product['id']; ?>, 1); closeQuickView();" class="btn btn-primary btn-sm">Add to Cart</button>
            <?php else: ?>
                <button class="btn btn-outline btn-sm" disabled>Out of Stock</button>
            <?php endif; ?>
            <a href="product.php?id=<?php echo $product['id']; ?>" class="btn btn-outline btn-sm">Full Specs</a>
        </div>
    </div>
</div>
