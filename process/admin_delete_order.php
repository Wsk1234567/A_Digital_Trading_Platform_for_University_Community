<?php
session_start();
header('Content-Type: application/json');

// Check if user is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Get input data
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Invalid input data']);
    exit();
}

$order_id = $input['order_id'] ?? null;
if (!$order_id) {
    echo json_encode(['success' => false, 'message' => 'Missing order ID']);
    exit();
}

try {
    require_once '../config/database.php';
    $database = new Database();
    $db = $database->getConnection();
    
    // Check if order exists
    $stmt = $db->prepare("SELECT id, order_status FROM orders WHERE id = ?");
    $stmt->execute([$order_id]);
    
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Order not found']);
        exit();
    }
    
    // Delete the order
    $stmt = $db->prepare("DELETE FROM orders WHERE id = ?");
    $stmt->execute([$order_id]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Order deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to delete order']);
    }
    
} catch (Exception $e) {
    error_log("Error deleting order: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while deleting the order: ' . $e->getMessage()]);
}
?>
