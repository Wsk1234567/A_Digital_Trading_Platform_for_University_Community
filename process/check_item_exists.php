<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['exists' => false, 'message' => 'User not logged in']);
    exit;
}

require_once '../config/database.php';

// Get GET parameter
$item_id = $_GET['id'] ?? '';

if (empty($item_id)) {
    echo json_encode(['exists' => false, 'message' => 'Item ID is required']);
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
    
    if ($item && $item['status'] === 'active') {
        echo json_encode(['exists' => true, 'message' => 'Item exists']);
    } else {
        echo json_encode(['exists' => false, 'message' => 'Item not found or not available']);
    }
    
} catch(PDOException $e) {
    error_log("Error checking item existence: " . $e->getMessage());
    echo json_encode(['exists' => false, 'message' => 'Database error']);
}
?>
