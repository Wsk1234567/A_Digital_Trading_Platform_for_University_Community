<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit();
}

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
$payment_method = $input['payment_method'] ?? '';
$account_details = $input['account_details'] ?? '';

// Validation
if (empty($payment_method) || empty($account_details)) {
    echo json_encode(['success' => false, 'message' => 'Payment method and account details are required']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Check if user has sold items (can request redeem)
require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

$stmt = $db->prepare("SELECT COUNT(*) as sold_count FROM items WHERE seller_id = ? AND status = 'sold'");
$stmt->execute([$user_id]);
$sold_result = $stmt->fetch(PDO::FETCH_ASSOC);

if ($sold_result['sold_count'] == 0) {
    echo json_encode(['success' => false, 'message' => 'You need to have sold items to request redeem']);
    exit();
}

// Use seller_wallet as the redeemable balance
$stmt = $db->prepare("SELECT seller_wallet FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$seller_wallet = (float)$stmt->fetchColumn();

// Coins are integers; normalize
$redeem_amount = (int)floor($seller_wallet);

if ($redeem_amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'No earnings available for redeem']);
    exit();
}

// Check if there's already a pending redeem request
$stmt = $db->prepare("SELECT id FROM redeem_requests WHERE seller_id = ? AND status = 'pending'");
$stmt->execute([$user_id]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'You already have a pending redeem request']);
    exit();
}

// Create redeem request (status = 'pending', waiting for admin approval)
$stmt = $db->prepare("INSERT INTO redeem_requests (seller_id, amount, payment_method, account_details, status, created_at) 
                     VALUES (?, ?, ?, ?, 'pending', NOW())");

if ($stmt->execute([$user_id, $redeem_amount, $payment_method, $account_details])) {
    echo json_encode([
        'success' => true, 
        'message' => 'Redeem request submitted successfully. Waiting for admin approval.',
        'amount' => $redeem_amount
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to submit redeem request']);
}
?>
