<?php
// category.php
require_once __DIR__ . '/includes/functions.php';

// Pagination settings
$limit = 6; 
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Filter criteria
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$catId = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$minPrice = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? (float)$_GET['min_price'] : 0;
$maxPrice = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? (float)$_GET['max_price'] : 10000;
$rating = isset($_GET['rating']) ? (int)$_GET['rating'] : 0;
$inStock = isset($_GET['instock']) ? 1 : 0;
$brandsChecked = isset($_GET['brands']) ? (array)$_GET['brands'] : [];
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';

// Dynamic Query Construction
$sql = "SELECT p.*, c.category_name, COALESCE(avg_r.avg_rating, 0) as avg_rating, COALESCE(avg_r.review_count, 0) as review_count
        FROM products p
        JOIN categories c ON p.category_id = c.id
        LEFT JOIN (
            SELECT product_id, AVG(rating) as avg_rating, COUNT(*) as review_count 
            FROM reviews GROUP BY product_id
        ) avg_r ON p.id = avg_r.product_id";

$conditions = [];
$params = [];

if (!empty($search)) {
    $conditions[] = "(p.title LIKE :search OR p.brand LIKE :search OR p.description LIKE :search OR c.category_name LIKE :search)";
    $params['search'] = "%$search%";
}

if ($catId > 0) {
    $conditions[] = "p.category_id = :category_id";
    $params['category_id'] = $catId;
}

if ($minPrice > 0) {
    $conditions[] = "p.price * (1 - p.discount/100) >= :min_price";
    $params['min_price'] = $minPrice;
}

if ($maxPrice < 10000) {
    $conditions[] = "p.price * (1 - p.discount/100) <= :max_price";
    $params['max_price'] = $maxPrice;
}

if ($inStock) {
    $conditions[] = "p.stock > 0";
}

if (!empty($brandsChecked)) {
    $brandPlaceholders = [];
    foreach ($brandsChecked as $idx => $bName) {
        $key = 'brand_' . $idx;
        $brandPlaceholders[] = ':' . $key;
        $params[$key] = $bName;
    }
    $conditions[] = "p.brand IN (" . implode(',', $brandPlaceholders) . ")";
}

if ($rating > 0) {
    $conditions[] = "COALESCE(avg_r.avg_rating, 0) >= :rating";
    $params['rating'] = $rating;
}

// Append conditions to SQL
if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

// Fetch categories list
try {
    $categories = $pdo->query("
        SELECT id, category_name
        FROM categories
        ORDER BY category_name ASC
    ")->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}

// Fetch all distinct brands for filter panel
try {
    $distinctBrands = $pdo->query("SELECT DISTINCT brand FROM products ORDER BY brand ASC")->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $distinctBrands = [];
}

// Count total products for pagination matching
$countSql = "SELECT COUNT(*) FROM ($sql) as subquery";
try {
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalProducts = $countStmt->fetchColumn();
} catch (PDOException $e) {
    $totalProducts = 0;
}
$totalPages = ceil($totalProducts / $limit);
if ($totalPages < 1) $totalPages = 1;

// Sorting logic
$sortSql = " ORDER BY p.id DESC"; // default newest
if ($sort === 'price_low') {
    $sortSql = " ORDER BY p.price * (1 - p.discount/100) ASC";
} elseif ($sort === 'price_high') {
    $sortSql = " ORDER BY p.price * (1 - p.discount/100) DESC";
} elseif ($sort === 'best_selling') {
    // Mock best selling using stock availability or reviews
    $sortSql = " ORDER BY review_count DESC, p.stock ASC";
}

$sql .= $sortSql . " LIMIT $limit OFFSET $offset";

// Execute main query
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    $products = [];
}
?>

<?php include 'includes/header.php'; ?>

<main class="container section-padding">
    <!-- Header Summary -->
    <div style="margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.8rem; font-family: var(--font-title);">
                <?php 
                if (!empty($search)) {
                    echo "Search Results for '" . htmlspecialchars($search) . "'";
                } elseif ($catId > 0) {
                    // Fetch category name
                    $cstmt = $pdo->prepare("SELECT category_name FROM categories WHERE id = ?");
                    $cstmt->execute([$catId]);
                    $cname = $cstmt->fetchColumn();
                    echo htmlspecialchars($cname) . " Collection";
                } else {
                    echo "All Products Catalog";
                }
                ?>
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted);">Showing <?php echo count($products); ?> of <?php echo $totalProducts; ?> products found</p>
        </div>
        
        <!-- Sorting dropdown -->
        <div style="display:flex; align-items:center; gap: 0.5rem; font-size:0.9rem;">
            <label for="sortSelect" style="font-weight:600;">Sort By:</label>
            <select id="sortSelect" onchange="applySort(this.value)" style="border:1px solid var(--border-color); padding:0.4rem 0.8rem; border-radius:var(--radius-sm); cursor:pointer; background-color:var(--card-bg);">
                <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest Arrivals</option>
                <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                <option value="best_selling" <?php echo $sort === 'best_selling' ? 'selected' : ''; ?>>Best Selling</option>
            </select>
        </div>
    </div>

    <div class="listing-layout">
        <!-- 1. Sidebar Filters panel -->
        <aside class="filters-sidebar-card">
            <form action="category.php" method="GET" id="filterForm">
                <!-- Keep search and sort query values -->
                <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort); ?>">
                
                <!-- Category select -->
                <div class="filter-group">
                    <h4>Categories</h4>
                    <div class="filter-options-list">
                        <label class="filter-checkbox-label">
                            <input type="radio" name="category" value="0" <?php echo $catId === 0 ? 'checked' : ''; ?> onchange="this.form.submit()">
                            All Categories
                        </label>
                        <?php foreach($categories as $c): ?>
                            <label class="filter-checkbox-label">
                                <input type="radio" name="category" value="<?php echo $c['id']; ?>" <?php echo $catId === $c['id'] ? 'checked' : ''; ?> onchange="this.form.submit()">
                                <?php echo htmlspecialchars($c['category_name']); ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Brands select -->
                <div class="filter-group">
                    <h4>Brands</h4>
                    <div class="filter-options-list">
                        <?php foreach($distinctBrands as $brand): ?>
                            <label class="filter-checkbox-label">
                                <input type="checkbox" name="brands[]" value="<?php echo htmlspecialchars($brand); ?>" <?php echo in_array($brand, $brandsChecked) ? 'checked' : ''; ?> onchange="this.form.submit()">
                                <?php echo htmlspecialchars($brand); ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Price Range -->
                <div class="filter-group">
                    <h4>Price Range (₹)</h4>
                    <div class="price-range-inputs">
                        <input type="number" name="min_price" placeholder="Min" min="0" value="<?php echo $minPrice > 0 ? htmlspecialchars($minPrice) : ''; ?>">
                        <span>to</span>
                        <input type="number" name="max_price" placeholder="Max" min="0" value="<?php echo $maxPrice < 10000 ? htmlspecialchars($maxPrice) : ''; ?>">
                    </div>
                    <button type="submit" class="btn btn-outline btn-sm" style="width:100%; margin-top:0.8rem;">Apply Price</button>
                </div>

                <!-- Ratings check -->
                <div class="filter-group">
                    <h4>Customer Rating</h4>
                    <div class="filter-options-list">
                        <?php for($starIdx=4; $starIdx>=1; $starIdx--): ?>
                            <label class="filter-checkbox-label">
                                <input type="radio" name="rating" value="<?php echo $starIdx; ?>" <?php echo $rating === $starIdx ? 'checked' : ''; ?> onchange="this.form.submit()">
                                <?php echo $starIdx; ?>★ &amp; above
                            </label>
                        <?php endfor; ?>
                        <label class="filter-checkbox-label">
                            <input type="radio" name="rating" value="0" <?php echo $rating === 0 ? 'checked' : ''; ?> onchange="this.form.submit()">
                            Any Rating
                        </label>
                    </div>
                </div>

                <!-- Availability check -->
                <div class="filter-group">
                    <h4>Availability</h4>
                    <label class="filter-checkbox-label">
                        <input type="checkbox" name="instock" value="1" <?php echo $inStock ? 'checked' : ''; ?> onchange="this.form.submit()">
                        Exclude Out of Stock
                    </label>
                </div>
                
                <a href="category.php" class="btn btn-outline btn-sm" style="width:100%; text-align:center;">Clear Filters</a>
            </form>
        </aside>

        <!-- 2. Product Grid panel -->
        <div>
            <?php if (empty($products)): ?>
                <div style="text-align:center; padding: 4rem 1.5rem; background: var(--card-bg); border-radius: var(--radius-lg); border: 1px solid var(--border-color); color:var(--text-muted);">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin-bottom:1rem;"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <h3>No products found</h3>
                    <p style="margin-top:0.5rem;">Try adjusting your filters or search terms to find what you are looking for.</p>
                </div>
            <?php else: ?>
                <div class="products-grid">
                    <?php foreach ($products as $prod): ?>
                        <?php 
                        $effPrice = $prod['price'];
                        if ($prod['discount'] > 0) {
                            $effPrice = $prod['price'] * (1 - ($prod['discount'] / 100));
                        }
                        ?>
                        <div class="product-card">
                            <?php if ($prod['discount'] > 0): ?>
                                <span class="product-card-badge badge badge-accent">-<?php echo round($prod['discount']); ?>%</span>
                            <?php endif; ?>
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
                                    <?php if ($prod['stock'] > 0): ?>
                                        <button onclick="addToCartAjax(<?php echo $prod['id']; ?>, 1)" class="btn btn-primary btn-sm">Add to Cart</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="product-card-details">
                                <span class="product-card-brand"><?php echo htmlspecialchars($prod['brand']); ?></span>
                                <a href="product.php?id=<?php echo $prod['id']; ?>" class="product-card-title"><?php echo htmlspecialchars($prod['title']); ?></a>
                                
                                <!-- Star rating feedback -->
                                <div class="product-card-rating">
                                    <span>
                                        <?php for($i=1; $i<=5; $i++): ?>
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="<?php echo ($i <= round($prod['avg_rating'])) ? 'currentColor' : 'none'; ?>" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                                        <?php endfor; ?>
                                    </span>
                                    <span class="rating-count-label">(<?php echo $prod['review_count']; ?>)</span>
                                </div>

                                <div class="product-card-price-row">
                                    <span class="product-card-price">₹<?php echo round($effPrice); ?></span>
                                    <?php if ($prod['discount'] > 0): ?>
                                        <span class="product-card-price-original">₹<?php echo $prod['price']; ?></span>
                                    <?php endif; ?>
                                </div>
                                <div style="margin-top: 1rem; display:flex; gap:0.5rem; justify-content:space-between; align-items:center;">
                                    <button onclick="addToComparison(<?php echo $prod['id']; ?>, '<?php echo addslashes($prod['title']); ?>', '<?php echo addslashes($prod['image']); ?>')" class="btn btn-outline btn-sm" style="flex:1; font-size:0.75rem; padding: 0.3rem;">Compare</button>
                                    <span style="font-size:0.75rem; font-weight:700; color:<?php echo $prod['stock'] > 0 ? 'var(--success-color)' : 'var(--danger-color)'; ?>">
                                        <?php echo $prod['stock'] > 0 ? 'In Stock' : 'Sold Out'; ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- 3. Pagination controls -->
                <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="<?php echo getPageUrl($page - 1); ?>" class="pagination-item">&laquo;</a>
                        <?php endif; ?>
                        
                        <?php for ($pIdx=1; $pIdx<=$totalPages; $pIdx++): ?>
                            <a href="<?php echo getPageUrl($pIdx); ?>" class="pagination-item <?php echo $page === $pIdx ? 'active' : ''; ?>">
                                <?php echo $pIdx; ?>
                            </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="<?php echo getPageUrl($page + 1); ?>" class="pagination-item">&raquo;</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
// Apply sorting parameter changes
function applySort(val) {
    const urlParams = new URLSearchParams(window.location.search);
    urlParams.set('sort', val);
    urlParams.set('page', '1'); // reset page
    window.location.search = urlParams.toString();
}
</script>

<?php
// Helper to reconstruct URL with correct page number
function getPageUrl($pageNum) {
    $params = $_GET;
    $params['page'] = $pageNum;
    return 'category.php?' . http_build_query($params);
}
?>

<?php include 'includes/footer.php'; ?>
