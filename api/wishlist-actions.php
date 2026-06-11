<?php
// api/wishlist-actions.php
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn()) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Please sign in to save items to your wishlist.'
    ]);
    exit();
}

$userId = $_SESSION['user_id'];
$response = ['status' => 'error', 'message' => 'Invalid action request.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    
    if ($productId <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid product code.']);
        exit();
    }
    
    if ($action === 'toggle') {
        try {
            // Check if product exists in wishlist
            $stmt = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = :user_id AND product_id = :product_id");
            $stmt->execute(['user_id' => $userId, 'product_id' => $productId]);
            $wish = $stmt->fetch();
            
            if ($wish) {
                // Remove
                $del = $pdo->prepare("DELETE FROM wishlist WHERE id = :id");
                $del->execute(['id' => $wish['id']]);
                
                $total = getWishlistCount();
                echo json_encode([
                    'status' => 'success',
                    'action' => 'removed',
                    'message' => 'Item removed from your wishlist.',
                    'total_items' => $total
                ]);
                exit();
            } else {
                // Add
                $ins = $pdo->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (:user_id, :product_id)");
                $ins->execute(['user_id' => $userId, 'product_id' => $productId]);
                
                $total = getWishlistCount();
                echo json_encode([
                    'status' => 'success',
                    'action' => 'added',
                    'message' => 'Item added to your wishlist.',
                    'total_items' => $total
                ]);
                exit();
            }
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
            exit();
        }
    }
}

echo json_encode($response);
?>
