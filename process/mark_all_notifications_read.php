<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
	echo json_encode(['success' => false, 'message' => 'User not logged in']);
	exit;
}

require_once '../config/database.php';

try {
	$database = new Database();
	$conn = $database->getConnection();

	$stmt = $conn->prepare("UPDATE notifications SET is_read = TRUE WHERE user_id = :uid AND is_read = FALSE");
	$stmt->bindParam(':uid', $_SESSION['user_id']);
	$stmt->execute();

	echo json_encode(['success' => true]);
} catch (PDOException $e) {
	error_log('mark_all_notifications_read error: ' . $e->getMessage());
	echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>


