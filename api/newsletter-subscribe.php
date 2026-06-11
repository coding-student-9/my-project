<?php
// api/newsletter-subscribe.php
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request.']);
    exit();
}

$email = isset($_POST['email']) ? trim(filter_var($_POST['email'], FILTER_SANITIZE_EMAIL)) : '';

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['status' => 'error', 'message' => 'Please provide a valid email address.']);
    exit();
}

try {
    // Check if email already registered
    $stmt = $pdo->prepare("SELECT id FROM newsletter WHERE email = :email");
    $stmt->execute(['email' => $email]);
    if ($stmt->fetch()) {
        echo json_encode(['status' => 'error', 'message' => 'This email is already subscribed to our newsletter!']);
        exit();
    }
    
    // Register email
    $ins = $pdo->prepare("INSERT INTO newsletter (email) VALUES (:email)");
    $ins->execute(['email' => $email]);
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Thank you for subscribing to UrbanLook newsletter!'
    ]);
    
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: Please try again later.']);
}
?>
