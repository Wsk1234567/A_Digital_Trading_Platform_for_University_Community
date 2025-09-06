<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'config/database.php';

// Get user's items from database with order status
$database = new Database();
$conn = $database->getConnection();

$userItems = [];
try {
    // Get all items that the current user has uploaded with their order status
    $stmt = $conn->prepare("
        SELECT i.*, u.first_name, u.last_name, u.profile_picture,
               o.id as order_id, o.order_status as order_status
        FROM items i 
        JOIN users u ON i.seller_id = u.id 
        LEFT JOIN orders o ON i.id = o.item_id AND o.order_status IN ('pending', 'confirmed')
        WHERE i.seller_id = :user_id
        ORDER BY 
            CASE 
                WHEN i.status = 'active' AND (o.order_status IS NULL OR o.order_status NOT IN ('pending', 'confirmed')) THEN 1
                WHEN o.order_status IN ('pending', 'confirmed') THEN 2
                WHEN i.status = 'sold' THEN 3
                ELSE 4
            END,
            i.created_at DESC
    ");
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    $userItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Handle error silently for now
    error_log("Error fetching user items: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UniTrade - My Items</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/sell.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="container">
        <div class="product-overview-section">
            <!-- Section Header (与index页面一致) -->
            <div class="section-header">
                <div class="flex-title">
                    <div class="title-line"></div>
                    <h1 class="section-title">
                        <i class="fas fa-shopping-bag"></i>
                        My Items
                    </h1>
                    <div class="title-line"></div>
                </div>
                <p class="section-subtitle">Manage your items for sale</p>
            </div>
            <!-- Sell Item Button 居中 -->
            <div style="text-align: center; margin-bottom: 30px;">
                <a href="add-item.php" class="add-item-btn">
                    <i class="fas fa-plus"></i>
                    Sell Item
                </a>
            </div>
            <!-- Products Grid -->
            <div class="products-grid">
                <?php if (!empty($userItems)): ?>
                    <?php foreach ($userItems as $item): ?>
                        <div class="product-item my-item <?php 
                            if ($item['order_status'] === 'pending' || $item['order_status'] === 'confirmed') {
                                echo 'pending';
                            } elseif ($item['status'] === 'sold') {
                                echo 'completed';
                            } else {
                                echo 'for_sale';
                            }
                        ?>" data-category="<?php echo htmlspecialchars($item['category']); ?>" 
                           <?php if ($item['status'] === 'active' && !$item['order_status']): ?>
                           onclick="window.location.href='edit-my-item.php?id=<?php echo $item['id']; ?>'"
                           style="cursor: pointer;"
                           <?php endif; ?>>
                            <div class="product-image">
                                <img src="<?php 
                                    if ($item['item_image'] && $item['item_image'] !== 'default-product.jpg') {
                                        echo 'uploads/item_images/' . htmlspecialchars($item['item_image']);
                                    } else {
                                        echo 'assets/images/default-product.jpg';
                                    }
                                ?>" alt="<?php echo htmlspecialchars($item['item_name']); ?>">
                                
                                <!-- Status Badge -->
                                <div class="status-badge <?php 
                                    if ($item['order_status'] === 'pending' || $item['order_status'] === 'confirmed') {
                                        echo 'pending';
                                    } elseif ($item['status'] === 'sold') {
                                        echo 'completed';
                                    } else {
                                        echo 'for_sale';
                                    }
                                ?>">
                                    <?php 
                                    if ($item['order_status'] === 'pending' || $item['order_status'] === 'confirmed') {
                                        echo '<i class="fas fa-clock"></i> Pending';
                                    } elseif ($item['status'] === 'sold') {
                                        echo '<i class="fas fa-check-circle"></i> Completed';
                                    } else {
                                        echo '<i class="fas fa-tag"></i> For Sale';
                                    }
                                    ?>
                                </div>
                            </div>
                            <div class="product-info">
                                <h3 class="product-name"><?php echo htmlspecialchars($item['item_name']); ?></h3>
                                <p class="product-description"><?php echo htmlspecialchars(substr($item['item_description'], 0, 80)) . (strlen($item['item_description']) > 80 ? '...' : ''); ?></p>
                                <div class="product-price">
                                    <i class="fas fa-coins"></i>
                                    <span><?php echo number_format($item['item_price'], 0); ?> Coins</span>
                                </div>
                                <div class="pickup-point">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span><?php echo htmlspecialchars($item['pickup_point']); ?></span>
                                </div>
                                <div class="seller-info">
                                    <img src="<?php 
                                        if ($item['profile_picture'] && $item['profile_picture'] !== 'default-avatar.png') {
                                            echo 'uploads/profile_pictures/' . htmlspecialchars($item['profile_picture']);
                                        } else {
                                            echo 'assets/images/default-avatar.png';
                                        }
                                    ?>" alt="Seller" class="seller-avatar">
                                    <span class="seller-name"><?php echo htmlspecialchars($item['first_name'] . ' ' . $item['last_name']); ?></span>
                                </div>
                                
                                <!-- Status Notes - Moved to bottom -->
                                <div class="status-notes">
                                    <?php if ($item['order_status'] === 'pending' || $item['order_status'] === 'confirmed'): ?>
                                        <span class="pending-note">
                                            <i class="fas fa-info-circle"></i> Order in progress
                                        </span>
                                    <?php elseif ($item['status'] === 'sold'): ?>
                                        <span class="completed-note">
                                            <i class="fas fa-check"></i> Transaction completed
                                        </span>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Action Buttons -->
                                <div class="item-actions">
                                    <?php if ($item['status'] === 'active' && !$item['order_status']): ?>
                                        <a href="edit-my-item.php?id=<?php echo $item['id']; ?>" class="edit-btn">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- Empty state when no items -->
                    <div class="empty-state" style="grid-column: 1 / -1;">
                        <i class="fas fa-shopping-bag"></i>
                        <h3>No Items Listed Yet</h3>
                        <p>You haven't uploaded any items for sale yet. Start selling your items to earn coins!</p>
                        <a href="add-item.php" class="btn btn-primary" style="width: auto; display: inline-flex;">
                            <i class="fas fa-plus"></i>
                            Upload Your First Item
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Update wallet amount if user is logged in
            <?php if (isset($_SESSION['uni_coins'])): ?>
            const walletAmount = document.getElementById('wallet-amount');
            if (walletAmount) {
                walletAmount.textContent = <?php echo $_SESSION['uni_coins']; ?>;
            }
            <?php endif; ?>
        });
    </script>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html> 