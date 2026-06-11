<?php
// admin/includes/admin-header.php
require_once __DIR__ . '/../../includes/functions.php';

// Enforce admin privileges
requireAdmin();

function isAdminActive($pageName) {
    $current = basename($_SERVER['PHP_SELF']);
    return ($current === $pageName) ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UrbanLook - Admin Panel</title>
    <!-- Typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Load styles from parent directory -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dark-mode.css">
    
    <style>
        /* Specific layouts for Admin split sidebar */
        .admin-layout {
            display: grid;
            grid-template-columns: 260px 1fr;
            min-height: 100vh;
        }
        .admin-sidebar {
            background-color: var(--primary-color);
            color: white;
            padding: 2rem 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 2rem;
            position: sticky;
            top: 0;
            height: 100vh;
        }
        .admin-sidebar-menu {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        .admin-sidebar-link {
            padding: 0.8rem 1.2rem;
            border-radius: var(--radius-md);
            color: rgba(255,255,255,0.75);
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            font-size: 0.9rem;
            transition: all var(--transition-fast);
        }
        .admin-sidebar-link:hover, .admin-sidebar-link.active {
            color: white;
            background-color: rgba(255,255,255,0.1);
        }
        .admin-sidebar-link.active {
            background-color: var(--secondary-color);
            color: white;
        }
        .admin-content {
            padding: 2.5rem;
            background-color: var(--bg-color);
            overflow-y: auto;
        }
        .admin-card-metric {
            background: white;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: var(--shadow-sm);
        }
        body.dark .admin-card-metric {
            background-color: var(--card-bg);
        }
        .admin-table-card {
            background: white;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            margin-top: 2rem;
        }
        body.dark .admin-table-card {
            background-color: var(--card-bg);
        }
    </style>
</head>
<body class="<?php echo (isset($_COOKIE['theme']) && $_COOKIE['theme'] === 'dark') ? 'dark' : ''; ?>">

<div class="admin-layout">
    <!-- Admin Sidebar -->
    <aside class="admin-sidebar">
        <div>
            <h2 style="font-family:var(--font-title); font-size:1.5rem; font-weight:800; color:white;">UrbanLook <span style="font-size:0.75rem; color:var(--accent-color); font-weight:700; text-transform:uppercase; border:1px solid var(--accent-color); padding:0.1rem 0.4rem; border-radius:4px; margin-left:0.2rem; vertical-align:middle;">Admin</span></h2>
            <p style="font-size:0.75rem; color:rgba(255,255,255,0.4); margin-top:0.3rem;">Logged in as admin</p>
        </div>
        
        <nav class="admin-sidebar-menu">
            <a href="dashboard.php" class="admin-sidebar-link <?php echo isAdminActive('dashboard.php'); ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9"></rect><rect x="14" y="3" width="7" height="5"></rect><rect x="14" y="12" width="7" height="9"></rect><rect x="3" y="16" width="7" height="5"></rect></svg>
                Dashboard Overview
            </a>
            <a href="products.php" class="admin-sidebar-link <?php echo isAdminActive('products.php'); ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path></svg>
                Product Manager
            </a>
            <a href="orders.php" class="admin-sidebar-link <?php echo isAdminActive('orders.php'); ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                Order Pipeline
            </a>
            <a href="categories.php" class="admin-sidebar-link <?php echo isAdminActive('categories.php'); ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line><line x1="3" y1="6" x2="3.01" y2="6"></line><line x1="3" y1="12" x2="3.01" y2="12"></line><line x1="3" y1="18" x2="3.01" y2="18"></line></svg>
                Category Manager
            </a>
            <a href="coupons.php" class="admin-sidebar-link <?php echo isAdminActive('coupons.php'); ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg>
                Coupon Codes
            </a>
        </nav>
        
        <div style="margin-top:auto; display:flex; flex-direction:column; gap:0.5rem;">
            <a href="../index.php" class="admin-sidebar-link" style="background-color:rgba(255,255,255,0.05);">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                View Live Shop
            </a>
            <a href="../logout.php" class="admin-sidebar-link" style="color:var(--danger-color); background-color:rgba(239,68,68,0.08);">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                Sign Out
            </a>
        </div>
    </aside>
    
    <!-- Main Content Panel -->
    <div class="admin-content">
        <!-- Toast Notification Container for Admin Panel -->
        <div id="toastContainer" class="toast-container"></div>
