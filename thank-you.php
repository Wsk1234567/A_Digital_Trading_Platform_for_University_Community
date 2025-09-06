<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
require_once 'config/database.php';

$order_id = $_GET['order_id'] ?? '';
$seller_id = $_GET['seller_id'] ?? '';
if ($order_id === '' || $seller_id === '') { header('Location: index.php'); exit; }

$database = new Database();
$conn = $database->getConnection();

try {
    // Basic guard: ensure order belongs to current user and get item_id
    $stmt = $conn->prepare("SELECT id, item_id FROM orders WHERE id = :order_id AND buyer_id = :buyer_id LIMIT 1");
    $stmt->bindParam(':order_id', $order_id);
    $stmt->bindParam(':buyer_id', $_SESSION['user_id']);
    $stmt->execute();
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$order) { header('Location: index.php'); exit; }
    $item_id = $order['item_id'];
} catch (PDOException $e) { header('Location: index.php'); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thank You - UniTrade</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/thank-you.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="ty-container" data-order-id="<?php echo htmlspecialchars($order_id); ?>" data-seller-id="<?php echo htmlspecialchars($seller_id); ?>" data-item-id="<?php echo htmlspecialchars($item_id); ?>">
        <div class="ty-card">
            <div class="ty-header">
                <i class="fas fa-check-circle"></i>
                <h1>Thank You!</h1>
                <p>Your payment has been completed successfully.</p>
            </div>

            <div class="rating-section">
                <h3>Rate the seller</h3>
                <div class="stars" id="stars">
                    <i class="far fa-star" data-value="1"></i>
                    <i class="far fa-star" data-value="2"></i>
                    <i class="far fa-star" data-value="3"></i>
                    <i class="far fa-star" data-value="4"></i>
                    <i class="far fa-star" data-value="5"></i>
                </div>
                <textarea id="feedback" rows="4" placeholder="Leave feedback (optional)"></textarea>
                <div class="ty-actions">
                    <a class="btn btn-secondary" href="orders_history.php">Go to Orders</a>
                    <button class="btn btn-primary" id="submit-rating">Submit</button>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/thank-you.js"></script>
</body>
</html>
