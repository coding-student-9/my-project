<?php
// admin/products.php
require_once __DIR__ . '/includes/admin-header.php';

$errors = [];
$success = '';

// Handle Delete Product Action
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $delId = (int)$_GET['id'];
    
    try {
        // Fetch image path to delete file from disk
        $stmt = $pdo->prepare("SELECT image FROM products WHERE id = ?");
        $stmt->execute([$delId]);
        $imgFile = $stmt->fetchColumn();
        
        if ($imgFile && file_exists(__DIR__ . '/../' . $imgFile) && !str_contains($imgFile, 'data:image')) {
            unlink(__DIR__ . '/../' . $imgFile);
        }
        
        $del = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $del->execute([$delId]);
        
        setFlashMessage('success', 'Product deleted successfully.');
        header("Location: products.php");
        exit();
    } catch (PDOException $e) {
        $errors[] = "Failed to delete product: " . $e->getMessage();
    }
}

// Handle Add/Edit Product Submission
$editMode = false;
$productId = 0;
$title = '';
$description = '';
$categoryId = 0;
$brand = '';
$price = '';
$discount = 0;
$stock = '';
$isFeatured = 0;
$isTrending = 0;
$isFlashSale = 0;
$existingImage = '';

// Load product values for edit mode
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $editMode = true;
    $productId = (int)$_GET['id'];
    
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$productId]);
    $prod = $stmt->fetch();
    
    if ($prod) {
        $title = $prod['title'];
        $description = $prod['description'];
        $categoryId = $prod['category_id'];
        $brand = $prod['brand'];
        $price = $prod['price'];
        $discount = $prod['discount'];
        $stock = $prod['stock'];
        $isFeatured = $prod['is_featured'];
        $isTrending = $prod['is_trending'];
        $isFlashSale = $prod['is_flash_sale'];
        $existingImage = $prod['image'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_product'])) {
    $productId = (int)$_POST['product_id'];
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $categoryId = (int)$_POST['category_id'];
    $brand = trim($_POST['brand']);
    $price = (float)$_POST['price'];
    $discount = (float)$_POST['discount'];
    $stock = (int)$_POST['stock'];
    $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
    $isTrending = isset($_POST['is_trending']) ? 1 : 0;
    $isFlashSale = isset($_POST['is_flash_sale']) ? 1 : 0;
    $existingImage = $_POST['existing_image'];
    
    if (empty($title)) $errors[] = "Product title is required.";
    if (empty($description)) $errors[] = "Description is required.";
    if ($categoryId <= 0) $errors[] = "Please select a valid category.";
    if (empty($brand)) $errors[] = "Brand name is required.";
    if ($price <= 0) $errors[] = "Price must be greater than 0.";
    if ($stock < 0) $errors[] = "Stock cannot be negative.";
    
    $imagePath = $existingImage;
    // Handle product image upload
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['product_image']['tmp_name'];
        $fileName = $_FILES['product_image']['name'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        if (in_array($fileExtension, $allowedExtensions)) {
            $uploadDir = __DIR__ . '/../assets/images/products/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            // Delete old file if updating
            if (!empty($existingImage) && file_exists(__DIR__ . '/../' . $existingImage) && !str_contains($existingImage, 'data:image')) {
                unlink(__DIR__ . '/../' . $existingImage);
            }
            
            $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
            $destPath = $uploadDir . $newFileName;
            
            if (move_uploaded_file($fileTmpPath, $destPath)) {
                $imagePath = 'assets/images/products/' . $newFileName;
            } else {
                $errors[] = "Failed to save uploaded image file.";
            }
        } else {
            $errors[] = "Invalid image file format. Allowed: JPG, PNG, WEBP, GIF.";
        }
    }
    
    // If no image uploaded and not in edit mode, set standard placeholder
    if (empty($imagePath)) {
        $imagePath = 'assets/images/products/placeholder.jpg';
    }
    
    if (empty($errors)) {
        try {
            if ($productId > 0) {
                // Update product SQL
                $stmt = $pdo->prepare("
                    UPDATE products SET 
                        title = :title, description = :description, category_id = :category_id,
                        brand = :brand, price = :price, discount = :discount, image = :image,
                        stock = :stock, is_featured = :is_featured, is_trending = :is_trending,
                        is_flash_sale = :is_flash_sale 
                    WHERE id = :id
                ");
                $stmt->execute([
                    'title' => $title,
                    'description' => $description,
                    'category_id' => $categoryId,
                    'brand' => $brand,
                    'price' => $price,
                    'discount' => $discount,
                    'image' => $imagePath,
                    'stock' => $stock,
                    'is_featured' => $isFeatured,
                    'is_trending' => $isTrending,
                    'is_flash_sale' => $isFlashSale,
                    'id' => $productId
                ]);
                
                setFlashMessage('success', 'Product updated successfully.');
            } else {
                // Insert product SQL
                $stmt = $pdo->prepare("
                    INSERT INTO products (
                        title, description, category_id, brand, price, discount, image, stock,
                        is_featured, is_trending, is_flash_sale
                    ) VALUES (
                        :title, :description, :category_id, :brand, :price, :discount, :image, :stock,
                        :is_featured, :is_trending, :is_flash_sale
                    )
                ");
                $stmt->execute([
                    'title' => $title,
                    'description' => $description,
                    'category_id' => $categoryId,
                    'brand' => $brand,
                    'price' => $price,
                    'discount' => $discount,
                    'image' => $imagePath,
                    'stock' => $stock,
                    'is_featured' => $isFeatured,
                    'is_trending' => $isTrending,
                    'is_flash_sale' => $isFlashSale
                ]);
                
                setFlashMessage('success', 'Product added successfully.');
            }
            
            header("Location: products.php");
            exit();
        } catch (PDOException $e) {
            $errors[] = "Database operation failed: " . $e->getMessage();
        }
    }
}

// Fetch products list and categories dropdown
$products = [];
try {
    $products = $pdo->query("SELECT p.*, c.category_name FROM products p JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC")->fetchAll();
    $categories = getCategories();
} catch (PDOException $e) {
    $products = [];
    $categories = [];
}
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 2rem; flex-wrap:wrap; gap:1rem;">
    <div>
        <h1 style="font-family:var(--font-title); font-size:1.8rem;">Product Manager</h1>
        <p style="color:var(--text-muted); font-size:0.9rem;">Add, edit and remove catalog items.</p>
    </div>
    <button onclick="toggleForm()" class="btn btn-primary btn-sm">
        <?php echo $editMode ? 'Close Edit Panel' : 'Add New Product'; ?>
    </button>
</div>

<?php if (!empty($errors)): ?>
    <div class="toast-alert error show" style="position:static; width:100%; margin-bottom:1.5rem; transform:none; opacity:1;">
        <div style="display:flex; flex-direction:column;">
            <?php foreach ($errors as $err): ?>
                <span style="font-size:0.85rem; font-weight:500;"><?php echo htmlspecialchars($err); ?></span>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<!-- ADD/EDIT FORM CONTAINER (COLLAPSIBLE) -->
<div id="productFormBlock" class="cart-table-card" style="padding:2.5rem; background:white; margin-bottom:2rem; <?php echo ($editMode || !empty($errors)) ? '' : 'display:none;'; ?>">
    <h3 style="font-size:1.2rem; font-family:var(--font-title); margin-bottom:1.5rem; border-bottom:1px solid var(--border-color); padding-bottom:0.5rem;">
        <?php echo $editMode ? 'Edit Product ID #' . $productId : 'Enter Product Details'; ?>
    </h3>
    
    <form action="products.php" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="product_id" value="<?php echo $productId; ?>">
        <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($existingImage); ?>">
        
        <div style="display:grid; grid-template-columns: 1.5fr 1fr; gap:1.5rem;">
            <div class="form-group-block">
                <label for="pTitle">Product Title</label>
                <input type="text" name="title" id="pTitle" required value="<?php echo htmlspecialchars($title); ?>">
            </div>
            
            <div class="form-group-block">
                <label for="pBrand">Brand Name</label>
                <input type="text" name="brand" id="pBrand" required value="<?php echo htmlspecialchars($brand); ?>">
            </div>
        </div>

        <div class="form-group-block">
            <label for="pDesc">Full Description</label>
            <textarea name="description" id="pDesc" rows="4" required style="width:100%; border:1px solid var(--border-color); border-radius:var(--radius-md); padding:0.7rem 1rem; background-color:var(--bg-color); font-size:0.95rem; resize:vertical;"><?php echo htmlspecialchars($description); ?></textarea>
        </div>

        <div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:1rem; flex-wrap:wrap;">
            <div class="form-group-block">
                <label for="pCategory">Category</label>
                <select name="category_id" id="pCategory" required>
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?php echo $c['id']; ?>" <?php echo $categoryId == $c['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['category_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group-block">
                <label for="pPrice">Original Price (₹)</label>
                <input type="number" name="price" id="pPrice" step="0.01" min="0" required value="<?php echo htmlspecialchars($price); ?>">
            </div>
            
            <div class="form-group-block">
                <label for="pDiscount">Discount (%)</label>
                <input type="number" name="discount" id="pDiscount" min="0" max="100" value="<?php echo htmlspecialchars($discount); ?>">
            </div>
            
            <div class="form-group-block">
                <label for="pStock">Available Stock</label>
                <input type="number" name="stock" id="pStock" min="0" required value="<?php echo htmlspecialchars($stock); ?>">
            </div>
        </div>

        <div class="form-group-block">
            <label for="pImage">Product Showcase Image</label>
            <input type="file" name="product_image" id="pImage" accept="image/*">
            <?php if (!empty($existingImage)): ?>
                <span style="font-size:0.75rem; color:var(--text-muted); display:block; margin-top:0.3rem;">Current Image: <?php echo htmlspecialchars(basename($existingImage)); ?></span>
            <?php endif; ?>
        </div>

        <!-- Highlight Flags checkboxes -->
        <div style="display:flex; gap:2rem; margin-top:1.5rem; margin-bottom:1.5rem; flex-wrap:wrap;">
            <label class="checkbox-flex" style="font-weight:600;">
                <input type="checkbox" name="is_featured" value="1" <?php echo $isFeatured ? 'checked' : ''; ?>>
                Mark as Featured Product
            </label>
            <label class="checkbox-flex" style="font-weight:600;">
                <input type="checkbox" name="is_trending" value="1" <?php echo $isTrending ? 'checked' : ''; ?>>
                Mark as Trending Product
            </label>
            <label class="checkbox-flex" style="font-weight:600;">
                <input type="checkbox" name="is_flash_sale" value="1" <?php echo $isFlashSale ? 'checked' : ''; ?>>
                Enable in Flash Sale Timer
            </label>
        </div>

        <div style="display:flex; gap:1rem;">
            <button type="submit" name="save_product" class="btn btn-primary btn-sm">Save Product Info</button>
            <a href="products.php" class="btn btn-outline btn-sm">Cancel</a>
        </div>
    </form>
</div>

<!-- PRODUCTS TABLE LIST -->
<div class="admin-table-card">
    <div style="overflow-x:auto;">
        <table class="cart-table">
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Brand</th>
                    <th>Price</th>
                    <th>Disc</th>
                    <th>Stock</th>
                    <th>Status Flags</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="9" class="text-center text-muted" style="padding:2.5rem;">No products found in catalog database.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($products as $p): ?>
                        <tr>
                            <td>
                                <img src="../<?php echo htmlspecialchars($p['image']); ?>" alt="img" style="width:45px; height:45px; object-fit:cover; border-radius:var(--radius-sm);" onerror="this.src='data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%2245%22 height=%2245%22><rect width=%2245%22 height=%2245%22 fill=%22%23ccc%22/><text x=%2250%%22 y=%2250%%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-family=%22sans-serif%22 font-size=%2214%22 fill=%22%23666%22>${p['title'].charAt(0)}</text></svg>'">
                            </td>
                            <td>
                                <span style="font-weight:600; display:block;"><?php echo htmlspecialchars($p['title']); ?></span>
                                <span style="font-size:0.75rem; color:var(--text-muted);">ID: #<?php echo $p['id']; ?></span>
                            </td>
                            <td><?php echo htmlspecialchars($p['category_name']); ?></td>
                            <td><?php echo htmlspecialchars($p['brand']); ?></td>
                            <td><strong>₹<?php echo round($p['price']); ?></strong></td>
                            <td><?php echo round($p['discount']); ?>%</td>
                            <td>
                                <span style="font-weight:700; color:<?php echo $p['stock'] > 0 ? 'var(--success-color)' : 'var(--danger-color)'; ?>">
                                    <?php echo $p['stock']; ?>
                                </span>
                            </td>
                            <td>
                                <div style="display:flex; flex-direction:column; gap:0.2rem; font-size:0.7rem;">
                                    <?php if ($p['is_featured']) echo '<span class="badge badge-secondary" style="font-size:0.65rem; padding: 0.1rem 0.3rem;">Featured</span>'; ?>
                                    <?php if ($p['is_trending']) echo '<span class="badge badge-primary" style="font-size:0.65rem; padding: 0.1rem 0.3rem;">Trending</span>'; ?>
                                    <?php if ($p['is_flash_sale']) echo '<span class="badge badge-accent" style="font-size:0.65rem; padding: 0.1rem 0.3rem;">Flash Sale</span>'; ?>
                                </div>
                            </td>
                            <td>
                                <div style="display:flex; gap:0.4rem;">
                                    <a href="products.php?action=edit&id=<?php echo $p['id']; ?>" class="btn btn-outline btn-sm" style="padding:0.3rem 0.5rem; font-size:0.75rem;">Edit</a>
                                    <a href="products.php?action=delete&id=<?php echo $p['id']; ?>" onclick="return confirm('Are you sure you want to delete this product?')" class="btn btn-outline btn-sm" style="padding:0.3rem 0.5rem; font-size:0.75rem; color:var(--danger-color);">Delete</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Expand/Collapse product addition form block
function toggleForm() {
    const block = document.getElementById("productFormBlock");
    if (block.style.display === "none") {
        block.style.display = "block";
    } else {
        block.style.display = "none";
    }
}
</script>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
