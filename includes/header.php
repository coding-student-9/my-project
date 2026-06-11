<?php
// includes/header.php
require_once __DIR__ . '/functions.php';

// Helper for active navigation link
function isActive($pageName) {
    $current = basename($_SERVER['PHP_SELF']);
    return ($current === $pageName) ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UrbanLook - Modern Full Stack E-Commerce</title>
    <!-- Modern Typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Main Style Sheet -->
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- Dark Mode Sheet -->
    <link rel="stylesheet" href="assets/css/dark-mode.css">
</head>
<body>

<!-- Sticky Header -->
<header class="main-header">
    <div class="header-container">
        <!-- Logo -->
        <a href="index.php" class="logo">
            <span>Urban</span>Look
        </a>

        <!-- Search Bar -->
        <div class="search-wrapper">
            <form action="category.php" method="GET" class="search-form">
                <select name="category" class="search-category-select">
                    <option value="">All Categories</option>
                    <?php 
                    $headerCats = getCategories();
                    foreach ($headerCats as $hcat): 
                    ?>
                        <option value="<?php echo $hcat['id']; ?>" <?php echo (isset($_GET['category']) && $_GET['category'] == $hcat['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($hcat['category_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="search-input-container">
                    <input type="text" name="search" id="searchInput" autocomplete="off" placeholder="Search for products, brands and categories..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                    <!-- Instant Suggestions Dropdown -->
                    <div id="searchSuggestions" class="search-suggestions-dropdown"></div>
                </div>
                <button type="submit" class="search-btn">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                </button>
            </form>
        </div>

        <!-- Utility Navigation -->
        <div class="header-utilities">
            <!-- Dark Mode Toggle -->
            <button id="darkModeToggle" class="utility-btn" aria-label="Toggle Dark Mode">
                <!-- Moon Icon -->
                <svg class="moon-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
                <!-- Sun Icon -->
                <svg class="sun-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>
            </button>

            <!-- Product Compare Link -->
            <a href="compare.php" class="utility-btn" aria-label="Product Comparison">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 3h5v5M4 20L20 4M20 16v5h-5M4 4l16 16"/></svg>
            </a>

            <!-- Wishlist Icon -->
            <a href="wishlist.php" class="utility-btn" aria-label="Wishlist">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>
                <span class="badge" id="wishlistBadge"><?php echo getWishlistCount(); ?></span>
            </a>

            <!-- Cart Drawer Icon -->
            <button id="cartDrawerBtn" class="utility-btn" aria-label="Shopping Cart">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                <span class="badge" id="cartBadge"><?php echo getCartCount(); ?></span>
            </button>

            <!-- User Menu -->
            <div class="user-menu-wrapper">
                <button class="utility-btn" id="userMenuBtn" aria-label="User Account">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                    <span class="user-name-label">
                        <?php echo isLoggedIn() ? explode(' ', $_SESSION['user_name'])[0] : 'Sign In'; ?>
                    </span>
                </button>
                <div class="user-dropdown-menu">
                    <?php if (isLoggedIn()): ?>
                        <div class="dropdown-header">
                            <p class="name"><?php echo htmlspecialchars($_SESSION['user_name']); ?></p>
                            <p class="email"><?php echo htmlspecialchars($_SESSION['user_email']); ?></p>
                        </div>
                        <hr>
                        <a href="dashboard.php">My Account & Orders</a>
                        <a href="wishlist.php">My Wishlist</a>
                        <?php if (isAdmin()): ?>
                            <a href="admin/dashboard.php" class="admin-link">Admin Dashboard</a>
                        <?php endif; ?>
                        <hr>
                        <a href="logout.php" class="logout-link">Sign Out</a>
                    <?php else: ?>
                        <a href="login.php">Sign In / Log In</a>
                        <a href="signup.php">Create Account</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Secondary Nav Categories Row -->
    <nav class="categories-nav">
        <div class="nav-container">
            <a href="index.php" class="nav-link <?php echo isActive('index.php'); ?>">Home</a>
            <div class="nav-dropdown-wrapper">
                <span class="nav-link dropdown-trigger">Shop Categories 
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                </span>
                <div class="nav-dropdown-content">
                    <?php foreach ($headerCats as $navcat): ?>
                        <a href="category.php?category=<?php echo $navcat['id']; ?>">
                            <?php echo htmlspecialchars($navcat['category_name']); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <!-- Individual Direct Links -->
            <a href="category.php?category=<?php echo isset($catMap['men']) ? $catMap['men'] : '1'; ?>" class="nav-link">Men</a>
            <a href="category.php?category=<?php echo isset($catMap['women']) ? $catMap['women'] : '2'; ?>" class="nav-link">Women</a>
            <a href="category.php?category=<?php echo isset($catMap['kids']) ? $catMap['kids'] : '3'; ?>" class="nav-link">Kids</a>
            <a href="category.php?category=<?php echo isset($catMap['electronics']) ? $catMap['electronics'] : '4'; ?>" class="nav-link">Electronics</a>
            <a href="category.php?category=<?php echo isset($catMap['accessories']) ? $catMap['accessories'] : '6'; ?>" class="nav-link">Accessories</a>
            <a href="category.php?category=<?php echo isset($catMap['footwear']) ? $catMap['footwear'] : '7'; ?>" class="nav-link">Footwear</a>
            <a href="category.php?category=<?php echo isset($catMap['beauty']) ? $catMap['beauty'] : '8'; ?>" class="nav-link">Beauty</a>
        </div>
    </nav>
</header>

<!-- Floating Cart Sidebar (Slide-in) -->
<div id="cartSidebar" class="cart-sidebar">
    <div class="cart-sidebar-overlay" id="cartSidebarOverlay"></div>
    <div class="cart-sidebar-content">
        <div class="cart-sidebar-header">
            <h3>Shopping Cart (<span id="cartSidebarCount"><?php echo getCartCount(); ?></span>)</h3>
            <button id="closeCartSidebar" aria-label="Close Cart">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>
        <!-- Scrollable items area -->
        <div class="cart-sidebar-body" id="cartSidebarBody">
            <!-- Dynamically populated via Javascript AJAX calls -->
            <div class="loading-spinner">Loading cart...</div>
        </div>
        <!-- Sticky Totals Footer -->
        <div class="cart-sidebar-footer" id="cartSidebarFooter">
            <!-- Dynamically populated -->
        </div>
    </div>
</div>

<!-- Quick View Modal -->
<div id="quickViewModal" class="modal">
    <div class="modal-overlay" onclick="closeQuickView()"></div>
    <div class="modal-content">
        <button class="close-modal-btn" onclick="closeQuickView()" aria-label="Close Modal">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
        </button>
        <div class="modal-body" id="quickViewModalBody">
            <!-- Loaded via AJAX -->
            <div class="loading-spinner">Loading...</div>
        </div>
    </div>
</div>

<!-- Product Comparison Quick Widget / Sticky Tray -->
<div id="compareWidget" class="compare-tray">
    <div class="compare-tray-container">
        <span>Compare Products (<strong id="compareCount">0</strong>/3)</span>
        <div class="compare-tray-items" id="compareTrayItems"></div>
        <div class="compare-tray-actions">
            <a href="compare.php" class="btn btn-primary btn-sm">Compare Now</a>
            <button class="btn btn-outline btn-sm" onclick="clearComparison()">Clear</button>
        </div>
    </div>
</div>

<!-- Toast Notifications Container -->
<div id="toastContainer" class="toast-container"></div>
