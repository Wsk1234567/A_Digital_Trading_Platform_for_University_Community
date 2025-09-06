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

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    // Get POST data
    $receiver_id = $_POST['receiver_id'] ?? '';
    $item_id = $_POST['item_id'] ?? '';
    $message_text = trim($_POST['message'] ?? '');
    
    // Validation
    if (empty($receiver_id) || empty($item_id) || $message_text === '') {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }
    
    if (strlen($message_text) > 500) {
        echo json_encode(['success' => false, 'message' => 'Message too long (max 500 characters)']);
        exit;
    }
    
    // Generate message ID using DB helper to avoid collisions
    $stmt = $conn->prepare("SELECT generate_message_id() AS message_id");
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $message_id = $row['message_id'];
    
    // Insert message into database
    $stmt = $conn->prepare("
        INSERT INTO chat_messages (id, sender_id, receiver_id, item_id, message) 
        VALUES (:id, :sender_id, :receiver_id, :item_id, :message)
    ");
    
    $stmt->bindParam(':id', $message_id);
    $stmt->bindParam(':sender_id', $_SESSION['user_id']);
    $stmt->bindParam(':receiver_id', $receiver_id);
    $stmt->bindParam(':item_id', $item_id);
    $stmt->bindParam(':message', $message_text);
    
    if ($stmt->execute()) {
        // Get the inserted message with timestamp
        $stmt = $conn->prepare("
            SELECT * FROM chat_messages WHERE id = :message_id
        ");
        $stmt->bindParam(':message_id', $message_id);
        $stmt->execute();
        $message = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Create notification for the receiver
        try {
            // Get sender info for notification
            $stmt = $conn->prepare("SELECT first_name, last_name FROM users WHERE id = :sender_id");
            $stmt->bindParam(':sender_id', $_SESSION['user_id']);
            $stmt->execute();
            $sender = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Get item info for notification
            $stmt = $conn->prepare("SELECT item_name FROM items WHERE id = :item_id");
            $stmt->bindParam(':item_id', $item_id);
            $stmt->execute();
            $item = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Generate notification ID
            $stmt = $conn->prepare("SELECT generate_notification_id() as notification_id");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $notification_id = $result['notification_id'];
            
            // Create notification
            $notification_title = "New Message";
            $notification_message = $sender['first_name'] . " sent you a message about " . $item['item_name'];
            
            $stmt = $conn->prepare("
                INSERT INTO notifications (id, user_id, sender_id, item_id, notification_type, title, message)
                VALUES (:id, :user_id, :sender_id, :item_id, :notification_type, :title, :message)
            ");
            
            $stmt->bindParam(':id', $notification_id);
            $stmt->bindParam(':user_id', $receiver_id);
            $stmt->bindParam(':sender_id', $_SESSION['user_id']);
            $stmt->bindParam(':item_id', $item_id);
            $notification_type = 'new_message';
            $stmt->bindParam(':notification_type', $notification_type);
            $stmt->bindParam(':title', $notification_title);
            $stmt->bindParam(':message', $notification_message);
            
            $stmt->execute();
        } catch (Exception $e) {
            // Log notification error but don't fail the message send
            error_log("Error creating notification: " . $e->getMessage());
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Message sent successfully',
            'data' => [
                'id' => $message['id'],
                'sender_id' => $message['sender_id'],
                'receiver_id' => $message['receiver_id'],
                'item_id' => $message['item_id'],
                'message' => $message['message'],
                'is_read' => $message['is_read'],
                'created_at' => $message['created_at']
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to send message']);
    }
    
} catch (PDOException $e) {
    error_log("Error sending message: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
} catch (Exception $e) {
    error_log("Error sending message: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred']);
}
?> 