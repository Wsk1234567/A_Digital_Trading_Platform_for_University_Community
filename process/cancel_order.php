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

	$item_id = $_POST['item_id'] ?? '';
	$other_user_id = $_POST['other_user_id'] ?? '';

	if ($item_id === '' || $other_user_id === '') {
		echo json_encode(['success' => false, 'message' => 'Missing required fields']);
		exit;
	}

	// Fetch item to know seller
	$stmt = $conn->prepare("SELECT seller_id FROM items WHERE id = :item_id");
	$stmt->bindParam(':item_id', $item_id);
	$stmt->execute();
	$item = $stmt->fetch(PDO::FETCH_ASSOC);

	if (!$item) {
		echo json_encode(['success' => false, 'message' => 'Item not found']);
		exit;
	}

	$buyer_id = $_SESSION['user_id'];
	$seller_id = $other_user_id;

	// Only buyer can cancel
	if ($buyer_id === $item['seller_id']) {
		echo json_encode(['success' => false, 'message' => 'Sellers cannot cancel orders']);
		exit;
	}

	$conn->beginTransaction();

	// Delete active order rows for this triplet
	$stmt = $conn->prepare("\n\t\tDELETE FROM orders\n\t\tWHERE buyer_id = :buyer_id AND seller_id = :seller_id AND item_id = :item_id\n\t\tAND order_status IN ('pending','confirmed')\n\t");
	$stmt->bindParam(':buyer_id', $buyer_id);
	$stmt->bindParam(':seller_id', $seller_id);
	$stmt->bindParam(':item_id', $item_id);
	$stmt->execute();

	// Delete chat history between these two users for this item
	$stmt = $conn->prepare("\n\t\tDELETE FROM chat_messages\n\t\tWHERE item_id = :item_id AND ((sender_id = :buyer_id AND receiver_id = :seller_id) OR (sender_id = :seller_id AND receiver_id = :buyer_id))\n\t");
	$stmt->bindParam(':item_id', $item_id);
	$stmt->bindParam(':buyer_id', $buyer_id);
	$stmt->bindParam(':seller_id', $seller_id);
	$stmt->execute();

	$conn->commit();

	echo json_encode([
		'success' => true,
		'message' => 'Order cancelled and chat history removed',
		'redirect_url' => 'index.php'
	]);

} catch (Exception $e) {
	if (isset($conn) && $conn->inTransaction()) {
		$conn->rollBack();
	}
	error_log('Cancel order error: ' . $e->getMessage());
	echo json_encode(['success' => false, 'message' => 'Server error']);
}
?>

