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

// Get cart items for current user
$cart_items = [];
try {
    $stmt = $conn->prepare("
        SELECT c.id as cart_id, c.item_id, c.added_at, 
               i.item_name, i.item_price, i.item_image, i.status,
               u.first_name, u.last_name
        FROM cart c
        JOIN items i ON c.item_id = i.id
        JOIN users u ON i.seller_id = u.id
        WHERE c.user_id = :user_id
        ORDER BY c.added_at DESC
    ");
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    error_log("Error fetching cart items: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UniTrade - Shopping Cart</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/cart.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="cart-main-container">
        <div class="cart-section">
            <div class="cart-header">
                <div class="cart-header-top">
                    <a href="index.php" class="btn btn-continue-shopping">
                        <i class="fas fa-arrow-left"></i>
                        Continue Shopping
                    </a>
                </div>
                <div class="flex-title">
                    <div class="title-line"></div>
                    <h1 class="section-title">
                        <i class="fas fa-shopping-cart"></i>
                        Shopping Cart
                    </h1>
                    <div class="title-line"></div>
                </div>
                <p class="cart-subtitle">Items you're interested in</p>
            </div>

            <?php if (empty($cart_items)): ?>
                <div class="empty-cart">
                    <div class="empty-cart-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <h2>Your cart is empty</h2>
                    <p>Start shopping to add items to your cart!</p>
                    <a href="index.php" class="btn btn-primary">
                        <i class="fas fa-shopping-bag"></i>
                        Browse Items
                    </a>
                </div>
            <?php else: ?>
                <div class="cart-items-container">
                    <?php foreach ($cart_items as $item): ?>
                        <div class="cart-item" data-item-id="<?php echo htmlspecialchars($item['item_id']); ?>">
                            <div class="cart-item-image">
                                <img src="<?php 
                                    if ($item['item_image'] && $item['item_image'] !== 'default-product.jpg') {
                                        echo 'uploads/item_images/' . htmlspecialchars($item['item_image']);
                                    } else {
                                        echo 'assets/images/default-product.jpg';
                                    }
                                ?>" alt="<?php echo htmlspecialchars($item['item_name']); ?>">
                            </div>
                            
                            <div class="cart-item-details">
                                <h3 class="cart-item-title">
                                    <a href="item-details.php?id=<?php echo htmlspecialchars($item['item_id']); ?>" 
                                       class="cart-item-link">
                                        <?php echo htmlspecialchars($item['item_name']); ?>
                                    </a>
                                </h3>
                                
                                <div class="cart-item-seller">
                                    <i class="fas fa-user"></i>
                                    <span>Seller: <?php echo htmlspecialchars($item['first_name'] . ' ' . $item['last_name']); ?></span>
                                </div>
                                
                                <div class="cart-item-price">
                                    <i class="fas fa-coins"></i>
                                    <span><?php echo number_format($item['item_price'], 2); ?> coins</span>
                                </div>
                                
                                <div class="cart-item-date">
                                    <i class="fas fa-calendar"></i>
                                    <span>Added on <?php echo date('M d, Y', strtotime($item['added_at'])); ?></span>
                                </div>
                            </div>
                            
                            <div class="cart-item-actions">
                                <button class="btn btn-primary view-item-btn" 
                                        onclick="viewItem('<?php echo htmlspecialchars($item['item_id']); ?>')">
                                    <i class="fas fa-eye"></i>
                                    View Item
                                </button>
                                
                                <button class="btn btn-danger remove-item-btn" 
                                        onclick="removeFromCart('<?php echo htmlspecialchars($item['cart_id']); ?>', '<?php echo htmlspecialchars($item['item_id']); ?>')">
                                    <i class="fas fa-trash"></i>
                                    Remove
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="cart-summary">
                    <div class="cart-total">
                        <span>Total Items: <?php echo count($cart_items); ?></span>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Item Not Found Modal -->
    <div id="item-not-found-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-exclamation-triangle"></i> Item Not Found</h3>
            </div>
            <div class="modal-body">
                <p>This item is no longer available and has been removed from your cart.</p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-primary" onclick="closeModal()">OK</button>
            </div>
        </div>
    </div>

    <script src="assets/js/cart.js"></script>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>
