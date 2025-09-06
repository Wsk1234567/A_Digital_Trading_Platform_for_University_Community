<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

require_once '../config/database.php';

$database = new Database();
$conn = $database->getConnection();

try {
    $user_id = $_SESSION['user_id'];
    
    // Get buyer orders count (pending orders only)
    $stmt = $conn->prepare("
        SELECT COUNT(*) as count 
        FROM orders 
        WHERE buyer_id = :user_id 
        AND order_status = 'pending'
    ");
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $buyer_count = $stmt->fetchColumn();
    
    // Get seller orders count (pending orders only)
    $stmt = $conn->prepare("
        SELECT COUNT(*) as count 
        FROM orders 
        WHERE seller_id = :user_id 
        AND order_status = 'pending'
    ");
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $seller_count = $stmt->fetchColumn();
    
    // Total unread orders
    $total_count = $buyer_count + $seller_count;
    
    echo json_encode([
        'success' => true,
        'data' => [
            'buyer_count' => $buyer_count,
            'seller_count' => $seller_count,
            'total_count' => $total_count
        ]
    ]);
    
} catch(PDOException $e) {
    error_log("Error getting orders count: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?> 