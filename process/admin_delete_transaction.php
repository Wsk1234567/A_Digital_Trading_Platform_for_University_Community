<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
$transaction_id = $input['transaction_id'] ?? null;
$action = $input['action'] ?? null;

if (!$transaction_id || $action !== 'delete') {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit();
}

// Include database connection
require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

try {
    // First check if transaction exists
    $stmt = $db->prepare("SELECT id, order_status FROM orders WHERE id = ?");
    $stmt->execute([$transaction_id]);
    $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$transaction) {
        echo json_encode(['success' => false, 'message' => 'Transaction not found']);
        exit();
    }
    
    // Delete the transaction (order)
    $stmt = $db->prepare("DELETE FROM orders WHERE id = ?");
    $result = $stmt->execute([$transaction_id]);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Transaction deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to delete transaction']);
    }
    
} catch (Exception $e) {
    error_log('Error deleting transaction: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>
