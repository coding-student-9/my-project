<?php
// product.php
require_once __DIR__ . '/includes/functions.php';

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($productId <= 0) {
    setFlashMessage('error', 'Invalid product selection.');
    header("Location: index.php");
    exit();
}

$product = getProductById($productId);
if (!$product) {
    setFlashMessage('error', 'Product not found.');
    header("Location: index.php");
    exit();
}

// Add to recently viewed list
addToRecentlyViewed($productId);

// Calculate price variables
$price = $product['price'];
$discount = $product['discount'];
$effectivePrice = $price;
if ($discount > 0) {
    $effectivePrice = $price * (1 - ($discount / 100));
}

// Process review submission
$reviewError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!isLoggedIn()) {
        setFlashMessage('warning', 'Please login to submit a review.');
        $_SESSION['redirect_after_login'] = 'product.php?id=' . $productId;
        header("Location: login.php");
        exit();
    }
    
    $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
    $reviewText = trim($_POST['review_text']);
    $userId = $_SESSION['user_id'];
    
    if ($rating < 1 || $rating > 5) {
        $reviewError = 'Please select a star rating between 1 and 5.';
    } elseif (empty($reviewText)) {
        $reviewError = 'Please write a review comment.';
    } else {
        $imagePath = null;
        // Handle image upload
        if (isset($_FILES['review_image']) && $_FILES['review_image']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['review_image']['tmp_name'];
            $fileName = $_FILES['review_image']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
            if (in_array($fileExtension, $allowedExtensions)) {
                // Ensure directory exists
                $uploadDir = __DIR__ . '/uploads/reviews/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
                $destPath = $uploadDir . $newFileName;
                
                if (move_uploaded_file($fileTmpPath, $destPath)) {
                    $imagePath = 'uploads/reviews/' . $newFileName;
                }
            }
        }
        
        try {
            $stmt = $pdo->prepare("INSERT INTO reviews (user_id, product_id, rating, review, image) VALUES (:user_id, :product_id, :rating, :review, :image)");
            $stmt->execute([
                'user_id' => $userId,
                'product_id' => $productId,
                'rating' => $rating,
                'review' => $reviewText,
                'image' => $imagePath
            ]);
            
            setFlashMessage('success', 'Thank you! Your review has been submitted successfully.');
            header("Location: product.php?id=" . $productId);
            exit();
        } catch (PDOException $e) {
            $reviewError = 'Failed to submit review: ' . $e->getMessage();
        }
    }
}

// Fetch all reviews for this product
try {
    $stmt = $pdo->prepare("SELECT r.*, u.name as user_name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.product_id = :pid ORDER BY r.created_at DESC");
    $stmt->execute(['pid' => $productId]);
    $reviews = $stmt->fetchAll();
    
    // Calculate average rating
    $avgRating = 0;
    if (count($reviews) > 0) {
        $totalRating = array_sum(array_column($reviews, 'rating'));
        $avgRating = round($totalRating / count($reviews), 1);
    }
} catch (PDOException $e) {
    $reviews = [];
    $avgRating = 0;
}

// Fetch related products (same category, excluding current)
try {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE category_id = :cat_id AND id != :pid LIMIT 4");
    $stmt->execute(['cat_id' => $product['category_id'], 'pid' => $productId]);
    $relatedProducts = $stmt->fetchAll();
} catch (PDOException $e) {
    $relatedProducts = [];
}

// Frequently Bought Together (FBT) Mock: Current product + another related product
$fbtProduct = null;
if (!empty($relatedProducts)) {
    $fbtProduct = $relatedProducts[0];
}
?>

<?php include 'includes/header.php'; ?>

<main class="container section-padding">
    <div class="product-details-grid">
        <!-- 1. Left Gallery Column -->
        <div class="details-gallery-column">
            <!-- Main Image Zoom container -->
            <div class="details-main-img-wrapper" id="zoomContainer">
                <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['title']); ?>" id="mainProductImg" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                <div class="product-fallback-img" style="display:none; font-size: 5rem;">
                    <?php echo substr($product['title'], 0, 1); ?>
                </div>
            </div>
            
            <!-- Thumbnails grid -->
            <div class="details-thumbnails-row">
                <div class="thumbnail-item active" onclick="changeImage('<?php echo htmlspecialchars($product['image']); ?>', this)">
                    <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['title']); ?>">
                </div>
                <!-- Mock secondary images using category defaults to complete the gallery visual look -->
                <div class="thumbnail-item" onclick="changeImage('data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%22300%22 height=%22300%22><rect width=%22300%22 height=%22300%22 fill=%22%23eaeaea%22/><text x=%2250%%22 y=%2250%%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-family=%22sans-serif%22 font-size=%2216%22 fill=%22%239CA3AF%22>Alternate View 1</text></svg>', this)">
                    <img src="data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%2270%22 height=%2270%22><rect width=%2270%22 height=%2270%22 fill=%22%23eaeaea%22/><text x=%2250%%22 y=%2250%%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-family=%22sans-serif%22 font-size=%2212%22 fill=%22%23999%22>Alt 1</text></svg>" alt="Alt 1">
                </div>
                <div class="thumbnail-item" onclick="changeImage('data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%22300%22 height=%22300%22><rect width=%22300%22 height=%22300%22 fill=%22%23d5d5d5%22/><text x=%2250%%22 y=%2250%%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-family=%22sans-serif%22 font-size=%2216%22 fill=%22%239CA3AF%22>Alternate View 2</text></svg>', this)">
                    <img src="data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%2270%22 height=%2270%22><rect width=%2270%22 height=%2270%22 fill=%22%23d5d5d5%22/><text x=%2250%%22 y=%2250%%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-family=%22sans-serif%22 font-size=%2212%22 fill=%22%23999%22>Alt 2</text></svg>" alt="Alt 2">
                </div>
            </div>
        </div>

        <!-- 2. Right Info Column -->
        <div class="details-info-column">
            <span class="product-card-brand" style="font-size:0.9rem; letter-spacing:1px; margin-bottom:0.5rem; font-weight:700;"><?php echo htmlspecialchars($product['brand']); ?></span>
            <h1 class="details-title"><?php echo htmlspecialchars($product['title']); ?></h1>
            
            <!-- Ratings and stock -->
            <div class="details-meta-row">
                <div class="product-card-rating">
                    <span style="font-size: 1.1rem;">
                        <?php for($i=1; $i<=5; $i++): ?>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="<?php echo ($i <= round($avgRating)) ? 'currentColor' : 'none'; ?>" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                        <?php endfor; ?>
                    </span>
                    <span class="rating-count-label" style="font-size:0.9rem; font-weight:600;"><?php echo $avgRating; ?> Rating (<?php echo count($reviews); ?> customer reviews)</span>
                </div>
                &bull;
                <span style="font-weight: 700; color: <?php echo ($product['stock'] > 0) ? 'var(--success-color)' : 'var(--danger-color)'; ?>">
                    <?php 
                    if ($product['stock'] > 10) {
                        echo "In Stock";
                    } elseif ($product['stock'] > 0) {
                        echo "Hurry! Only " . $product['stock'] . " items left";
                    } else {
                        echo "Out of Stock";
                    }
                    ?>
                </span>
            </div>

            <!-- Price grid -->
            <div class="details-price-row">
                <span class="details-price">₹<?php echo round($effectivePrice); ?></span>
                <?php if($discount > 0): ?>
                    <span class="details-price-original">₹<?php echo $price; ?></span>
                    <span class="badge badge-accent" style="padding:0.4rem 0.8rem; font-size:0.85rem;"><?php echo round($discount); ?>% OFF</span>
                <?php endif; ?>
            </div>

            <!-- Description -->
            <div class="details-description-block">
                <h3 style="font-size:1.1rem; margin-bottom:0.5rem;">Product Description</h3>
                <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
            </div>

            <!-- Shopping counter Actions -->
            <div class="details-actions-block">
                <?php if ($product['stock'] > 0): ?>
                    <!-- Quantity Input Selector -->
                    <div class="qty-counter" style="height: 48px; border-radius: var(--radius-md);">
                        <button class="qty-btn" onclick="adjustQtyVal(-1)" style="width:36px; height:100%;">-</button>
                        <input type="number" id="purchaseQty" value="1" min="1" max="<?php echo $product['stock']; ?>" readonly style="width:50px; text-align:center; height:100%; font-weight:700; border:none; background:transparent;">
                        <button class="qty-btn" onclick="adjustQtyVal(1)" style="width:36px; height:100%;">+</button>
                    </div>

                    <button onclick="addSelectedToCart()" class="btn btn-primary btn-lg" style="flex-grow: 1;">Add to Cart</button>
                    
                    <button onclick="buyNow()" class="btn btn-accent btn-lg" style="flex-grow: 1;">Buy Now</button>
                <?php else: ?>
                    <button class="btn btn-outline btn-lg" style="width: 100%;" disabled>Temporarily Out of Stock</button>
                <?php endif; ?>

                <button onclick="toggleWishlistAjax(<?php echo $product['id']; ?>, this)" class="btn btn-outline <?php echo isInWishlist($product['id']) ? 'active' : ''; ?>" style="width: 48px; height: 48px; padding: 0; display:flex; align-items:center; justify-content:center; border-radius:var(--radius-md);" aria-label="Save to Wishlist">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>
                </button>
            </div>
            
            <div style="margin-top: 1rem;">
                <button onclick="addToComparison(<?php echo $product['id']; ?>, '<?php echo addslashes($product['title']); ?>', '<?php echo addslashes($product['image']); ?>')" class="btn btn-outline btn-sm">Compare Product Details</button>
            </div>
        </div>
    </div>

    <!-- 3. Frequently Bought Together (Bundle widget) -->
    <?php if ($fbtProduct): ?>
        <?php 
        $fbtEffPrice = $fbtProduct['price'];
        if ($fbtProduct['discount'] > 0) {
            $fbtEffPrice = $fbtProduct['price'] * (1 - ($fbtProduct['discount'] / 100));
        }
        $combinedPrice = $effectivePrice + $fbtEffPrice;
        ?>
        <section class="reviews-section-card" style="margin-top: 3rem; background: var(--bg-color);">
            <h3 style="font-size: 1.2rem; margin-bottom: 1.2rem; font-family: var(--font-title);">Frequently Bought Together</h3>
            <div style="display:flex; align-items:center; gap: 1.5rem; flex-wrap:wrap;">
                <!-- Product 1 -->
                <div style="display:flex; align-items:center; gap: 0.8rem; background: var(--card-bg); padding:0.8rem; border-radius: var(--radius-md); border:1px solid var(--border-color);">
                    <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="item1" style="width: 50px; height:50px; object-fit: cover;">
                    <div>
                        <p style="font-size:0.85rem; font-weight:600;"><?php echo htmlspecialchars(substr($product['title'],0,25)); ?>...</p>
                        <span style="font-size:0.85rem; font-weight:700;">₹<?php echo round($effectivePrice); ?></span>
                    </div>
                </div>
                
                <span style="font-size: 1.5rem; font-weight: 700; color: var(--text-light);">+</span>
                
                <!-- Product 2 -->
                <div style="display:flex; align-items:center; gap: 0.8rem; background: var(--card-bg); padding:0.8rem; border-radius: var(--radius-md); border:1px solid var(--border-color);">
                    <img src="<?php echo htmlspecialchars($fbtProduct['image']); ?>" alt="item2" style="width: 50px; height:50px; object-fit: cover;">
                    <div>
                        <a href="product.php?id=<?php echo $fbtProduct['id']; ?>" style="font-size:0.85rem; font-weight:600; color: var(--secondary-color);"><?php echo htmlspecialchars(substr($fbtProduct['title'],0,25)); ?>...</a>
                        <br><span style="font-size:0.85rem; font-weight:700;">₹<?php echo round($fbtEffPrice); ?></span>
                    </div>
                </div>
                
                <!-- Pricing Box & Combined Checkout -->
                <div style="margin-left:auto; display:flex; align-items:center; gap:1.2rem; flex-wrap:wrap;">
                    <div>
                        <span style="font-size: 0.85rem; color:var(--text-muted);">Bundle Total Price:</span>
                        <h4 style="font-size: 1.4rem; color:var(--accent-color);">₹<?php echo round($combinedPrice); ?></h4>
                    </div>
                    <button onclick="addBundleToCart(<?php echo $product['id']; ?>, <?php echo $fbtProduct['id']; ?>)" class="btn btn-accent btn-sm">Add Bundle to Cart</button>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- 4. Reviews & Ratings Submission Grid -->
    <div style="display:grid; grid-template-columns: 1fr; gap: 2rem; margin-top: 3rem;">
        <!-- Add a Review form -->
        <div class="reviews-section-card" style="margin-top:0;">
            <h3 style="font-size: 1.3rem; margin-bottom: 1.2rem; font-family: var(--font-title); border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem;">Write a Review</h3>
            
            <?php if (!isLoggedIn()): ?>
                <div style="text-align:center; padding: 2rem 1rem;">
                    <p style="color:var(--text-muted); margin-bottom:1rem;">You must be logged in to write a product review.</p>
                    <a href="login.php" class="btn btn-outline btn-sm">Sign In / Register</a>
                </div>
            <?php else: ?>
                <?php if (!empty($reviewError)): ?>
                    <p style="color:var(--danger-color); font-weight:600; margin-bottom:1rem;"><?php echo htmlspecialchars($reviewError); ?></p>
                <?php endif; ?>
                
                <form action="product.php?id=<?php echo $productId; ?>" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="submit_review" value="1">
                    
                    <div class="form-group-block">
                        <label>Your Rating</label>
                        <!-- Stars layout reversed for css selector support -->
                        <div class="stars-rating-input">
                            <input type="radio" id="star5" name="rating" value="5" required><label for="star5" title="5 stars">★</label>
                            <input type="radio" id="star4" name="rating" value="4"><label for="star4" title="4 stars">★</label>
                            <input type="radio" id="star3" name="rating" value="3"><label for="star3" title="3 stars">★</label>
                            <input type="radio" id="star2" name="rating" value="2"><label for="star2" title="2 stars">★</label>
                            <input type="radio" id="star1" name="rating" value="1"><label for="star1" title="1 star">★</label>
                        </div>
                    </div>
                    
                    <div class="form-group-block">
                        <label for="reviewText">Review Comments</label>
                        <textarea name="review_text" id="reviewText" rows="4" required placeholder="Share your experience with this product..."></textarea>
                    </div>
                    
                    <div class="form-group-block">
                        <label for="reviewImage">Upload Product Image (Optional)</label>
                        <input type="file" name="review_image" id="reviewImage" accept="image/*">
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="margin-top:0.5rem;">Submit Review</button>
                </form>
            <?php endif; ?>
        </div>

        <!-- Reviews timeline list -->
        <div class="reviews-section-card" style="margin-top:0;">
            <h3 style="font-size: 1.3rem; margin-bottom: 1.2rem; font-family: var(--font-title); border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem;">Customer Reviews (<?php echo count($reviews); ?>)</h3>
            
            <?php if (empty($reviews)): ?>
                <p class="text-center text-muted" style="padding: 2rem 0;">No reviews yet for this product. Be the first to review!</p>
            <?php else: ?>
                <div class="reviews-list-timeline">
                    <?php foreach ($reviews as $rev): ?>
                        <div class="review-item-row">
                            <div class="review-author-meta">
                                <span class="review-author-name"><?php echo htmlspecialchars($rev['user_name']); ?></span>
                                <span class="review-date"><?php echo date('d M Y, h:i A', strtotime($rev['created_at'])); ?></span>
                            </div>
                            
                            <div class="review-stars">
                                <?php for($i=1;$i<=5;$i++) echo ($i <= $rev['rating']) ? '★' : '☆'; ?>
                            </div>
                            
                            <p class="review-text-content"><?php echo nl2br(htmlspecialchars($rev['review'])); ?></p>
                            
                            <?php if (!empty($rev['image'])): ?>
                                <img src="<?php echo htmlspecialchars($rev['image']); ?>" alt="Review Image" class="review-image-attachment">
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- 5. Related Products Section -->
    <?php if (!empty($relatedProducts)): ?>
        <section class="section-padding" style="padding-bottom: 0;">
            <div class="section-header-block">
                <h2 class="section-title">Related Products</h2>
            </div>
            
            <div class="products-grid">
                <?php foreach ($relatedProducts as $rprod): ?>
                    <?php 
                    $reffPrice = $rprod['price'];
                    if ($rprod['discount'] > 0) {
                        $reffPrice = $rprod['price'] * (1 - ($rprod['discount'] / 100));
                    }
                    ?>
                    <div class="product-card">
                        <div class="product-card-wishlist-btn" onclick="toggleWishlistAjax(<?php echo $rprod['id']; ?>, this)">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>
                        </div>
                        <div class="product-card-image-wrapper">
                            <img src="<?php echo htmlspecialchars($rprod['image']); ?>" alt="<?php echo htmlspecialchars($rprod['title']); ?>" class="product-card-image">
                            <div class="product-card-actions-overlay">
                                <button onclick="openQuickView(<?php echo $rprod['id']; ?>)" class="btn btn-outline btn-sm" style="background:white;">Quick View</button>
                                <?php if ($rprod['stock'] > 0): ?>
                                    <button onclick="addToCartAjax(<?php echo $rprod['id']; ?>, 1)" class="btn btn-primary btn-sm">Add to Cart</button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="product-card-details">
                            <span class="product-card-brand"><?php echo htmlspecialchars($rprod['brand']); ?></span>
                            <a href="product.php?id=<?php echo $rprod['id']; ?>" class="product-card-title"><?php echo htmlspecialchars($rprod['title']); ?></a>
                            <div class="product-card-price-row">
                                <span class="product-card-price">₹<?php echo round($reffPrice); ?></span>
                                <?php if ($rprod['discount'] > 0): ?>
                                    <span class="product-card-price-original">₹<?php echo $rprod['price']; ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</main>

<script>
// Image swap handler
function changeImage(src, thumbElement) {
    document.getElementById("mainProductImg").src = src;
    
    // Toggle active thumbnail styling
    document.querySelectorAll(".thumbnail-item").forEach(item => {
        item.classList.remove("active");
    });
    thumbElement.classList.add("active");
}

// Purchase Quantity adjuster
function adjustQtyVal(amount) {
    const qtyInput = document.getElementById("purchaseQty");
    let current = parseInt(qtyInput.value);
    let min = parseInt(qtyInput.min);
    let max = parseInt(qtyInput.max);
    
    let target = current + amount;
    if (target >= min && target <= max) {
        qtyInput.value = target;
    }
}

// Add selected item with quantity to Cart
function addSelectedToCart() {
    const qty = parseInt(document.getElementById("purchaseQty").value);
    addToCartAjax(<?php echo $product['id']; ?>, qty);
}

// Buy Now action (add to cart and redirect directly to checkout)
function buyNow() {
    const qty = parseInt(document.getElementById("purchaseQty").value);
    const formData = new FormData();
    formData.append("action", "add");
    formData.append("product_id", <?php echo $product['id']; ?>);
    formData.append("quantity", qty);

    fetch("api/cart-actions.php", {
        method: "POST",
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "success") {
            window.location.href = "checkout.php";
        } else {
            showToast(data.message, "error");
        }
    });
}

// Bundle deal checkout
function addBundleToCart(id1, id2) {
    // Add product 1
    const p1 = fetch("api/cart-actions.php", {
        method: "POST",
        body: new URLSearchParams({ action: 'add', product_id: id1, quantity: 1 })
    }).then(res => res.json());

    // Add product 2
    const p2 = fetch("api/cart-actions.php", {
        method: "POST",
        body: new URLSearchParams({ action: 'add', product_id: id2, quantity: 1 })
    }).then(res => res.json());

    Promise.all([p1, p2]).then(results => {
        const failed = results.find(r => r.status !== 'success');
        if (failed) {
            showToast("One or more bundle items could not be added: " + failed.message, "error");
        } else {
            showToast("Frequently Bought Together bundle added to cart!", "success");
            // Refresh Header cart count and toggle side-cart
            document.getElementById("cartBadge").innerText = results[1].total_items;
            const sidebar = document.getElementById("cartSidebar");
            if (sidebar) {
                sidebar.classList.add("active");
                fetchSidebarCart();
            }
        }
    });
}

// 6. Premium Hover Zoom Effect script
const zoomContainer = document.getElementById("zoomContainer");
const mainImg = document.getElementById("mainProductImg");

if (zoomContainer && mainImg) {
    zoomContainer.addEventListener("mousemove", function(e) {
        const rect = e.target.getBoundingClientRect();
        
        // Calculate coordinates relative to container (percentages)
        const x = ((e.clientX - rect.left) / rect.width) * 100;
        const y = ((e.clientY - rect.top) / rect.height) * 100;
        
        mainImg.style.transformOrigin = `${x}% ${y}%`;
        mainImg.style.transform = "scale(2.2)";
    });
    
    zoomContainer.addEventListener("mouseleave", function() {
        mainImg.style.transform = "scale(1)";
        mainImg.style.transformOrigin = "center center";
    });
}
</script>

<?php include 'includes/footer.php'; ?>
