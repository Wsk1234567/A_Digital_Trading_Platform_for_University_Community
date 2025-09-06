<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

require_once '../config/database.php';

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);
$cart_id = $input['cart_id'] ?? '';
$item_id = $input['item_id'] ?? '';

if (empty($cart_id) || empty($item_id)) {
    echo json_encode(['success' => false, 'message' => 'Cart ID and Item ID are required']);
    exit;
}

$database = new Database();
$conn = $database->getConnection();

try {
    // Check if cart item belongs to current user
    $stmt = $conn->prepare("SELECT id FROM cart WHERE id = :cart_id AND user_id = :user_id");
    $stmt->bindParam(':cart_id', $cart_id);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Cart item not found or access denied']);
        exit;
    }
    
    // Remove item from cart
    $stmt = $conn->prepare("DELETE FROM cart WHERE id = :cart_id");
    $stmt->bindParam(':cart_id', $cart_id);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Item removed from cart']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to remove item']);
    }
    
} catch(PDOException $e) {
    error_log("Error removing item from cart: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
