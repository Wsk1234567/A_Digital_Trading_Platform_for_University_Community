<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

require_once '../config/database.php';

// Check if request is GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    // Get GET parameters
    $item_id = $_GET['item_id'] ?? '';
    $other_user_id = $_GET['other_user_id'] ?? '';
    
    // Validation
    if (empty($item_id) || empty($other_user_id)) {
        echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
        exit;
    }

    // Only allow messages if there is an active order between these users for this item
    $stmt = $conn->prepare("\n        SELECT 1 FROM orders\n        WHERE item_id = :item_id\n          AND ((buyer_id = :me AND seller_id = :other) OR (buyer_id = :other AND seller_id = :me))\n          AND order_status IN ('pending','confirmed')\n        LIMIT 1\n    ");
    $stmt->bindParam(':item_id', $item_id);
    $stmt->bindParam(':me', $_SESSION['user_id']);
    $stmt->bindParam(':other', $other_user_id);
    $stmt->execute();
    if (!$stmt->fetch(PDO::FETCH_NUM)) {
        echo json_encode(['success' => true, 'messages' => []]);
        exit;
    }
    
    // Get messages between the two users for this specific item
    $stmt = $conn->prepare("
        SELECT * FROM chat_messages 
        WHERE item_id = :item_id 
        AND ((sender_id = :user1 AND receiver_id = :user2) 
             OR (sender_id = :user2 AND receiver_id = :user1))
        ORDER BY created_at ASC
    ");
    
    $stmt->bindParam(':item_id', $item_id);
    $stmt->bindParam(':user1', $_SESSION['user_id']);
    $stmt->bindParam(':user2', $other_user_id);
    $stmt->execute();
    
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Mark messages as read if they were sent to current user
    $stmt = $conn->prepare("
        UPDATE chat_messages 
        SET is_read = TRUE 
        WHERE receiver_id = :receiver_id 
        AND sender_id = :sender_id 
        AND item_id = :item_id 
        AND is_read = FALSE
    ");
    
    $stmt->bindParam(':receiver_id', $_SESSION['user_id']);
    $stmt->bindParam(':sender_id', $other_user_id);
    $stmt->bindParam(':item_id', $item_id);
    $stmt->execute();
    
    // Format messages for frontend
    $formatted_messages = [];
    foreach ($messages as $message) {
        $formatted_messages[] = [
            'id' => $message['id'],
            'sender_id' => $message['sender_id'],
            'receiver_id' => $message['receiver_id'],
            'item_id' => $message['item_id'],
            'message' => $message['message'],
            'is_read' => (bool)$message['is_read'],
            'created_at' => $message['created_at'],
            'is_sender' => $message['sender_id'] === $_SESSION['user_id']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'messages' => $formatted_messages
    ]);
    
} catch (PDOException $e) {
    error_log("Error getting messages: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
} catch (Exception $e) {
    error_log("Error getting messages: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred']);
}
?> 