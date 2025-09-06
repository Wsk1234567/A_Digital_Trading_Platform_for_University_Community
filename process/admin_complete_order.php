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
    if ($action === 'complete') {
        // Start transaction
        $db->beginTransaction();
        
        try {
            // Get order details first
            $stmt = $db->prepare("SELECT seller_id, order_amount FROM orders WHERE id = ? AND order_status != 'completed'");
            $stmt->execute([$order_id]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$order) {
                throw new Exception('Order not found or already completed');
            }
            
            // Update order status to completed
            $stmt = $db->prepare("UPDATE orders SET order_status = 'completed', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $result = $stmt->execute([$order_id]);
            
            if (!$result) {
                throw new Exception('Failed to update order status');
            }
            
            // Add money to seller's wallet
            $stmt = $db->prepare("UPDATE users SET seller_wallet = seller_wallet + ? WHERE id = ?");
            $result = $stmt->execute([$order['order_amount'], $order['seller_id']]);
            
            if (!$result) {
                throw new Exception('Failed to update seller wallet');
            }
            
            // Commit transaction
            $db->commit();
            
            echo json_encode([
                'success' => true, 
                'message' => 'Order marked as completed successfully. Seller wallet updated.',
                'amount_added' => $order['order_amount']
            ]);
            
        } catch (Exception $e) {
            // Rollback transaction on error
            $db->rollBack();
            throw $e;
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    error_log('Error completing order: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred: ' . $e->getMessage()]);
}
?>
