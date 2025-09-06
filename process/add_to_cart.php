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
$item_id = $input['item_id'] ?? '';

if (empty($item_id)) {
    echo json_encode(['success' => false, 'message' => 'Item ID is required']);
    exit;
}

$database = new Database();
$conn = $database->getConnection();

try {
    // Check if item exists and is active
    $stmt = $conn->prepare("SELECT id, status FROM items WHERE id = :item_id");
    $stmt->bindParam(':item_id', $item_id);
    $stmt->execute();
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$item) {
        echo json_encode(['success' => false, 'message' => 'Item not found']);
        exit;
    }
    
    if ($item['status'] !== 'active') {
        echo json_encode(['success' => false, 'message' => 'Item is not available']);
        exit;
    }
    
    // Check if item is already in cart
    $stmt = $conn->prepare("SELECT id FROM cart WHERE user_id = :user_id AND item_id = :item_id");
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->bindParam(':item_id', $item_id);
    $stmt->execute();
    
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Item already in cart']);
        exit;
    }
    
    // Generate cart ID
    $stmt = $conn->prepare("SELECT generate_cart_id() as cart_id");
    $stmt->execute();
    $cart_id = $stmt->fetch(PDO::FETCH_ASSOC)['cart_id'];
    
    // Add item to cart
    $stmt = $conn->prepare("INSERT INTO cart (id, user_id, item_id) VALUES (:cart_id, :user_id, :item_id)");
    $stmt->bindParam(':cart_id', $cart_id);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->bindParam(':item_id', $item_id);
    $stmt->execute();
    
    echo json_encode(['success' => true, 'message' => 'Item added to cart', 'cart_id' => $cart_id]);
    
} catch(PDOException $e) {
    error_log("Error adding item to cart: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
