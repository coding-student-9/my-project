<?php
// compare.php
require_once __DIR__ . '/includes/functions.php';

$idsParam = isset($_GET['ids']) ? trim($_GET['ids']) : '';
$compareProducts = [];

if (!empty($idsParam)) {
    // Parse IDs
    $ids = array_map('intval', explode(',', $idsParam));
    // Keep max 3
    $ids = array_slice($ids, 0, 3);
    
    if (!empty($ids)) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        try {
            $stmt = $pdo->prepare("
                SELECT p.*, c.category_name, COALESCE(avg_r.avg_rating, 0) as avg_rating, COALESCE(avg_r.review_count, 0) as review_count
                FROM products p
                JOIN categories c ON p.category_id = c.id
                LEFT JOIN (
                    SELECT product_id, AVG(rating) as avg_rating, COUNT(*) as review_count 
                    FROM reviews GROUP BY product_id
                ) avg_r ON p.id = avg_r.product_id
                WHERE p.id IN ($placeholders)
            ");
            $stmt->execute($ids);
            $compareProducts = $stmt->fetchAll();
        } catch (PDOException $e) {
            $compareProducts = [];
        }
    }
}
?>

<?php include 'includes/header.php'; ?>

<main class="container section-padding">
    <h1 style="font-family: var(--font-title); font-size: 2rem; margin-bottom: 2rem;">Product Comparison</h1>

    <!-- Redirect script if accessed without parameters, but has items in localStorage -->
    <?php if (empty($idsParam)): ?>
        <script>
            document.addEventListener("DOMContentLoaded", function() {
                const list = getComparisonList();
                if (list.length > 0) {
                    const ids = list.map(item => item.id).join(',');
                    window.location.href = 'compare.php?ids=' + ids;
                }
            });
        </script>
    <?php endif; ?>

    <?php if (empty($compareProducts)): ?>
        <div style="text-align:center; padding: 5rem 1.5rem; background: var(--card-bg); border-radius: var(--radius-lg); border: 1px solid var(--border-color); color:var(--text-muted); max-width: 600px; margin: 0 auto;">
            <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin-bottom:1.5rem; color:var(--text-light);"><path d="M16 3h5v5M4 20L20 4M20 16v5h-5M4 4l16 16"/></svg>
            <h2>No products to compare</h2>
            <p style="margin-top:0.5rem; margin-bottom: 2rem;">Add products to compare from our categories browse page to audit their features side-by-side.</p>
            <a href="category.php" class="btn btn-primary">Browse Catalog</a>
        </div>
    <?php else: ?>
        <div style="overflow-x:auto;">
            <table class="compare-table">
                <tbody>
                    <!-- Row 1: Product Header -->
                    <tr>
                        <td>Product Details</td>
                        <?php foreach($compareProducts as $prod): ?>
                            <td>
                                <div class="compare-product-header">
                                    <img src="<?php echo htmlspecialchars($prod['image']); ?>" alt="item" class="compare-product-img" onerror="this.src='data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%22100%22 height=%22100%22><rect width=%22100%22 height=%22100%22 fill=%22%23ccc%22/><text x=%2250%%22 y=%2250%%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-family=%22sans-serif%22 font-size=%2228%22 fill=%22%23666%22>${prod['title'].charAt(0)}</text></svg>'">
                                    <span style="font-weight:700; font-size:0.95rem; margin-top:0.5rem;"><?php echo htmlspecialchars($prod['title']); ?></span>
                                    <span style="font-size:0.8rem; color:var(--text-muted);"><?php echo htmlspecialchars($prod['brand']); ?></span>
                                    <span class="compare-remove-btn" onclick="removeFromComparison(<?php echo $prod['id']; ?>)">Remove Spec</span>
                                </div>
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <!-- Row 2: Price -->
                    <tr>
                        <td>Price</td>
                        <?php foreach($compareProducts as $prod): ?>
                            <?php 
                            $effPrice = $prod['price'];
                            if ($prod['discount'] > 0) {
                                $effPrice = $prod['price'] * (1 - ($prod['discount'] / 100));
                            }
                            ?>
                            <td>
                                <span style="font-weight:800; font-size:1.2rem; color:var(--primary-color);">₹<?php echo round($effPrice); ?></span>
                                <?php if($prod['discount'] > 0): ?>
                                    <br><span style="text-decoration:line-through; font-size:0.85rem; color:var(--text-light);">₹<?php echo $prod['price']; ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <!-- Row 3: Rating -->
                    <tr>
                        <td>Ratings</td>
                        <?php foreach($compareProducts as $prod): ?>
                            <td>
                                <div class="product-card-rating" style="justify-content:center;">
                                    <span>
                                        <?php for($i=1; $i<=5; $i++): ?>
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="<?php echo ($i <= round($prod['avg_rating'])) ? 'currentColor' : 'none'; ?>" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                                        <?php endfor; ?>
                                    </span>
                                    <span class="rating-count-label">(<?php echo $prod['review_count']; ?> Reviews)</span>
                                </div>
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <!-- Row 4: Availability -->
                    <tr>
                        <td>Availability</td>
                        <?php foreach($compareProducts as $prod): ?>
                            <td>
                                <span style="font-weight:700; color: <?php echo ($prod['stock'] > 0) ? 'var(--success-color)' : 'var(--danger-color)'; ?>">
                                    <?php echo ($prod['stock'] > 0) ? 'In Stock (' . $prod['stock'] . ' left)' : 'Sold Out'; ?>
                                </span>
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <!-- Row 5: Category -->
                    <tr>
                        <td>Category</td>
                        <?php foreach($compareProducts as $prod): ?>
                            <td><?php echo htmlspecialchars($prod['category_name']); ?></td>
                        <?php endforeach; ?>
                    </tr>

                    <!-- Row 6: Description Summary -->
                    <tr>
                        <td>Overview</td>
                        <?php foreach($compareProducts as $prod): ?>
                            <td style="font-size:0.85rem; color:var(--text-muted); text-align:left; vertical-align:top; line-height:1.5;">
                                <?php echo htmlspecialchars(substr($prod['description'], 0, 150)); ?>...
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <!-- Row 7: Action CTA -->
                    <tr>
                        <td>Action</td>
                        <?php foreach($compareProducts as $prod): ?>
                            <td>
                                <?php if ($prod['stock'] > 0): ?>
                                    <button onclick="addToCartAjax(<?php echo $prod['id']; ?>, 1)" class="btn btn-primary btn-sm">Add to Cart</button>
                                <?php else: ?>
                                    <button class="btn btn-outline btn-sm" disabled>Sold Out</button>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>

<?php include 'includes/footer.php'; ?>
