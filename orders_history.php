<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'config/database.php';

$database = new Database();
$conn = $database->getConnection();

$buyer_orders = [];
$seller_orders = [];

try {
    // Get buyer orders (orders where current user is the buyer)
    $stmt = $conn->prepare("
        SELECT o.*, i.item_name, i.item_image, i.item_price, i.pickup_point,
               u.first_name, u.last_name, u.profile_picture
        FROM orders o
        JOIN items i ON o.item_id = i.id
        JOIN users u ON o.seller_id = u.id
        WHERE o.buyer_id = :user_id AND o.order_status <> 'cancelled'
        ORDER BY o.created_at DESC
    ");
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    $buyer_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get seller orders (orders where current user is the seller)
    $stmt = $conn->prepare("
        SELECT o.*, i.item_name, i.item_image, i.item_price, i.pickup_point,
               u.first_name, u.last_name, u.profile_picture
        FROM orders o
        JOIN items i ON o.item_id = i.id
        JOIN users u ON o.buyer_id = u.id
        WHERE o.seller_id = :user_id AND o.order_status <> 'cancelled'
        ORDER BY o.created_at DESC
    ");
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    $seller_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    error_log("Error fetching orders: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UniTrade - Orders History</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/orders-history.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container">
        <div class="orders-section">
            <div class="flex-title">
                <div class="title-line"></div>
                <h1 class="section-title">
                    <i class="fas fa-shopping-bag"></i>
                    Orders History
                </h1>
                <div class="title-line"></div>
            </div>
            <p>Track your orders as a buyer and seller</p>
            
            <!-- Session Tabs -->
            <div class="session-tabs">
                <button class="tab-btn active" data-tab="buyer">
                    <i class="fas fa-shopping-cart"></i>
                    Buyer Orders
                    <span class="order-count"><?php echo count($buyer_orders); ?></span>
                </button>
                <button class="tab-btn" data-tab="seller">
                    <i class="fas fa-store"></i>
                    Seller Orders
                    <span class="order-count"><?php echo count($seller_orders); ?></span>
                </button>
            </div>
            
            <!-- Buyer Orders Tab -->
            <div class="tab-content active" id="buyer-tab">
                <h2><i class="fas fa-shopping-cart"></i> My Purchases</h2>
                
                <?php if (empty($buyer_orders)): ?>
                    <div class="no-orders">
                        <i class="fas fa-shopping-bag"></i>
                        <h3>No orders yet</h3>
                        <p>Start shopping to see your orders here!</p>
                        <a href="index.php" class="btn btn-primary">Browse Items</a>
                    </div>
                <?php else: ?>
                    <div class="orders-grid">
                        <?php foreach ($buyer_orders as $order): ?>
                            <div class="order-card">
                                <div class="order-image">
                                    <img src="<?php 
                                        if ($order['item_image'] && $order['item_image'] !== 'default-product.jpg') {
                                            echo 'uploads/item_images/' . htmlspecialchars($order['item_image']);
                                        } else {
                                            echo 'assets/images/default-product.jpg';
                                        }
                                    ?>" alt="<?php echo htmlspecialchars($order['item_name']); ?>">
                                </div>
                                <div class="order-info">
                                    <h4><?php echo htmlspecialchars($order['item_name']); ?></h4>
                                    <div class="order-price">
                                        <i class="fas fa-coins"></i>
                                        <span><?php echo number_format($order['order_amount'], 0); ?> Coins</span>
                                    </div>
                                    <div class="order-status <?php echo $order['order_status']; ?>">
                                        <i class="fas fa-circle"></i>
                                        <span><?php echo ucfirst($order['order_status']); ?></span>
                                    </div>
                                    <div class="order-meta">
                                        <p><i class="fas fa-user"></i> Seller: <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></p>
                                        <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($order['pickup_point']); ?></p>
                                        <p><i class="fas fa-calendar"></i> <?php echo date('M d, Y', strtotime($order['created_at'])); ?></p>
                                    </div>
                                </div>
                                <?php if ($order['order_status'] !== 'completed'): ?>
                                <div class="order-actions">
                                    <a href="chat.php?item_id=<?php echo htmlspecialchars($order['item_id']); ?>&other_user_id=<?php echo htmlspecialchars($order['seller_id']); ?>" class="btn btn-primary">
                                        <i class="fas fa-comments"></i>
                                        Contact Seller
                                    </a>
                                </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Seller Orders Tab -->
            <div class="tab-content" id="seller-tab">
                <h2><i class="fas fa-store"></i> My Sales</h2>
                
                <?php if (empty($seller_orders)): ?>
                    <div class="no-orders">
                        <i class="fas fa-store"></i>
                        <h3>No sales yet</h3>
                        <p>Start selling to see your orders here!</p>
                        <a href="sell.php" class="btn btn-primary">Sell Item</a>
                    </div>
                <?php else: ?>
                    <div class="orders-grid">
                        <?php foreach ($seller_orders as $order): ?>
                            <div class="order-card">
                                <div class="order-image">
                                    <img src="<?php 
                                        if ($order['item_image'] && $order['item_image'] !== 'default-product.jpg') {
                                            echo 'uploads/item_images/' . htmlspecialchars($order['item_image']);
                                        } else {
                                            echo 'assets/images/default-product.jpg';
                                        }
                                    ?>" alt="<?php echo htmlspecialchars($order['item_name']); ?>">
                                </div>
                                <div class="order-info">
                                    <h4><?php echo htmlspecialchars($order['item_name']); ?></h4>
                                    <div class="order-price">
                                        <i class="fas fa-coins"></i>
                                        <span><?php echo number_format($order['order_amount'], 0); ?> Coins</span>
                                    </div>
                                    <div class="order-status <?php echo $order['order_status']; ?>">
                                        <i class="fas fa-circle"></i>
                                        <span><?php echo ucfirst($order['order_status']); ?></span>
                                    </div>
                                    <div class="order-meta">
                                        <p><i class="fas fa-user"></i> Buyer: <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></p>
                                        <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($order['pickup_point']); ?></p>
                                        <p><i class="fas fa-calendar"></i> <?php echo date('M d, Y', strtotime($order['created_at'])); ?></p>
                                    </div>
                                </div>
                                <?php if ($order['order_status'] !== 'completed'): ?>
                                <div class="order-actions">
                                    <a href="chat.php?item_id=<?php echo htmlspecialchars($order['item_id']); ?>&other_user_id=<?php echo htmlspecialchars($order['buyer_id']); ?>" class="btn btn-primary">
                                        <i class="fas fa-comments"></i>
                                        Contact Buyer
                                    </a>
                                </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="assets/js/orders-history.js"></script>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html> 