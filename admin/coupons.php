<?php
// admin/coupons.php
require_once __DIR__ . '/includes/admin-header.php';

$errors = [];
$success = '';

// Handle Delete Coupon Action
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $delId = (int)$_GET['id'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM coupons WHERE id = ?");
        $stmt->execute([$delId]);
        setFlashMessage('success', 'Coupon deleted successfully.');
        header("Location: coupons.php");
        exit();
    } catch (PDOException $e) {
        $errors[] = "Failed to delete coupon: " . $e->getMessage();
    }
}

// Handle Toggle Status Action
if (isset($_GET['action']) && $_GET['action'] === 'toggle' && isset($_GET['id'])) {
    $toggleId = (int)$_GET['id'];
    
    try {
        $stmt = $pdo->prepare("UPDATE coupons SET status = 1 - status WHERE id = ?");
        $stmt->execute([$toggleId]);
        setFlashMessage('success', 'Coupon status updated successfully.');
        header("Location: coupons.php");
        exit();
    } catch (PDOException $e) {
        $errors[] = "Failed to toggle status: " . $e->getMessage();
    }
}

// Handle Add Coupon Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_coupon'])) {
    $code = trim(strtoupper($_POST['code']));
    $discountValue = (float)$_POST['discount_value'];
    $discountType = $_POST['discount_type'];
    $minCartValue = (float)$_POST['min_cart_value'];
    $expiryDate = $_POST['expiry_date'];
    
    if (empty($code)) $errors[] = "Coupon code is required.";
    if ($discountValue <= 0) $errors[] = "Discount value must be greater than 0.";
    if ($minCartValue < 0) $errors[] = "Minimum cart value cannot be negative.";
    if (empty($expiryDate)) $errors[] = "Expiry date is required.";
    
    if (empty($errors)) {
        try {
            // Check duplicate code
            $stmt = $pdo->prepare("SELECT id FROM coupons WHERE code = ?");
            $stmt->execute([$code]);
            if ($stmt->fetch()) {
                $errors[] = "A coupon with this code already exists.";
            } else {
                // Insert coupon
                $ins = $pdo->prepare("
                    INSERT INTO coupons (code, discount_value, discount_type, min_cart_value, expiry_date, status) 
                    VALUES (:code, :value, :type, :min_val, :expiry, 1)
                ");
                $ins->execute([
                    'code' => $code,
                    'value' => $discountValue,
                    'type' => $discountType,
                    'min_val' => $minCartValue,
                    'expiry' => $expiryDate
                ]);
                
                setFlashMessage('success', "Coupon '{$code}' created successfully.");
                header("Location: coupons.php");
                exit();
            }
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}

// Fetch coupons list
$coupons = [];
try {
    $coupons = $pdo->query("SELECT * FROM coupons ORDER BY expiry_date ASC, code ASC")->fetchAll();
} catch (PDOException $e) {
    $coupons = [];
}
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 2rem;">
    <div>
        <h1 style="font-family:var(--font-title); font-size:1.8rem;">Coupon Codes</h1>
        <p style="color:var(--text-muted); font-size:0.9rem;">Manage discount codes and parameters.</p>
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
    <!-- LEFT: Add Coupon Form -->
    <div class="cart-table-card" style="padding:2rem; background:white;">
        <h3 style="font-size:1.15rem; font-family:var(--font-title); margin-bottom:1.2rem; border-bottom:1px solid var(--border-color); padding-bottom:0.5rem;">Add New Coupon</h3>
        
        <form action="coupons.php" method="POST">
            <input type="hidden" name="add_coupon" value="1">
            
            <div class="form-group-block">
                <label for="cpCode">Coupon Code</label>
                <input type="text" name="code" id="cpCode" required placeholder="e.g. SUMMER20" style="text-transform:uppercase;">
            </div>
            
            <div style="display:grid; grid-template-columns: 1fr 1.2fr; gap:0.5rem;">
                <div class="form-group-block">
                    <label for="cpVal">Discount Value</label>
                    <input type="number" name="discount_value" id="cpVal" step="0.01" min="0" required placeholder="10">
                </div>
                <div class="form-group-block">
                    <label for="cpType">Discount Type</label>
                    <select name="discount_type" id="cpType" required>
                        <option value="percentage">Percentage (%)</option>
                        <option value="flat">Flat Amount (₹)</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group-block">
                <label for="cpMinVal">Min Cart Purchase (₹)</label>
                <input type="number" name="min_cart_value" id="cpMinVal" step="0.01" min="0" required value="499">
            </div>

            <div class="form-group-block">
                <label for="cpExpiry">Expiry Date</label>
                <input type="date" name="expiry_date" id="cpExpiry" required value="<?php echo date('Y-m-d', strtotime('+30 days')); ?>">
            </div>
            
            <button type="submit" class="btn btn-primary btn-sm" style="width:100%; margin-top:0.8rem;">Add Coupon</button>
        </form>
    </div>

    <!-- RIGHT: Coupons list table -->
    <div class="cart-table-card" style="margin-top:0;">
        <table class="cart-table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Discount</th>
                    <th>Min Cart</th>
                    <th>Expires</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($coupons)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted" style="padding:2rem;">No discount coupons defined.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($coupons as $cp): ?>
                        <tr>
                            <td><strong style="color:var(--secondary-color);"><?php echo htmlspecialchars($cp['code']); ?></strong></td>
                            <td>
                                <strong><?php echo round($cp['discount_value']); ?><?php echo $cp['discount_type'] === 'percentage' ? '%' : ' ₹'; ?> OFF</strong>
                            </td>
                            <td>₹<?php echo round($cp['min_cart_value']); ?></td>
                            <td>
                                <?php 
                                $expired = strtotime($cp['expiry_date']) < strtotime(date('Y-m-d'));
                                if ($expired) {
                                    echo '<span style="color:var(--danger-color); font-weight:600;">Expired (' . date('d M Y', strtotime($cp['expiry_date'])) . ')</span>';
                                } else {
                                    echo date('d M Y', strtotime($cp['expiry_date']));
                                }
                                ?>
                            </td>
                            <td>
                                <a href="coupons.php?action=toggle&id=<?php echo $cp['id']; ?>" class="badge <?php echo $cp['status'] ? 'badge-success' : 'badge-danger'; ?>" style="cursor:pointer;" title="Click to toggle status">
                                    <?php echo $cp['status'] ? 'Active' : 'Disabled'; ?>
                                </a>
                            </td>
                            <td>
                                <a href="coupons.php?action=delete&id=<?php echo $cp['id']; ?>" onclick="return confirm('Are you sure you want to delete this coupon?')" class="btn btn-outline btn-sm" style="color:var(--danger-color); padding:0.3rem 0.6rem; font-size:0.75rem;">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
