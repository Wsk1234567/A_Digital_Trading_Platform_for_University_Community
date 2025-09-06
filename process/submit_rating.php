<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) { echo json_encode(['success' => false, 'message' => 'Not logged in']); exit; }
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['success' => false, 'message' => 'Method not allowed']); exit; }

try {
    $database = new Database();
    $conn = $database->getConnection();

    $order_id = $_POST['order_id'] ?? '';
    $seller_id = $_POST['seller_id'] ?? '';
    $item_id = $_POST['item_id'] ?? '';
    $rating = (int)($_POST['rating'] ?? 0);
    $feedback = trim($_POST['feedback'] ?? '');

    if ($order_id === '' || $seller_id === '' || $item_id === '' || $rating < 1 || $rating > 5) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        exit;
    }

    // Ensure order belongs to current user
    $stmt = $conn->prepare("SELECT id FROM orders WHERE id = :order_id AND buyer_id = :buyer_id LIMIT 1");
    $stmt->bindParam(':order_id', $order_id);
    $stmt->bindParam(':buyer_id', $_SESSION['user_id']);
    $stmt->execute();
    if (!$stmt->fetch(PDO::FETCH_ASSOC)) { echo json_encode(['success' => false, 'message' => 'Order not found']); exit; }

    // Prevent duplicate rating for the same order by the same buyer
    $check = $conn->prepare("SELECT rating_id FROM ratings WHERE order_id = :order_id AND buyer_id = :buyer_id LIMIT 1");
    $check->bindParam(':order_id', $order_id);
    $check->bindParam(':buyer_id', $_SESSION['user_id']);
    $check->execute();
    if ($check->fetch(PDO::FETCH_ASSOC)) { echo json_encode(['success' => false, 'message' => 'You have already rated this order']); exit; }

    // Insert rating with ID generated in PHP (avoid dependency on MySQL function)
    $conn->beginTransaction();
    $nextStmt = $conn->query("SELECT COALESCE(MAX(CAST(SUBSTRING(rating_id, 4) AS UNSIGNED)), 0) + 1 AS next_id FROM ratings FOR UPDATE");
    $nextId = (int)$nextStmt->fetchColumn();
    $rating_id = 'RAT' . str_pad((string)$nextId, 5, '0', STR_PAD_LEFT);

    $stmt = $conn->prepare("INSERT INTO ratings (rating_id, order_id, buyer_id, item_id, seller_id, rating, feedback) VALUES (:rating_id, :order_id, :buyer_id, :item_id, :seller_id, :rating, :feedback)");
    $stmt->bindParam(':rating_id', $rating_id);
    $stmt->bindParam(':order_id', $order_id);
    $stmt->bindParam(':buyer_id', $_SESSION['user_id']);
    $stmt->bindParam(':item_id', $item_id);
    $stmt->bindParam(':seller_id', $seller_id);
    $stmt->bindParam(':rating', $rating);
    $stmt->bindParam(':feedback', $feedback);
    $stmt->execute();

    $conn->commit();

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    if (isset($conn) && $conn instanceof PDO && $conn->inTransaction()) { $conn->rollBack(); }
    error_log('Submit rating error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error']);
}

