<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $database = new Database();
    $conn = $database->getConnection();

    $order_id = $_POST['order_id'] ?? '';
    $item_id = $_POST['item_id'] ?? '';
    $seller_id = $_POST['seller_id'] ?? '';
    $amount = (float)($_POST['amount'] ?? 0);
    $password = $_POST['password'] ?? '';

    if ($order_id === '' || $item_id === '' || $seller_id === '' || $amount <= 0 || $password === '') {
        echo json_encode(['success' => false, 'message' => 'Missing or invalid parameters']);
        exit;
    }

    // Load buyer (current user)
    $stmt = $conn->prepare("SELECT id, password_hash, uni_coins FROM users WHERE id = :id");
    $stmt->bindParam(':id', $_SESSION['user_id']);
    $stmt->execute();
    $buyer = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$buyer) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }

    if (!password_verify($password, $buyer['password_hash'])) {
        echo json_encode(['success' => false, 'message' => 'Incorrect password']);
        exit;
    }

    // Validate order ownership and status (only pending orders are valid)
    $stmt = $conn->prepare("\n        SELECT * FROM orders\n        WHERE id = :order_id AND item_id = :item_id AND buyer_id = :buyer_id AND seller_id = :seller_id\n          AND order_status = 'pending'\n        LIMIT 1\n    ");
    $stmt->bindParam(':order_id', $order_id);
    $stmt->bindParam(':item_id', $item_id);
    $stmt->bindParam(':buyer_id', $_SESSION['user_id']);
    $stmt->bindParam(':seller_id', $seller_id);
    $stmt->execute();
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'Order not found']);
        exit;
    }

    // Check balance
    if ((float)$buyer['uni_coins'] < $amount) {
        echo json_encode(['success' => false, 'message' => 'Insufficient balance']);
        exit;
    }

    // Transfer coins: buyer.uni_coins -> seller.seller_wallet, mark order completed
    $conn->beginTransaction();
    try {
        // Deduct buyer coins
        $stmt = $conn->prepare("UPDATE users SET uni_coins = uni_coins - :amount WHERE id = :buyer_id");
        $stmt->bindParam(':amount', $amount);
        $stmt->bindParam(':buyer_id', $buyer['id']);
        $stmt->execute();

        // Credit seller wallet
        $stmt = $conn->prepare("UPDATE users SET seller_wallet = seller_wallet + :amount WHERE id = :seller_id");
        $stmt->bindParam(':amount', $amount);
        $stmt->bindParam(':seller_id', $seller_id);
        $stmt->execute();

        // Update order status
        $stmt = $conn->prepare("UPDATE orders SET order_status = 'completed' WHERE id = :order_id");
        $stmt->bindParam(':order_id', $order_id);
        $stmt->execute();

        // Update item status to sold
        $stmt = $conn->prepare("UPDATE items SET status = 'sold' WHERE id = :item_id");
        $stmt->bindParam(':item_id', $item_id);
        $stmt->execute();

        // Create notifications for both buyer and seller about payment
        try {
            // Generate notification IDs
            $stmt = $conn->prepare("SELECT generate_notification_id() as nid");
            $stmt->execute();
            $buyerNotifId = $stmt->fetch(PDO::FETCH_ASSOC)['nid'];
            $stmt->execute();
            $sellerNotifId = $stmt->fetch(PDO::FETCH_ASSOC)['nid'];

            // Compose messages
            $buyerTitle = 'Payment Successful';
            $buyerMsg = 'You paid ' . number_format($amount, 0) . ' coins for order ' . $order_id . '.';
            $sellerTitle = 'Order Paid';
            $sellerMsg = 'Your order ' . $order_id . ' has been paid ' . number_format($amount, 0) . ' coins.';

            // Notify buyer
            $stmt = $conn->prepare("INSERT INTO notifications (id, user_id, sender_id, item_id, notification_type, title, message) VALUES (:id, :user_id, :sender_id, :item_id, :type, :title, :message)");
            $type = 'payment_completed';
            $stmt->bindParam(':id', $buyerNotifId);
            $stmt->bindParam(':user_id', $buyer['id']);
            $stmt->bindParam(':sender_id', $seller_id);
            $stmt->bindParam(':item_id', $item_id);
            $stmt->bindParam(':type', $type);
            $stmt->bindParam(':title', $buyerTitle);
            $stmt->bindParam(':message', $buyerMsg);
            $stmt->execute();

            // Notify seller
            $stmt = $conn->prepare("INSERT INTO notifications (id, user_id, sender_id, item_id, notification_type, title, message) VALUES (:id, :user_id, :sender_id, :item_id, :type, :title, :message)");
            $stmt->bindParam(':id', $sellerNotifId);
            $stmt->bindParam(':user_id', $seller_id);
            $stmt->bindParam(':sender_id', $buyer['id']);
            $stmt->bindParam(':item_id', $item_id);
            $stmt->bindParam(':type', $type);
            $stmt->bindParam(':title', $sellerTitle);
            $stmt->bindParam(':message', $sellerMsg);
            $stmt->execute();
        } catch (Exception $e) {
            error_log('Payment notification error: ' . $e->getMessage());
        }

        // Fetch latest buyer balance and update session
        $stmt = $conn->prepare("SELECT uni_coins FROM users WHERE id = :buyer_id");
        $stmt->bindParam(':buyer_id', $buyer['id']);
        $stmt->execute();
        $newBalance = (float)$stmt->fetchColumn();

        $_SESSION['uni_coins'] = $newBalance;

        $conn->commit();
        echo json_encode(['success' => true, 'new_balance' => number_format($newBalance, 2, '.', '')]);
    } catch (Exception $e) {
        $conn->rollBack();
        throw $e;
    }

} catch (Exception $e) {
    error_log('Confirm payment error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error']);
}

