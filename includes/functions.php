<?php
// includes/functions.php

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Include database connection
require_once __DIR__ . '/db.php';

// Initialize session-based cart and wishlist if they don't exist
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
if (!isset($_SESSION['wishlist'])) {
    $_SESSION['wishlist'] = [];
}

// Clean user input (XSS protection)
function cleanInput($data) {
    if (is_array($data)) {
        return array_map('cleanInput', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check if logged in user is admin
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

// Enforce login for customers
function requireLogin() {
    if (!isLoggedIn()) {
        setFlashMessage('warning', 'Please login to continue.');
        header("Location: login.php");
        exit();
    }
}

// Enforce admin login
function requireAdmin() {
    if (!isAdmin()) {
        setFlashMessage('error', 'Access denied. Administrator privileges required.');
        header("Location: ../login.php"); // Assuming admin pages are inside /admin subdirectory
        exit();
    }
}

// Set Toast Flash Message
function setFlashMessage($type, $message) {
    $_SESSION['flash_messages'][] = [
        'type' => $type, // 'success', 'error', 'info', 'warning'
        'message' => $message
    ];
}

// Get and clear Flash Messages
function getFlashMessages() {
    $messages = isset($_SESSION['flash_messages']) ? $_SESSION['flash_messages'] : [];
    unset($_SESSION['flash_messages']);
    return $messages;
}

// Get categories
function getCategories() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT * FROM categories ORDER BY category_name ASC");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

// Get single product by ID
function getProductById($id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT p.*, c.category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE p.id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        return null;
    }
}

// Sync session cart with database cart on user login
function syncCartOnLogin($userId) {
    global $pdo;
    if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
        try {
            foreach ($_SESSION['cart'] as $productId => $quantity) {
                // Check if product already in user database cart
                $stmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE user_id = :user_id AND product_id = :product_id");
                $stmt->execute(['user_id' => $userId, 'product_id' => $productId]);
                $item = $stmt->fetch();
                
                if ($item) {
                    // Update quantity
                    $newQty = $item['quantity'] + $quantity;
                    $update = $pdo->prepare("UPDATE cart SET quantity = :qty WHERE id = :id");
                    $update->execute(['qty' => $newQty, 'id' => $item['id']]);
                } else {
                    // Insert new
                    $insert = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (:user_id, :product_id, :qty)");
                    $insert->execute(['user_id' => $userId, 'product_id' => $productId, 'qty' => $quantity]);
                }
            }
            // Clear session cart
            $_SESSION['cart'] = [];
        } catch (PDOException $e) {
            // Log error or ignore
        }
    }
}

// Sync session wishlist with database wishlist on user login
function syncWishlistOnLogin($userId) {
    global $pdo;
    if (isset($_SESSION['wishlist']) && !empty($_SESSION['wishlist'])) {
        try {
            foreach ($_SESSION['wishlist'] as $productId) {
                $stmt = $pdo->prepare("INSERT IGNORE INTO wishlist (user_id, product_id) VALUES (:user_id, :product_id)");
                $stmt->execute(['user_id' => $userId, 'product_id' => $productId]);
            }
            $_SESSION['wishlist'] = [];
        } catch (PDOException $e) {
            // Ignore
        }
    }
}

// Fetch user's cart items count (for badge in header)
function getCartCount() {
    if (isLoggedIn()) {
        global $pdo;
        try {
            $stmt = $pdo->prepare("SELECT SUM(quantity) FROM cart WHERE user_id = :user_id");
            $stmt->execute(['user_id' => $_SESSION['user_id']]);
            $count = $stmt->fetchColumn();
            return $count ? (int)$count : 0;
        } catch (PDOException $e) {
            return 0;
        }
    } else {
        return array_sum($_SESSION['cart']);
    }
}

// Fetch user's wishlist items count
function getWishlistCount() {
    if (isLoggedIn()) {
        global $pdo;
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = :user_id");
            $stmt->execute(['user_id' => $_SESSION['user_id']]);
            return (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            return 0;
        }
    } else {
        return count($_SESSION['wishlist']);
    }
}

// Fetch all items currently in cart (returns detailed product info and quantity)
function getCartItems() {
    global $pdo;
    $items = [];
    if (isLoggedIn()) {
        try {
            $stmt = $pdo->prepare("SELECT c.id as cart_id, c.product_id, c.quantity, p.title, p.price, p.discount, p.image, p.stock, p.brand FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = :user_id");
            $stmt->execute(['user_id' => $_SESSION['user_id']]);
            $items = $stmt->fetchAll();
        } catch (PDOException $e) {
            $items = [];
        }
    } else {
        if (!empty($_SESSION['cart'])) {
            $ids = array_keys($_SESSION['cart']);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            try {
                $stmt = $pdo->prepare("SELECT id as product_id, id, title, price, discount, image, stock, brand FROM products WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                $products = $stmt->fetchAll();
                
                foreach ($products as $p) {
                    $p['quantity'] = $_SESSION['cart'][$p['id']];
                    $p['cart_id'] = $p['id']; // guest fallback
                    $items[] = $p;
                }
            } catch (PDOException $e) {
                $items = [];
            }
        }
    }
    return $items;
}

// Fetch wishlist items
function getWishlistItems() {
    global $pdo;
    $items = [];
    if (isLoggedIn()) {
        try {
            $stmt = $pdo->prepare("SELECT w.id as wishlist_id, w.product_id, p.title, p.price, p.discount, p.image, p.stock, p.brand FROM wishlist w JOIN products p ON w.product_id = p.id WHERE w.user_id = :user_id");
            $stmt->execute(['user_id' => $_SESSION['user_id']]);
            $items = $stmt->fetchAll();
        } catch (PDOException $e) {
            $items = [];
        }
    } else {
        if (!empty($_SESSION['wishlist'])) {
            $ids = $_SESSION['wishlist'];
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            try {
                $stmt = $pdo->prepare("SELECT id as product_id, title, price, discount, image, stock, brand FROM products WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                $items = $stmt->fetchAll();
            } catch (PDOException $e) {
                $items = [];
            }
        }
    }
    return $items;
}

// Calculate cart financial totals
function getCartTotals() {
    $items = getCartItems();
    $subtotal = 0;
    $discount = 0;
    $totalItems = 0;
    
    foreach ($items as $item) {
        $qty = $item['quantity'];
        $price = $item['price'];
        $discPercent = $item['discount'];
        
        $itemTotal = $price * $qty;
        $subtotal += $itemTotal;
        
        if ($discPercent > 0) {
            $discount += ($price * ($discPercent / 100)) * $qty;
        }
        $totalItems += $qty;
    }
    
    // Shipping calculations (e.g. Free shipping above 999, else 99 rupees flat)
    $shipping = 0;
    if ($subtotal > 0 && ($subtotal - $discount) < 999) {
        $shipping = 99;
    }
    
    // Apply coupon if set in session
    $couponDiscount = 0;
    $couponCode = '';
    if (isset($_SESSION['coupon'])) {
        $c = $_SESSION['coupon'];
        $couponCode = $c['code'];
        $payable = $subtotal - $discount;
        if ($payable >= $c['min_cart_value']) {
            if ($c['discount_type'] === 'percentage') {
                $couponDiscount = $payable * ($c['discount_value'] / 100);
            } else {
                $couponDiscount = $c['discount_value'];
            }
        } else {
            // Invalidate coupon if cart drops below min value
            unset($_SESSION['coupon']);
        }
    }
    
    $grandTotal = ($subtotal - $discount - $couponDiscount) + $shipping;
    if ($grandTotal < 0) $grandTotal = 0;
    
    return [
        'subtotal' => $subtotal,
        'discount' => $discount,
        'coupon_code' => $couponCode,
        'coupon_discount' => $couponDiscount,
        'shipping' => $shipping,
        'grand_total' => $grandTotal,
        'total_items' => $totalItems
    ];
}

// Fetch recently viewed products from session
function getRecentlyViewedProducts() {
    global $pdo;
    if (empty($_SESSION['recently_viewed'])) {
        return [];
    }
    
    // Keep max 6 items
    $ids = array_slice($_SESSION['recently_viewed'], 0, 6);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    try {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $products = $stmt->fetchAll();
        
        // Sort in order of recently viewed
        $sorted = [];
        foreach ($ids as $id) {
            foreach ($products as $p) {
                if ($p['id'] == $id) {
                    $sorted[] = $p;
                    break;
                }
            }
        }
        return $sorted;
    } catch (PDOException $e) {
        return [];
    }
}

// Add to recently viewed
function addToRecentlyViewed($productId) {
    if (!isset($_SESSION['recently_viewed'])) {
        $_SESSION['recently_viewed'] = [];
    }
    
    // Remove if already exists to move it to the front
    $_SESSION['recently_viewed'] = array_diff($_SESSION['recently_viewed'], [$productId]);
    
    // Prepend
    array_unshift($_SESSION['recently_viewed'], $productId);
    
    // Keep only last 10
    $_SESSION['recently_viewed'] = array_slice($_SESSION['recently_viewed'], 0, 10);
}
?>
