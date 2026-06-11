<?php
// api/cart-actions.php
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/functions.php';

$response = ['status' => 'error', 'message' => 'Invalid request method.'];

// Helper to return success/error JSON response
function sendResponse($status, $message, $extra = []) {
    $totals = getCartTotals();
    $res = array_merge([
        'status' => $status,
        'message' => $message,
        'total_items' => $totals['total_items']
    ], $extra);
    echo json_encode($res);
    exit();
}

// 1. GET requests (e.g. Fetching latest cart data)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = isset($_GET['action']) ? $_GET['action'] : '';
    
    if ($action === 'get_cart_data') {
        $totals = getCartTotals();
        $items = getCartItems();
        sendResponse('success', 'Cart data retrieved.', [
            'items' => $items,
            'subtotal' => $totals['subtotal'],
            'discount' => $totals['discount'],
            'coupon_discount' => $totals['coupon_discount'],
            'shipping' => $totals['shipping'],
            'grand_total' => $totals['grand_total']
        ]);
    }
}

// 2. POST requests (e.g. Mutating cart state)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
    
    if ($productId <= 0) {
        sendResponse('error', 'Invalid product selection.');
    }
    
    // Fetch product details & verify stock availability
    $product = getProductById($productId);
    if (!$product) {
        sendResponse('error', 'Product not found.');
    }
    
    if ($quantity > $product['stock']) {
        sendResponse('error', "Only {$product['stock']} units of this item are available.");
    }

    if ($action === 'add') {
        if (isLoggedIn()) {
            try {
                // Check if already in DB cart
                $stmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE user_id = :user_id AND product_id = :product_id");
                $stmt->execute(['user_id' => $_SESSION['user_id'], 'product_id' => $productId]);
                $item = $stmt->fetch();
                
                if ($item) {
                    $newQty = $item['quantity'] + $quantity;
                    if ($newQty > $product['stock']) {
                        sendResponse('error', "Cannot add more. Max available stock is {$product['stock']}.");
                    }
                    $update = $pdo->prepare("UPDATE cart SET quantity = :qty WHERE id = :id");
                    $update->execute(['qty' => $newQty, 'id' => $item['id']]);
                } else {
                    $insert = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (:user_id, :product_id, :qty)");
                    $insert->execute(['user_id' => $_SESSION['user_id'], 'product_id' => $productId, 'qty' => $quantity]);
                }
            } catch (PDOException $e) {
                sendResponse('error', 'Database error: ' . $e->getMessage());
            }
        } else {
            // Guest session cart
            if (isset($_SESSION['cart'][$productId])) {
                $newQty = $_SESSION['cart'][$productId] + $quantity;
                if ($newQty > $product['stock']) {
                    sendResponse('error', "Cannot add more. Max available stock is {$product['stock']}.");
                }
                $_SESSION['cart'][$productId] = $newQty;
            } else {
                $_SESSION['cart'][$productId] = $quantity;
            }
        }
        sendResponse('success', "Added '{$product['title']}' to your cart.");
        
    } elseif ($action === 'update') {
        if ($quantity <= 0) {
            // Remove instead
            $action = 'remove';
        } else {
            if (isLoggedIn()) {
                try {
                    $stmt = $pdo->prepare("UPDATE cart SET quantity = :qty WHERE user_id = :user_id AND product_id = :product_id");
                    $stmt->execute(['qty' => $quantity, 'user_id' => $_SESSION['user_id'], 'product_id' => $productId]);
                } catch (PDOException $e) {
                    sendResponse('error', 'Database error.');
                }
            } else {
                $_SESSION['cart'][$productId] = $quantity;
            }
            sendResponse('success', "Cart quantity updated.");
        }
    }
    
    // We fall through to remove if action is remove or update set quantity <= 0
    if ($action === 'remove') {
        if (isLoggedIn()) {
            try {
                $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = :user_id AND product_id = :product_id");
                $stmt->execute(['user_id' => $_SESSION['user_id'], 'product_id' => $productId]);
            } catch (PDOException $e) {
                sendResponse('error', 'Database error.');
            }
        } else {
            if (isset($_SESSION['cart'][$productId])) {
                unset($_SESSION['cart'][$productId]);
            }
        }
        sendResponse('success', "Removed item from cart.");
    }
}

echo json_encode($response);
?>
