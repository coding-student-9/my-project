<?php
// dashboard.php
require_once __DIR__ . '/includes/functions.php';

// Enforce customer login
if (!isLoggedIn()) {
    setFlashMessage('warning', 'Please login to view your dashboard.');
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$errors = [];
$successMsg = '';

// Handle Password Change Form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $currentPassword = $_POST['current_password'];
    $newPassword = $_POST['new_password'];
    $confirmPassword = $_POST['confirm_password'];
    
    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        $errors[] = "All password fields are required.";
    } elseif ($newPassword !== $confirmPassword) {
        $errors[] = "New password and confirmation do not match.";
    } elseif (strlen($newPassword) < 6) {
        $errors[] = "New password must be at least 6 characters long.";
    } else {
        try {
            // Verify current password
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $currentHash = $stmt->fetchColumn();
            
            if (password_verify($currentPassword, $currentHash)) {
                // Update password
                $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $update = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update->execute([$newHash, $userId]);
                setFlashMessage('success', 'Password updated successfully!');
                header("Location: dashboard.php");
                exit();
            } else {
                $errors[] = "Incorrect current password.";
            }
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}

// Fetch user profile details
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $userProfile = $stmt->fetch();
} catch (PDOException $e) {
    $userProfile = null;
}

// Fetch past orders with order items
$orders = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = :uid ORDER BY id DESC");
    $stmt->execute(['uid' => $userId]);
    $orders = $stmt->fetchAll();
    
    // Attach order items and details
    $itemStmt = $pdo->prepare("
        SELECT oi.*, p.title, p.brand, p.image 
        FROM order_items oi 
        JOIN products p ON oi.product_id = p.id 
        WHERE oi.order_id = :oid
    ");
    
    foreach ($orders as &$order) {
        $itemStmt->execute(['oid' => $order['id']]);
        $order['items'] = $itemStmt->fetchAll();
    }
} catch (PDOException $e) {
    $orders = [];
}
?>

<?php include 'includes/header.php'; ?>

<main class="container section-padding">
    <div style="display:grid; grid-template-columns: 1fr; gap:2rem; align-items:start;">
        <!-- Page Title -->
        <div>
            <h1 style="font-family: var(--font-title); font-size: 2rem;">Customer Dashboard</h1>
            <p style="color:var(--text-muted);">Welcome, <?php echo htmlspecialchars($userProfile['name']); ?>. Manage your orders and edit profile settings here.</p>
        </div>
    </div>

    <div class="listing-layout" style="margin-top:2rem;">
        <!-- Left Tab Panel links -->
        <aside class="filters-sidebar-card">
            <h4 style="font-size:0.9rem; text-transform:uppercase; color:var(--text-muted); margin-bottom:1rem; letter-spacing:0.5px;">Dashboard Menu</h4>
            <div class="filter-options-list" style="gap:0.4rem;">
                <button onclick="toggleTab('orders')" id="tabBtn-orders" class="btn btn-outline btn-sm active" style="width:100%; justify-content:flex-start; font-weight:600;">My Orders</button>
                <button onclick="toggleTab('profile')" id="tabBtn-profile" class="btn btn-outline btn-sm" style="width:100%; justify-content:flex-start; font-weight:600;">Account Settings</button>
                <a href="wishlist.php" class="btn btn-outline btn-sm" style="width:100%; justify-content:flex-start; font-weight:600;">My Wishlist</a>
                <a href="logout.php" class="btn btn-outline btn-sm" style="width:100%; justify-content:flex-start; color:var(--danger-color); font-weight:600;">Sign Out</a>
            </div>
        </aside>

        <!-- Right Content Panels -->
        <div>
            <!-- TAB 1: ORDERS HISTORY -->
            <div id="tabContent-orders" class="dashboard-tab-content active">
                <h3 style="font-size:1.25rem; font-family:var(--font-title); margin-bottom:1.5rem; border-bottom:1px solid var(--border-color); padding-bottom:0.5rem;">Order History</h3>
                
                <?php if (empty($orders)): ?>
                    <div style="text-align:center; padding: 4rem 1.5rem; background: var(--card-bg); border-radius: var(--radius-lg); border: 1px solid var(--border-color); color:var(--text-muted);">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin-bottom:1rem;"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                        <h3>No orders placed yet</h3>
                        <p style="margin-top:0.5rem; margin-bottom:1.5rem;">Browse our catalog and buy products to populate your order log.</p>
                        <a href="category.php" class="btn btn-primary btn-sm">Shop Now</a>
                    </div>
                <?php else: ?>
                    <div style="display:flex; flex-direction:column; gap:1.8rem;">
                        <?php foreach($orders as $ord): ?>
                            <div class="cart-table-card" style="padding:1.5rem; background:white;">
                                <!-- Order Header details -->
                                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; border-bottom:1px solid var(--border-color); padding-bottom:1rem; margin-bottom:1.5rem;">
                                    <div>
                                        <span style="font-weight:700; font-size:1.05rem;">Order ID: #<?php echo $ord['id']; ?></span>
                                        <span style="color:var(--text-muted); font-size:0.8rem; margin-left:1rem;">Placed on: <?php echo date('d M Y, h:i A', strtotime($ord['created_at'])); ?></span>
                                    </div>
                                    <div style="display:flex; gap:0.5rem; align-items:center;">
                                        <span class="badge <?php echo ($ord['payment_status'] === 'Paid') ? 'badge-success' : 'badge-warning'; ?>">
                                            Payment: <?php echo htmlspecialchars($ord['payment_status']); ?> (<?php echo htmlspecialchars($ord['payment_method']); ?>)
                                        </span>
                                        <span class="badge badge-primary">
                                            Status: <?php echo htmlspecialchars($ord['order_status']); ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <!-- Visual order timeline tracker -->
                                <div style="margin-bottom: 2rem;">
                                    <h4 style="font-size:0.85rem; text-transform:uppercase; color:var(--text-light); margin-bottom:1rem; font-weight:700;">Order Timeline Status</h4>
                                    
                                    <?php 
                                    $statuses = ['Pending', 'Confirmed', 'Packed', 'Shipped', 'Out For Delivery', 'Delivered'];
                                    $currentStatus = $ord['order_status'];
                                    $currentIndex = array_search($currentStatus, $statuses);
                                    ?>
                                    <div class="order-tracking-timeline">
                                        <?php foreach ($statuses as $idx => $st): ?>
                                            <?php 
                                            $stateClass = '';
                                            if ($idx < $currentIndex) {
                                                $stateClass = 'completed';
                                            } elseif ($idx === $currentIndex) {
                                                $stateClass = 'current';
                                            }
                                            ?>
                                            <div class="timeline-step <?php echo $stateClass; ?>">
                                                <div class="timeline-dot">
                                                    <?php if ($idx < $currentIndex): ?>
                                                        ✓
                                                    <?php else: ?>
                                                        <?php echo $idx + 1; ?>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="timeline-label"><?php echo $st; ?></div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <!-- Ordered Items list -->
                                <div>
                                    <h4 style="font-size:0.85rem; text-transform:uppercase; color:var(--text-light); margin-bottom:0.8rem; font-weight:700;">Items Ordered</h4>
                                    <div style="display:flex; flex-direction:column; gap:0.8rem;">
                                        <?php foreach ($ord['items'] as $item): ?>
                                            <div style="display:flex; align-items:center; gap:1rem; font-size:0.9rem;">
                                                <img src="<?php echo htmlspecialchars($item['image']); ?>" alt="product" style="width:50px; height:50px; object-fit:cover; border-radius:var(--radius-sm); border:1px solid var(--border-color);" onerror="this.src='data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%2250%22 height=%2250%22><rect width=%2250%22 height=%2250%22 fill=%22%23ccc%22/><text x=%2250%%22 y=%2250%%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-family=%22sans-serif%22 font-size=%2216%22 fill=%22%23666%22>${item['title'].charAt(0)}</text></svg>'">
                                                <div style="flex-grow:1;">
                                                    <a href="product.php?id=<?php echo $item['product_id']; ?>" style="font-weight:600; color:var(--secondary-color);"><?php echo htmlspecialchars($item['title']); ?></a>
                                                    <p style="font-size:0.75rem; color:var(--text-muted);"><?php echo htmlspecialchars($item['brand']); ?></p>
                                                </div>
                                                <div style="text-align:right;">
                                                    <span>₹<?php echo round($item['price']); ?> &times; <?php echo $item['quantity']; ?></span>
                                                    <br><span style="font-weight:700; color:var(--primary-color);">Total: ₹<?php echo round($item['price'] * $item['quantity']); ?></span>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                
                                <!-- Total summary billing -->
                                <div style="margin-top:1.5rem; padding-top:1rem; border-top:1px dashed var(--border-color); text-align:right; font-size:0.95rem;">
                                    <p style="color:var(--text-muted);">Shipping: ₹<?php echo round($ord['shipping_cost']); ?> | Coupon Discount: -₹<?php echo round($ord['discount_amount']); ?></p>
                                    <p style="font-weight:800; font-size:1.15rem; color:var(--primary-color); margin-top:0.3rem;">Total Paid: ₹<?php echo round($ord['total_amount']); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- TAB 2: PROFILE SETTINGS -->
            <div id="tabContent-profile" class="dashboard-tab-content" style="display:none;">
                <div class="cart-table-card" style="padding:2.5rem; background:white; margin-bottom:2rem;">
                    <h3 style="font-size:1.25rem; font-family:var(--font-title); margin-bottom:1.5rem; border-bottom:1px solid var(--border-color); padding-bottom:0.5rem;">Account Information</h3>
                    
                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:1.5rem; margin-bottom:1rem;">
                        <div>
                            <span style="font-size:0.8rem; font-weight:700; color:var(--text-light); text-transform:uppercase;">Full Name</span>
                            <p style="font-size:1.05rem; font-weight:600; margin-top:0.2rem;"><?php echo htmlspecialchars($userProfile['name']); ?></p>
                        </div>
                        <div>
                            <span style="font-size:0.8rem; font-weight:700; color:var(--text-light); text-transform:uppercase;">Email Address</span>
                            <p style="font-size:1.05rem; font-weight:600; margin-top:0.2rem;"><?php echo htmlspecialchars($userProfile['email']); ?></p>
                        </div>
                    </div>
                    
                    <div>
                        <span style="font-size:0.8rem; font-weight:700; color:var(--text-light); text-transform:uppercase;">Registered Phone Number</span>
                        <p style="font-size:1.05rem; font-weight:600; margin-top:0.2rem;"><?php echo htmlspecialchars($userProfile['phone']); ?></p>
                    </div>
                </div>

                <div class="cart-table-card" style="padding:2.5rem; background:white;">
                    <h3 style="font-size:1.25rem; font-family:var(--font-title); margin-bottom:1.5rem; border-bottom:1px solid var(--border-color); padding-bottom:0.5rem;">Update Password</h3>
                    
                    <?php if (!empty($errors)): ?>
                        <div class="toast-alert error show" style="position:static; width:100%; margin-bottom:1.5rem; transform:none; opacity:1;">
                            <div style="display:flex; flex-direction:column;">
                                <?php foreach ($errors as $err): ?>
                                    <span style="font-size:0.85rem; font-weight:500;"><?php echo htmlspecialchars($err); ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <form action="dashboard.php" method="POST">
                        <input type="hidden" name="change_password" value="1">
                        
                        <div class="form-group-block">
                            <label for="currentPassword">Current Password</label>
                            <input type="password" name="current_password" id="currentPassword" required>
                        </div>
                        
                        <div class="form-group-block">
                            <label for="newPassword">New Password</label>
                            <input type="password" name="new_password" id="newPassword" required placeholder="Min 6 characters">
                        </div>
                        
                        <div class="form-group-block">
                            <label for="confirmPassword">Confirm New Password</label>
                            <input type="password" name="confirm_password" id="confirmPassword" required>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" style="margin-top:0.8rem;">Change Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
// Dashboard tab toggler
function toggleTab(tabId) {
    // Hide all contents
    document.querySelectorAll(".dashboard-tab-content").forEach(el => {
        el.style.display = "none";
    });
    
    // Deactivate all buttons
    document.querySelectorAll("[id^='tabBtn-']").forEach(btn => {
        btn.classList.remove("active");
    });
    
    // Show selected and activate button
    document.getElementById(`tabContent-${tabId}`).style.display = "block";
    document.getElementById(`tabBtn-${tabId}`).classList.add("active");
}
</script>

<?php include 'includes/footer.php'; ?>
