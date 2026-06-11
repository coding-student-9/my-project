<?php
// api/search-suggestions.php
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/functions.php';

$query = isset($_GET['q']) ? trim($_GET['q']) : '';

if (strlen($query) < 2) {
    echo json_encode([]);
    exit();
}

try {
    $searchWildcard = "%" . $query . "%";
    
    // Joint query on categories to search names, brands, or category tags
    $stmt = $pdo->prepare("
        SELECT p.id, p.title, p.price, p.discount, p.image, p.brand, c.category_name 
        FROM products p 
        JOIN categories c ON p.category_id = c.id 
        WHERE p.title LIKE :q OR p.brand LIKE :q OR c.category_name LIKE :q 
        LIMIT 6
    ");
    
    $stmt->execute(['q' => $searchWildcard]);
    $results = $stmt->fetchAll();
    
    echo json_encode($results);
    
} catch (PDOException $e) {
    echo json_encode([]);
}
?>
