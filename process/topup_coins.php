<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
	echo json_encode(['success' => false, 'message' => 'Not authenticated']);
	exit;
}

$allowedPackages = [50 => 0.10, 100 => 0.08, 200 => 0.06];

$package = isset($_POST['package']) ? intval($_POST['package']) : 0;
if (!array_key_exists($package, $allowedPackages)) {
	echo json_encode(['success' => false, 'message' => 'Invalid package']);
	exit;
}

$feeRate = $allowedPackages[$package];
// User receives exactly selected coins; fee only affects RM payment, not coins
$coinsToAdd = $package;

require_once __DIR__ . '/../config/database.php';

try {
	$db = new Database();
	$conn = $db->getConnection();
	$conn->beginTransaction();

	// Update user balance
	$update = $conn->prepare('UPDATE users SET uni_coins = uni_coins + ? WHERE id = ?');
	$update->execute([ $coinsToAdd, $_SESSION['user_id'] ]);

	// Fetch new balance
	$select = $conn->prepare('SELECT uni_coins FROM users WHERE id = ?');
	$select->execute([ $_SESSION['user_id'] ]);
	$newBalance = $select->fetchColumn();

	$conn->commit();

	// Update session
	$_SESSION['uni_coins'] = $newBalance;

	echo json_encode([
		'success' => true,
		'new_balance' => number_format((float)$newBalance, 2, '.', '')
	]);
} catch (Exception $e) {
	if (isset($conn) && $conn->inTransaction()) {
		$conn->rollBack();
	}
	echo json_encode(['success' => false, 'message' => 'Server error']);
}
?>

