<?php
// admin/orders.php
require_once __DIR__ . '/includes/admin-header.php';

$errors = [];
$success = '';

// Handle Status Update Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order_status'])) {
    $orderId = (int)$_POST['order_id'];
    $orderStatus = $_POST['order_status'];
    $paymentStatus = $_POST['payment_status'];
    
    try {
        $stmt = $pdo->prepare("UPDATE orders SET order_status = :order_status, payment_status = :payment_status WHERE id = :id");
        $stmt->execute([
            'order_status' => $orderStatus,
            'payment_status' => $paymentStatus,
            'id' => $orderId
        ]);
        
        setFlashMessage('success', "Order #{$orderId} status updated successfully.");
        header("Location: orders.php?order_id=" . $orderId);
        exit();
    } catch (PDOException $e) {
        $errors[] = "Failed to update status: " . $e->getMessage();
    }
}

// Fetch single order details if order_id is set
$inspectMode = false;
$order = null;
if (isset($_GET['order_id'])) {
    $inspectMode = true;
    $orderId = (int)$_GET['order_id'];
    
    try {
        $stmt = $pdo->prepare("
            SELECT o.*, u.name as customer_name 
            FROM orders o 
            JOIN users u ON o.user_id = u.id 
            WHERE o.id = ?
        ");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        
        if ($order) {
            // Fetch items
            $itemStmt = $pdo->prepare("
                SELECT oi.*, p.title, p.brand, p.image 
                FROM order_items oi 
                JOIN products p ON oi.product_id = p.id 
                WHERE oi.order_id = ?
            ");
            $itemStmt->execute([$orderId]);
            $order['items'] = $itemStmt->fetchAll();
        }
    } catch (PDOException $e) {
        $order = null;
    }
}

// Fetch orders list based on status filters
$statusFilter = isset($_GET['status']) ? $_GET['status'] : '';
$orders = [];
try {
    $sql = "SELECT o.*, u.name as customer_name FROM orders o JOIN users u ON o.user_id = u.id";
    $params = [];
    if (!empty($statusFilter)) {
        $sql .= " WHERE o.order_status = :status";
        $params['status'] = $statusFilter;
    }
    $sql .= " ORDER BY o.id DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();
} catch (PDOException $e) {
    $orders = [];
}
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 2rem; flex-wrap:wrap; gap:1rem;">
    <div>
        <h1 style="font-family:var(--font-title); font-size:1.8rem;">Order Pipeline</h1>
        <p style="color:var(--text-muted); font-size:0.9rem;">Track delivery timelines and edit status pipelines.</p>
    </div>
    
    <!-- Filter status navigation -->
    <div style="display:flex; gap:0.5rem; align-items:center; font-size:0.9rem;">
        <label for="statusFilter" style="font-weight:600;">Filter Status:</label>
        <select id="statusFilter" onchange="filterOrders(this.value)" style="border:1px solid var(--border-color); padding:0.4rem 0.8rem; border-radius:var(--radius-sm); cursor:pointer; background-color:var(--card-bg);">
            <option value="">All Orders</option>
            <option value="Pending" <?php echo $statusFilter === 'Pending' ? 'selected' : ''; ?>>Pending</option>
            <option value="Confirmed" <?php echo $statusFilter === 'Confirmed' ? 'selected' : ''; ?>>Confirmed</option>
            <option value="Packed" <?php echo $statusFilter === 'Packed' ? 'selected' : ''; ?>>Packed</option>
            <option value="Shipped" <?php echo $statusFilter === 'Shipped' ? 'selected' : ''; ?>>Shipped</option>
            <option value="Out For Delivery" <?php echo $statusFilter === 'Out For Delivery' ? 'selected' : ''; ?>>Out For Delivery</option>
            <option value="Delivered" <?php echo $statusFilter === 'Delivered' ? 'selected' : ''; ?>>Delivered</option>
        </select>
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

<?php if ($inspectMode && $order): ?>
    <!-- DETAILED ORDER INSPECTOR VIEW -->
    <div style="margin-bottom:1.5rem;">
        <a href="orders.php" class="btn btn-outline btn-sm">&larr; Back to Pipeline List</a>
    </div>
    
    <div style="display:grid; grid-template-columns: 2fr 1.2fr; gap:2rem; align-items:start;">
        <!-- Left: Invoice Sheet -->
        <div class="cart-table-card" style="padding:2.5rem; background:white; margin-top:0;">
            <div style="display:flex; justify-content:space-between; border-bottom:1px solid var(--border-color); padding-bottom:1rem; margin-bottom:1.5rem; flex-wrap:wrap; gap:1rem;">
                <div>
                    <h3 style="font-size:1.3rem; font-family:var(--font-title);">Invoice: Order #<?php echo $order['id']; ?></h3>
                    <p style="font-size:0.8rem; color:var(--text-muted);">Placed: <?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?></p>
                </div>
                <div style="text-align:right;">
                    <span class="badge <?php echo ($order['payment_status'] === 'Paid') ? 'badge-success' : 'badge-warning'; ?>" style="font-size:0.8rem; padding:0.3rem 0.6rem;">
                        Payment: <?php echo htmlspecialchars($order['payment_status']); ?>
                    </span>
                    <span class="badge badge-primary" style="font-size:0.8rem; padding:0.3rem 0.6rem; margin-left:0.5rem;">
                        Status: <?php echo htmlspecialchars($order['order_status']); ?>
                    </span>
                </div>
            </div>

            <!-- Shipping address details -->
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:1.5rem; margin-bottom:2rem; font-size:0.9rem;">
                <div>
                    <h4 style="color:var(--text-light); text-transform:uppercase; font-size:0.75rem; margin-bottom:0.4rem; font-weight:700;">Customer Account</h4>
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($order['shipping_email']); ?></p>
                </div>
                <div>
                    <h4 style="color:var(--text-light); text-transform:uppercase; font-size:0.75rem; margin-bottom:0.4rem; font-weight:700;">Shipping Address Details</h4>
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($order['shipping_name']); ?></p>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['shipping_phone']); ?></p>
                    <p><strong>Address:</strong> <?php echo htmlspecialchars($order['shipping_address']); ?></p>
                    <p><?php echo htmlspecialchars($order['shipping_city']); ?>, <?php echo htmlspecialchars($order['shipping_state']); ?> - <strong><?php echo htmlspecialchars($order['shipping_pin']); ?></strong></p>
                </div>
            </div>

            <!-- Products List Table -->
            <h4 style="color:var(--text-light); text-transform:uppercase; font-size:0.75rem; margin-bottom:0.8rem; font-weight:700;">Items List</h4>
            <table class="cart-table" style="margin-bottom:2rem;">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Price</th>
                        <th>Qty</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($order['items'] as $item): ?>
                        <tr>
                            <td class="cart-product-cell">
                                <img src="../<?php echo htmlspecialchars($item['image']); ?>" alt="item" style="width:40px; height:40px; object-fit:cover; border-radius:var(--radius-sm);">
                                <div>
                                    <span style="font-weight:600;"><?php echo htmlspecialchars($item['title']); ?></span>
                                    <p style="font-size:0.7rem; color:var(--text-muted);"><?php echo htmlspecialchars($item['brand']); ?></p>
                                </div>
                            </td>
                            <td>₹<?php echo round($item['price']); ?></td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td><strong>₹<?php echo round($item['price'] * $item['quantity']); ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Billing Totals Breakdown -->
            <div style="border-top:1px dashed var(--border-color); padding-top:1.5rem; text-align:right; font-size:0.95rem;">
                <p style="color:var(--text-muted);">Coupon Discount: -₹<?php echo round($order['discount_amount']); ?></p>
                <p style="color:var(--text-muted);">Shipping Costs: ₹<?php echo round($order['shipping_cost']); ?></p>
                <h3 style="font-size: 1.4rem; color:var(--primary-color); margin-top:0.4rem;">Total Payable: ₹<?php echo round($order['total_amount']); ?></h3>
            </div>
        </div>

        <!-- Right: Status Modifier Form -->
        <div class="cart-table-card" style="padding:2rem; background:white; margin-top:0;">
            <h3 style="font-size:1.15rem; font-family:var(--font-title); margin-bottom:1.2rem; border-bottom:1px solid var(--border-color); padding-bottom:0.5rem;">Pipeline Controls</h3>
            
            <form action="orders.php" method="POST">
                <input type="hidden" name="update_order_status" value="1">
                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                
                <div class="form-group-block">
                    <label for="oStatusSelect">Order Delivery Status</label>
                    <select name="order_status" id="oStatusSelect" required>
                        <option value="Pending" <?php echo $order['order_status'] === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="Confirmed" <?php echo $order['order_status'] === 'Confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="Packed" <?php echo $order['order_status'] === 'Packed' ? 'selected' : ''; ?>>Packed</option>
                        <option value="Shipped" <?php echo $order['order_status'] === 'Shipped' ? 'selected' : ''; ?>>Shipped</option>
                        <option value="Out For Delivery" <?php echo $order['order_status'] === 'Out For Delivery' ? 'selected' : ''; ?>>Out For Delivery</option>
                        <option value="Delivered" <?php echo $order['order_status'] === 'Delivered' ? 'selected' : ''; ?>>Delivered</option>
                    </select>
                </div>
                
                <div class="form-group-block">
                    <label for="pStatusSelect">Payment Status</label>
                    <select name="payment_status" id="pStatusSelect" required>
                        <option value="Pending" <?php echo $order['payment_status'] === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="Paid" <?php echo $order['payment_status'] === 'Paid' ? 'selected' : ''; ?>>Paid</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-secondary btn-sm" style="width:100%; margin-top:0.8rem;">Update Pipeline</button>
            </form>
        </div>
    </div>
<?php else: ?>
    <!-- MAIN ORDERS TABLE LIST -->
    <div class="admin-table-card" style="margin-top:0;">
        <table class="cart-table">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer Name</th>
                    <th>Date Placed</th>
                    <th>Pay Amount</th>
                    <th>Method</th>
                    <th>Payment Status</th>
                    <th>Shipping Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted" style="padding:2rem;">No orders found in this pipeline category.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach($orders as $ord): ?>
                        <tr>
                            <td><strong>#<?php echo $ord['id']; ?></strong></td>
                            <td><?php echo htmlspecialchars($ord['customer_name']); ?></td>
                            <td><?php echo date('d M Y, h:i A', strtotime($ord['created_at'])); ?></td>
                            <td><strong>₹<?php echo round($ord['total_amount']); ?></strong></td>
                            <td><?php echo htmlspecialchars($ord['payment_method']); ?></td>
                            <td>
                                <span class="badge <?php echo ($ord['payment_status'] === 'Paid') ? 'badge-success' : 'badge-warning'; ?>">
                                    <?php echo htmlspecialchars($ord['payment_status']); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-primary">
                                    <?php echo htmlspecialchars($ord['order_status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="orders.php?order_id=<?php echo $ord['id']; ?>" class="btn btn-outline btn-sm" style="padding:0.3rem 0.6rem; font-size:0.75rem;">Inspect / Edit</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<script>
// Filter order listing by status change
function filterOrders(val) {
    window.location.href = 'orders.php' + (val ? '?status=' + encodeURIComponent(val) : '');
}
</script>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
