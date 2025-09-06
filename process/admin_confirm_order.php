<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Include database connection
require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);
$order_id = $input['order_id'] ?? null;
$action = $input['action'] ?? null;

if (!$order_id || !$action) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit();
}

try {
    if ($action === 'confirm') {
        // Update order status to confirmed
        $stmt = $db->prepare("UPDATE orders SET order_status = 'confirmed', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $result = $stmt->execute([$order_id]);
        
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Order confirmed successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to confirm order']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    error_log('Error confirming order: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>
