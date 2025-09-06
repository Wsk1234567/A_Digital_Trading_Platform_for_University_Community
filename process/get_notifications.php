<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

require_once '../config/database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    $user_id = $_SESSION['user_id'];
    
    // Get notifications for the current user
    $stmt = $conn->prepare("
        SELECT n.*, 
               u.first_name, u.last_name, u.profile_picture,
               i.item_name, i.item_image
        FROM notifications n
        LEFT JOIN users u ON n.sender_id = u.id
        LEFT JOIN items i ON n.item_id = i.id
        WHERE n.user_id = :user_id
        ORDER BY n.created_at DESC
        LIMIT 50
    ");
    
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get unread count
    $stmt = $conn->prepare("
        SELECT COUNT(*) as unread_count
        FROM notifications
        WHERE user_id = :user_id AND is_read = FALSE
    ");
    
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $unread_result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'notifications' => $notifications,
        'unread_count' => $unread_result['unread_count']
    ]);
    
} catch(PDOException $e) {
    error_log("Error fetching notifications: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?> 