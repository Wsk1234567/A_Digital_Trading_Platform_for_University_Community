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
    
    $buyer_id = $_SESSION['user_id'];
    $seller_id = $_POST['seller_id'] ?? null;
    $item_id = $_POST['item_id'] ?? null;
    $order_amount = $_POST['order_amount'] ?? null;
    $pickup_location = $_POST['pickup_location'] ?? '';
    $notes = $_POST['notes'] ?? '';
    
    if (!$seller_id || !$item_id || !$order_amount) {
        echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
        exit;
    }
    
    // Check if item is still available for sale
    $stmt = $conn->prepare("SELECT status FROM items WHERE id = :item_id");
    $stmt->bindParam(':item_id', $item_id);
    $stmt->execute();
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$item || $item['status'] !== 'active') {
        echo json_encode(['success' => false, 'message' => 'Item is no longer available for sale']);
        exit;
    }
    
    // Check if item already has pending orders
    $stmt = $conn->prepare("SELECT COUNT(*) FROM orders WHERE item_id = :item_id AND order_status IN ('pending', 'confirmed')");
    $stmt->bindParam(':item_id', $item_id);
    $stmt->execute();
    $hasPendingOrders = $stmt->fetchColumn() > 0;
    
    if ($hasPendingOrders) {
        echo json_encode(['success' => false, 'message' => 'Item already has pending orders']);
        exit;
    }
    
    // Start transaction
    $conn->beginTransaction();
    
    try {
        // Ensure chat history is reset for a brand new order between the same users for this item
        $stmt = $conn->prepare("
            DELETE FROM chat_messages
            WHERE item_id = :item_id
              AND ((sender_id = :buyer_id AND receiver_id = :seller_id)
                OR (sender_id = :seller_id AND receiver_id = :buyer_id))
        ");
        $stmt->bindParam(':item_id', $item_id);
        $stmt->bindParam(':buyer_id', $buyer_id);
        $stmt->bindParam(':seller_id', $seller_id);
        $stmt->execute();

        // Generate order ID
        $stmt = $conn->prepare("SELECT generate_order_id() as order_id");
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $order_id = $result['order_id'];
        
        // Create order
        $stmt = $conn->prepare("
            INSERT INTO orders (id, buyer_id, seller_id, item_id, order_amount, pickup_location, notes)
            VALUES (:id, :buyer_id, :seller_id, :item_id, :order_amount, :pickup_location, :notes)
        ");
        
        $stmt->bindParam(':id', $order_id);
        $stmt->bindParam(':buyer_id', $buyer_id);
        $stmt->bindParam(':seller_id', $seller_id);
        $stmt->bindParam(':item_id', $item_id);
        $stmt->bindParam(':order_amount', $order_amount);
        $stmt->bindParam(':pickup_location', $pickup_location);
        $stmt->bindParam(':notes', $notes);
        
        $stmt->execute();
        
        // Commit transaction
        $conn->commit();

        // Notify seller about new order
        try {
            // Fetch buyer and item for message
            $stmt = $conn->prepare("SELECT first_name, last_name FROM users WHERE id = :id");
            $stmt->bindParam(':id', $buyer_id);
            $stmt->execute();
            $buyer = $stmt->fetch(PDO::FETCH_ASSOC);

            $stmt = $conn->prepare("SELECT item_name FROM items WHERE id = :item_id");
            $stmt->bindParam(':item_id', $item_id);
            $stmt->execute();
            $item = $stmt->fetch(PDO::FETCH_ASSOC);

            // Generate notification id
            $stmt = $conn->prepare("SELECT generate_notification_id() as notification_id");
            $stmt->execute();
            $notification_id = $stmt->fetch(PDO::FETCH_ASSOC)['notification_id'];

            $title = 'New Order Placed';
            $message = ($buyer['first_name'] ?? 'A buyer') . ' placed an order for ' . ($item['item_name'] ?? 'your item');

            $stmt = $conn->prepare("INSERT INTO notifications (id, user_id, sender_id, item_id, notification_type, title, message) VALUES (:id, :user_id, :sender_id, :item_id, :type, :title, :message)");
            $type = 'new_order';
            $stmt->bindParam(':id', $notification_id);
            $stmt->bindParam(':user_id', $seller_id);
            $stmt->bindParam(':sender_id', $buyer_id);
            $stmt->bindParam(':item_id', $item_id);
            $stmt->bindParam(':type', $type);
            $stmt->bindParam(':title', $title);
            $stmt->bindParam(':message', $message);
            $stmt->execute();
        } catch (Exception $e) {
            error_log('Notify seller new order failed: ' . $e->getMessage());
        }

        echo json_encode(['success' => true, 'order_id' => $order_id]);
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        throw $e;
    }
    
} catch(PDOException $e) {
    error_log("Error creating order: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?> 