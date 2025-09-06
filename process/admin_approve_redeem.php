<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Invalid input data']);
    exit();
}

$request_id = $input['request_id'] ?? null;
$action = $input['action'] ?? null;
$reason = $input['reason'] ?? null;

if (!$request_id || !$action) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit();
}

if (!in_array($action, ['approve', 'reject'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit();
}

try {
    require_once '../config/database.php';
    $database = new Database();
    $db = $database->getConnection();
    
    // Start transaction
    $db->beginTransaction();
    
    // Get redeem request details
    $stmt = $db->prepare("
        SELECT rr.*, u.seller_wallet 
        FROM redeem_requests rr 
        JOIN users u ON rr.seller_id = u.id 
        WHERE rr.id = ? AND rr.status = 'pending'
    ");
    $stmt->execute([$request_id]);
    $redeem_request = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$redeem_request) {
        throw new Exception('Redeem request not found or already processed');
    }
    
    if ($action === 'approve') {
        // Approve the request
        $stmt = $db->prepare("
            UPDATE redeem_requests 
            SET status = 'approved', updated_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$request_id]);
        
        // Mark related completed orders as redeemed
        $stmt = $db->prepare("
            UPDATE orders 
            SET status = 'redeemed' 
            WHERE seller_id = ? AND order_status = 'completed' AND status != 'redeemed'
        ");
        $stmt->execute([$redeem_request['seller_id']]);
        
        // Deduct from seller's seller_wallet (payout)
        $new_balance = (float)$redeem_request['seller_wallet'] - (float)$redeem_request['amount'];
        if ($new_balance < 0) { $new_balance = 0; }
        $stmt = $db->prepare("
            UPDATE users 
            SET seller_wallet = ? 
            WHERE id = ?
        ");
        $stmt->execute([$new_balance, $redeem_request['seller_id']]);
        
        $message = 'Redeem request approved successfully. Orders marked as redeemed.';
        $new_balance_response = $new_balance;
        
    } else { // reject
        // Reject the request
        $stmt = $db->prepare("
            UPDATE redeem_requests 
            SET status = 'rejected', rejection_reason = ?, updated_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$reason, $request_id]);
        
        $message = 'Redeem request rejected successfully';
        $new_balance_response = (float)$redeem_request['seller_wallet'];
    }
    
    // Commit transaction
    $db->commit();
    
    echo json_encode([
        'success' => true,
        'message' => $message,
        'new_balance' => $new_balance_response
    ]);
    
} catch (Exception $e) {
    // Rollback transaction on error
    if (isset($db)) {
        $db->rollBack();
    }
    
    error_log("Error processing redeem request: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while processing the request: ' . $e->getMessage()
    ]);
}
?>
