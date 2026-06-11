<?php
// admin/dashboard.php
require_once __DIR__ . '/includes/admin-header.php';

// Fetch metrics
try {
    $totalProducts = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
    $totalOrders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
    $totalUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
    $totalRevenue = $pdo->query("SELECT SUM(total_amount) FROM orders")->fetchColumn();
    if (!$totalRevenue) $totalRevenue = 0.00;
} catch (PDOException $e) {
    $totalProducts = 0;
    $totalOrders = 0;
    $totalUsers = 0;
    $totalRevenue = 0.00;
}

// Fetch recent 5 orders
$recentOrders = [];
try {
    $recentOrders = $pdo->query("
        SELECT o.*, u.name as customer_name 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        ORDER BY o.id DESC 
        LIMIT 5
    ")->fetchAll();
} catch (PDOException $e) {
    $recentOrders = [];
}
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 2rem;">
    <div>
        <h1 style="font-family:var(--font-title); font-size:1.8rem;">Dashboard Overview</h1>
        <p style="color:var(--text-muted); font-size:0.9rem;">Real-time updates of UrbanLook storefront metrics.</p>
    </div>
</div>

<!-- 4 Metric Cards Row -->
<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.5rem;">
    <!-- Revenue -->
    <div class="admin-card-metric">
        <div>
            <span style="font-size:0.8rem; font-weight:700; color:var(--text-light); text-transform:uppercase;">Gross Revenue</span>
            <h3 style="font-size:1.8rem; margin-top:0.3rem;">₹<?php echo round($totalRevenue); ?></h3>
        </div>
        <div style="background-color:rgba(16,185,129,0.1); color:var(--success-color); padding:0.8rem; border-radius:50%;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
        </div>
    </div>
    
    <!-- Orders -->
    <div class="admin-card-metric">
        <div>
            <span style="font-size:0.8rem; font-weight:700; color:var(--text-light); text-transform:uppercase;">Total Orders</span>
            <h3 style="font-size:1.8rem; margin-top:0.3rem;"><?php echo $totalOrders; ?></h3>
        </div>
        <div style="background-color:rgba(37,99,235,0.1); color:var(--secondary-color); padding:0.8rem; border-radius:50%;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
        </div>
    </div>

    <!-- Products -->
    <div class="admin-card-metric">
        <div>
            <span style="font-size:0.8rem; font-weight:700; color:var(--text-light); text-transform:uppercase;">Products Count</span>
            <h3 style="font-size:1.8rem; margin-top:0.3rem;"><?php echo $totalProducts; ?></h3>
        </div>
        <div style="background-color:rgba(249,115,22,0.1); color:var(--accent-color); padding:0.8rem; border-radius:50%;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path></svg>
        </div>
    </div>

    <!-- Users -->
    <div class="admin-card-metric">
        <div>
            <span style="font-size:0.8rem; font-weight:700; color:var(--text-light); text-transform:uppercase;">Customers</span>
            <h3 style="font-size:1.8rem; margin-top:0.3rem;"><?php echo $totalUsers; ?></h3>
        </div>
        <div style="background-color:rgba(107,114,128,0.1); color:var(--text-muted); padding:0.8rem; border-radius:50%;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
        </div>
    </div>
</div>

<!-- Recent Orders Table -->
<div class="admin-table-card">
    <div style="padding:1.2rem 1.5rem; border-bottom:1px solid var(--border-color); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap;">
        <h3 style="font-size:1.1rem; font-family:var(--font-title);">Recent Order Activities</h3>
        <a href="orders.php" class="btn btn-outline btn-sm">Manage Orders</a>
    </div>
    
    <div style="overflow-x:auto;">
        <table class="cart-table">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Pay Amount</th>
                    <th>Method</th>
                    <th>Payment Status</th>
                    <th>Shipping Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentOrders)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted" style="padding:2rem;">No orders placed yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach($recentOrders as $ro): ?>
                        <tr>
                            <td><strong>#<?php echo $ro['id']; ?></strong></td>
                            <td><?php echo htmlspecialchars($ro['customer_name']); ?></td>
                            <td><strong>₹<?php echo round($ro['total_amount']); ?></strong></td>
                            <td><?php echo htmlspecialchars($ro['payment_method']); ?></td>
                            <td>
                                <span class="badge <?php echo ($ro['payment_status'] === 'Paid') ? 'badge-success' : 'badge-warning'; ?>">
                                    <?php echo htmlspecialchars($ro['payment_status']); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-primary">
                                    <?php echo htmlspecialchars($ro['order_status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="orders.php?order_id=<?php echo $ro['id']; ?>" class="btn btn-outline btn-sm">Inspect / Edit</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
