<?php
// admin/categories.php
require_once __DIR__ . '/includes/admin-header.php';

$errors = [];
$success = '';

// Handle Delete Category Action
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $delId = (int)$_GET['id'];
    
    try {
        $del = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $del->execute([$delId]);
        
        setFlashMessage('success', 'Category deleted successfully.');
        header("Location: categories.php");
        exit();
    } catch (PDOException $e) {
        $errors[] = "Failed to delete category: " . $e->getMessage() . " (Make sure no products are currently associated with it).";
    }
}

// Handle Add Category Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $catName = trim($_POST['category_name']);
    
    if (empty($catName)) {
        $errors[] = "Category name is required.";
    } else {
        // Generate slug: lowercase, swap spaces with hyphens, filter special chars
        $slug = strtolower($catName);
        $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug);
        $slug = preg_replace('/[\s-]+/', '-', $slug);
        $slug = trim($slug, '-');
        
        try {
            // Check if name or slug already exists
            $stmt = $pdo->prepare("SELECT id FROM categories WHERE category_name = ? OR category_slug = ?");
            $stmt->execute([$catName, $slug]);
            if ($stmt->fetch()) {
                $errors[] = "A category with this name or slug already exists.";
            } else {
                // Insert category
                $ins = $pdo->prepare("INSERT INTO categories (category_name, category_slug) VALUES (?, ?)");
                $ins->execute([$catName, $slug]);
                
                setFlashMessage('success', "Category '{$catName}' added successfully.");
                header("Location: categories.php");
                exit();
            }
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}

// Fetch categories list
$categories = [];
try {
    $categories = $pdo->query("
        SELECT c.*, COUNT(p.id) as product_count 
        FROM categories c 
        LEFT JOIN products p ON c.id = p.category_id 
        GROUP BY c.id 
        ORDER BY c.category_name ASC
    ")->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 2rem;">
    <div>
        <h1 style="font-family:var(--font-title); font-size:1.8rem;">Category Manager</h1>
        <p style="color:var(--text-muted); font-size:0.9rem;">Organize e-commerce product categories.</p>
    </div>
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

<div style="display:grid; grid-template-columns: 1fr 2fr; gap:2rem; align-items:start;">
    <!-- LEFT: Add Category Form -->
    <div class="cart-table-card" style="padding:2rem; background:white;">
        <h3 style="font-size:1.15rem; font-family:var(--font-title); margin-bottom:1.2rem; border-bottom:1px solid var(--border-color); padding-bottom:0.5rem;">Add New Category</h3>
        
        <form action="categories.php" method="POST">
            <div class="form-group-block">
                <label for="cName">Category Name</label>
                <input type="text" name="category_name" id="cName" required placeholder="e.g. Winter Wear">
            </div>
            
            <button type="submit" name="add_category" class="btn btn-primary btn-sm" style="width:100%; margin-top:0.8rem;">Add Category</button>
        </form>
    </div>

    <!-- RIGHT: Categories List -->
    <div class="cart-table-card" style="margin-top:0;">
        <table class="cart-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Category Name</th>
                    <th>SEO Slug</th>
                    <th>Linked Products</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($categories)): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted" style="padding:2rem;">No categories defined.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td><strong>#<?php echo $cat['id']; ?></strong></td>
                            <td style="font-weight:600;"><?php echo htmlspecialchars($cat['category_name']); ?></td>
                            <td><code>/<?php echo htmlspecialchars($cat['category_slug']); ?></code></td>
                            <td>
                                <span class="badge badge-secondary" style="font-size:0.75rem;">
                                    <?php echo $cat['product_count']; ?> Products
                                </span>
                            </td>
                            <td>
                                <a href="categories.php?action=delete&id=<?php echo $cat['id']; ?>" onclick="return confirm('Deleting this category will delete all products under it. Proceed?')" class="btn btn-outline btn-sm" style="color:var(--danger-color); padding:0.3rem 0.6rem; font-size:0.75rem;">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
