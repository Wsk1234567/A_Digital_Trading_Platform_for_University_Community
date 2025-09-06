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
    $receiver_id = $_POST['receiver_id'] ?? null;
    $item_id = $_POST['item_id'] ?? null;
    $notification_type = $_POST['notification_type'] ?? null;
    $title = $_POST['title'] ?? '';
    $message = $_POST['message'] ?? '';
    
    if (!$receiver_id || !$notification_type || !$title || !$message) {
        echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
        exit;
    }
    
    // Generate notification ID
    $stmt = $conn->prepare("SELECT generate_notification_id() as notification_id");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $notification_id = $result['notification_id'];
    
    // Create notification
    $stmt = $conn->prepare("
        INSERT INTO notifications (id, user_id, sender_id, item_id, notification_type, title, message)
        VALUES (:id, :user_id, :sender_id, :item_id, :notification_type, :title, :message)
    ");
    
    $stmt->bindParam(':id', $notification_id);
    $stmt->bindParam(':user_id', $receiver_id);
    $stmt->bindParam(':sender_id', $user_id);
    $stmt->bindParam(':item_id', $item_id);
    $stmt->bindParam(':notification_type', $notification_type);
    $stmt->bindParam(':title', $title);
    $stmt->bindParam(':message', $message);
    
    $stmt->execute();
    
    echo json_encode(['success' => true, 'notification_id' => $notification_id]);
    
} catch(PDOException $e) {
    error_log("Error creating notification: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?> 