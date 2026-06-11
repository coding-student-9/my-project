<?php
// index.php
require_once __DIR__ . '/includes/functions.php';

// Fetch product highlights from database
try {
    $featuredProducts = $pdo->query("SELECT * FROM products WHERE is_featured = 1 LIMIT 4")->fetchAll();
    $trendingProducts = $pdo->query("SELECT * FROM products WHERE is_trending = 1 LIMIT 4")->fetchAll();
    $flashSaleProducts = $pdo->query("SELECT * FROM products WHERE is_flash_sale = 1 LIMIT 4")->fetchAll();
} catch (PDOException $e) {
    $featuredProducts = [];
    $trendingProducts = [];
    $flashSaleProducts = [];
}

$categories = getCategories();
?>

<?php include 'includes/header.php'; ?>

<!-- 1. Hero Slider Banner Section -->
<section class="hero-slider-section">
    <div class="slider-container" id="heroSlider">
        <!-- Slide 1 -->
        <div class="slide active" style="background-image: linear-gradient(rgba(255,255,255,0.1), rgba(255,255,255,0.1)); background-color: #f1f5f9;">
            <div class="container">
                <div class="slide-content">
                    <span class="slide-subtitle">Exclusive Summer Collection</span>
                    <h1 class="slide-title">Define Your Style, Your Way</h1>
                    <p class="slide-desc">Explore premium denim jackets, floral summer dresses, and accessories designed to make a statement.</p>
                    <div class="slide-actions">
                        <a href="category.php" class="btn btn-primary">Shop Collection</a>
                        <a href="category.php?category=1" class="btn btn-outline">Explore Men</a>
                    </div>
                </div>
            </div>
        </div>
        <!-- Slide 2 -->
        <div class="slide" style="background-image: linear-gradient(rgba(255,255,255,0.1), rgba(255,255,255,0.1)); background-color: #eff6ff;">
            <div class="container">
                <div class="slide-content">
                    <span class="slide-subtitle">Next Gen Gadgets</span>
                    <h1 class="slide-title">Smart Tech for Modern Life</h1>
                    <p class="slide-desc">Elevate your day-to-day with Pro Wireless noise cancelling headphones and Smart Wearable active series trackers.</p>
                    <div class="slide-actions">
                        <a href="category.php?category=4" class="btn btn-secondary">Upgrade Today</a>
                        <a href="category.php?category=4" class="btn btn-outline">View Gadgets</a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Controls -->
        <button class="slider-arrow arrow-prev" id="sliderPrevBtn" aria-label="Previous Slide">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"></polyline></svg>
        </button>
        <button class="slider-arrow arrow-next" id="sliderNextBtn" aria-label="Next Slide">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>
        </button>
    </div>
</section>

<!-- 2. Categories Circular Listings -->
<section class="section-padding">
    <div class="container">
        <div class="section-header-block">
            <h2 class="section-title">Shop by Categories</h2>
            <a href="category.php" class="btn btn-outline btn-sm">View All</a>
        </div>
        
        <div class="categories-circles-grid">
            <?php foreach ($categories as $cat): ?>
                <div class="category-circle-item" onclick="location.href='category.php?category=<?php echo $cat['id']; ?>'">
                    <div class="circle-image-wrapper">
                        <!-- Category specific placeholder/initial since we do not have uploads yet -->
                        <div class="cat-fallback"><?php echo substr($cat['category_name'], 0, 2); ?></div>
                    </div>
                    <span><?php echo htmlspecialchars($cat['category_name']); ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 3. Flash Sale Section with Countdown Timer -->
<section class="section-padding" style="background-color: var(--bg-color); padding-top: 0;">
    <div class="container">
        <div class="flash-sale-banner">
            <div class="flash-sale-info">
                <span class="badge badge-accent" style="margin-bottom: 0.8rem; font-size: 0.85rem; padding: 0.4rem 0.8rem;">FLASH SALE</span>
                <h3>Lightning Deals of the Day</h3>
                <p>Limited period stock. Grab up to 30% discounts before the clock runs out!</p>
            </div>
            
            <!-- Live Clock -->
            <div class="countdown-timer">
                <div class="timer-box">
                    <span id="timerHours" class="timer-val">00</span>
                    <span class="timer-label">Hrs</span>
                </div>
                <div class="timer-box">
                    <span id="timerMinutes" class="timer-val">00</span>
                    <span class="timer-label">Mins</span>
                </div>
                <div class="timer-box">
                    <span id="timerSeconds" class="timer-val">00</span>
                    <span class="timer-label">Secs</span>
                </div>
            </div>
        </div>

        <div class="products-grid">
            <?php foreach ($flashSaleProducts as $prod): ?>
                <?php 
                $effPrice = $prod['price'];
                if ($prod['discount'] > 0) {
                    $effPrice = $prod['price'] * (1 - ($prod['discount'] / 100));
                }
                ?>
                <div class="product-card">
                    <span class="product-card-badge badge badge-danger">SALE</span>
                    <div class="product-card-wishlist-btn" onclick="toggleWishlistAjax(<?php echo $prod['id']; ?>, this)">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>
                    </div>
                    <div class="product-card-image-wrapper">
                        <img src="<?php echo htmlspecialchars($prod['image']); ?>" alt="<?php echo htmlspecialchars($prod['title']); ?>" class="product-card-image" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        <div class="product-fallback-img" style="display:none;">
                            <?php echo substr($prod['title'], 0, 1); ?>
                        </div>
                        <div class="product-card-actions-overlay">
                            <button onclick="openQuickView(<?php echo $prod['id']; ?>)" class="btn btn-outline btn-sm" style="background:white;">Quick View</button>
                            <button onclick="addToCartAjax(<?php echo $prod['id']; ?>, 1)" class="btn btn-primary btn-sm">Add to Cart</button>
                        </div>
                    </div>
                    <div class="product-card-details">
                        <span class="product-card-brand"><?php echo htmlspecialchars($prod['brand']); ?></span>
                        <a href="product.php?id=<?php echo $prod['id']; ?>" class="product-card-title"><?php echo htmlspecialchars($prod['title']); ?></a>
                        <div class="product-card-price-row">
                            <span class="product-card-price">₹<?php echo round($effPrice); ?></span>
                            <?php if ($prod['discount'] > 0): ?>
                                <span class="product-card-price-original">₹<?php echo $prod['price']; ?></span>
                                <span class="product-card-discount-tag"><?php echo $prod['discount']; ?>% OFF</span>
                            <?php endif; ?>
                        </div>
                        <div style="margin-top: 1rem; display:flex; gap:0.5rem;">
                            <button onclick="addToComparison(<?php echo $prod['id']; ?>, '<?php echo addslashes($prod['title']); ?>', '<?php echo addslashes($prod['image']); ?>')" class="btn btn-outline btn-sm" style="width:100%; font-size:0.75rem; padding: 0.3rem;">Compare</button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 4. Featured Products -->
<section class="section-padding" style="background-color: #ffffff;">
    <div class="container">
        <div class="section-header-block">
            <h2 class="section-title">Featured Highlights</h2>
        </div>
        
        <div class="products-grid">
            <?php foreach ($featuredProducts as $prod): ?>
                <?php 
                $effPrice = $prod['price'];
                if ($prod['discount'] > 0) {
                    $effPrice = $prod['price'] * (1 - ($prod['discount'] / 100));
                }
                ?>
                <div class="product-card">
                    <span class="product-card-badge badge badge-secondary">Featured</span>
                    <div class="product-card-wishlist-btn" onclick="toggleWishlistAjax(<?php echo $prod['id']; ?>, this)">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>
                    </div>
                    <div class="product-card-image-wrapper">
                        <img src="<?php echo htmlspecialchars($prod['image']); ?>" alt="<?php echo htmlspecialchars($prod['title']); ?>" class="product-card-image" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        <div class="product-fallback-img" style="display:none;">
                            <?php echo substr($prod['title'], 0, 1); ?>
                        </div>
                        <div class="product-card-actions-overlay">
                            <button onclick="openQuickView(<?php echo $prod['id']; ?>)" class="btn btn-outline btn-sm" style="background:white;">Quick View</button>
                            <button onclick="addToCartAjax(<?php echo $prod['id']; ?>, 1)" class="btn btn-primary btn-sm">Add to Cart</button>
                        </div>
                    </div>
                    <div class="product-card-details">
                        <span class="product-card-brand"><?php echo htmlspecialchars($prod['brand']); ?></span>
                        <a href="product.php?id=<?php echo $prod['id']; ?>" class="product-card-title"><?php echo htmlspecialchars($prod['title']); ?></a>
                        <div class="product-card-price-row">
                            <span class="product-card-price">₹<?php echo round($effPrice); ?></span>
                            <?php if ($prod['discount'] > 0): ?>
                                <span class="product-card-price-original">₹<?php echo $prod['price']; ?></span>
                                <span class="product-card-discount-tag"><?php echo $prod['discount']; ?>% OFF</span>
                            <?php endif; ?>
                        </div>
                        <div style="margin-top: 1rem; display:flex; gap:0.5rem;">
                            <button onclick="addToComparison(<?php echo $prod['id']; ?>, '<?php echo addslashes($prod['title']); ?>', '<?php echo addslashes($prod['image']); ?>')" class="btn btn-outline btn-sm" style="width:100%; font-size:0.75rem; padding: 0.3rem;">Compare</button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 5. Trending Products Section -->
<section class="section-padding" style="background-color: var(--bg-color);">
    <div class="container">
        <div class="section-header-block">
            <h2 class="section-title">Trending Styles</h2>
        </div>
        
        <div class="products-grid">
            <?php foreach ($trendingProducts as $prod): ?>
                <?php 
                $effPrice = $prod['price'];
                if ($prod['discount'] > 0) {
                    $effPrice = $prod['price'] * (1 - ($prod['discount'] / 100));
                }
                ?>
                <div class="product-card">
                    <span class="product-card-badge badge badge-primary">Trending</span>
                    <div class="product-card-wishlist-btn" onclick="toggleWishlistAjax(<?php echo $prod['id']; ?>, this)">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>
                    </div>
                    <div class="product-card-image-wrapper">
                        <img src="<?php echo htmlspecialchars($prod['image']); ?>" alt="<?php echo htmlspecialchars($prod['title']); ?>" class="product-card-image" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        <div class="product-fallback-img" style="display:none;">
                            <?php echo substr($prod['title'], 0, 1); ?>
                        </div>
                        <div class="product-card-actions-overlay">
                            <button onclick="openQuickView(<?php echo $prod['id']; ?>)" class="btn btn-outline btn-sm" style="background:white;">Quick View</button>
                            <button onclick="addToCartAjax(<?php echo $prod['id']; ?>, 1)" class="btn btn-primary btn-sm">Add to Cart</button>
                        </div>
                    </div>
                    <div class="product-card-details">
                        <span class="product-card-brand"><?php echo htmlspecialchars($prod['brand']); ?></span>
                        <a href="product.php?id=<?php echo $prod['id']; ?>" class="product-card-title"><?php echo htmlspecialchars($prod['title']); ?></a>
                        <div class="product-card-price-row">
                            <span class="product-card-price">₹<?php echo round($effPrice); ?></span>
                            <?php if ($prod['discount'] > 0): ?>
                                <span class="product-card-price-original">₹<?php echo $prod['price']; ?></span>
                                <span class="product-card-discount-tag"><?php echo $prod['discount']; ?>% OFF</span>
                            <?php endif; ?>
                        </div>
                        <div style="margin-top: 1rem; display:flex; gap:0.5rem;">
                            <button onclick="addToComparison(<?php echo $prod['id']; ?>, '<?php echo addslashes($prod['title']); ?>', '<?php echo addslashes($prod['image']); ?>')" class="btn btn-outline btn-sm" style="width:100%; font-size:0.75rem; padding: 0.3rem;">Compare</button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 6. Customer Testimonials Reviews Carousel -->
<section class="section-padding" style="background-color: #ffffff;">
    <div class="container">
        <div class="section-header-block" style="text-align: center; justify-content: center;">
            <h2 class="section-title">What Our Customers Say</h2>
        </div>
        
        <div class="reviews-grid" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem; margin-top:2rem;">
            <!-- Review 1 -->
            <div style="padding:2rem; background:var(--bg-color); border:1px solid var(--border-color); border-radius:var(--radius-lg); box-shadow:var(--shadow-sm);">
                <div class="review-stars">
                    ★★★★★
                </div>
                <p style="font-size:0.95rem; color:var(--text-muted); font-style:italic; margin-bottom:1.5rem;">"Outstanding delivery speed! I bought the denim jacket and it fits like a glove. The material feels premium. UrbanLook has become my favorite online shopping site!"</p>
                <div style="display:flex; align-items:center; gap: 0.8rem;">
                    <div style="width:40px; height:40px; border-radius:50%; background:#2563eb; color:white; display:flex; align-items:center; justify-content:center; font-weight:700;">AS</div>
                    <div>
                        <h4 style="font-size:0.9rem;">Aniket Sharma</h4>
                        <span style="font-size:0.75rem; color:var(--text-muted);">Verified Buyer</span>
                    </div>
                </div>
            </div>
            <!-- Review 2 -->
            <div style="padding:2rem; background:var(--bg-color); border:1px solid var(--border-color); border-radius:var(--radius-lg); box-shadow:var(--shadow-sm);">
                <div class="review-stars">
                    ★★★★☆
                </div>
                <p style="font-size:0.95rem; color:var(--text-muted); font-style:italic; margin-bottom:1.5rem;">"I purchased the Smart Watch Fitness tracker and it is fantastic value for money. Battery lasts almost two weeks. Extremely satisfied. UI transition is smooth."</p>
                <div style="display:flex; align-items:center; gap: 0.8rem;">
                    <div style="width:40px; height:40px; border-radius:50%; background:#f97316; color:white; display:flex; align-items:center; justify-content:center; font-weight:700;">RP</div>
                    <div>
                        <h4 style="font-size:0.9rem;">Riya Patel</h4>
                        <span style="font-size:0.75rem; color:var(--text-muted);">Verified Buyer</span>
                    </div>
                </div>
            </div>
            <!-- Review 3 -->
            <div style="padding:2rem; background:var(--bg-color); border:1px solid var(--border-color); border-radius:var(--radius-lg); box-shadow:var(--shadow-sm);">
                <div class="review-stars">
                    ★★★★★
                </div>
                <p style="font-size:0.95rem; color:var(--text-muted); font-style:italic; margin-bottom:1.5rem;">"The Cold Pressed Coconut oil and California Almonds are very fresh and organic. Delivery packaging was neat. Will definitely order groceries again from here."</p>
                <div style="display:flex; align-items:center; gap: 0.8rem;">
                    <div style="width:40px; height:40px; border-radius:50%; background:#10b981; color:white; display:flex; align-items:center; justify-content:center; font-weight:700;">DK</div>
                    <div>
                        <h4 style="font-size:0.9rem;">Devendra Kumar</h4>
                        <span style="font-size:0.75rem; color:var(--text-muted);">Verified Buyer</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Slider Action JavaScript -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    const slides = document.querySelectorAll("#heroSlider .slide");
    const nextBtn = document.getElementById("sliderNextBtn");
    const prevBtn = document.getElementById("sliderPrevBtn");
    let currentSlide = 0;
    
    function showSlide(index) {
        slides[currentSlide].classList.remove("active");
        currentSlide = (index + slides.length) % slides.length;
        slides[currentSlide].classList.add("active");
    }
    
    if (nextBtn && prevBtn) {
        nextBtn.addEventListener("click", () => showSlide(currentSlide + 1));
        prevBtn.addEventListener("click", () => showSlide(currentSlide - 1));
        
        // Auto slider rotation (every 6s)
        setInterval(() => {
            showSlide(currentSlide + 1);
        }, 6000);
    }
});
</script>

<?php include 'includes/footer.php'; ?>
