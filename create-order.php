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

// Get current user info
$stmt = $conn->prepare("SELECT * FROM users WHERE id = :user_id");
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$current_user = $stmt->fetch(PDO::FETCH_ASSOC);

// Get available items for purchase
$stmt = $conn->prepare("
    SELECT i.*, u.first_name, u.last_name 
    FROM items i 
    JOIN users u ON i.seller_id = u.id 
    WHERE i.status = 'active' AND i.seller_id != :user_id
    LIMIT 10
");
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UniTrade - Create Order</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container">
        <div class="order-section">
            <h1>Create Order</h1>
            <p>Select an item to purchase and create an order notification for the seller.</p>
            
            <div class="items-grid">
                <?php foreach ($items as $item): ?>
                    <div class="item-card">
                        <div class="item-image">
                            <img src="<?php 
                                if ($item['item_image'] && $item['item_image'] !== 'default-product.jpg') {
                                    echo 'uploads/item_images/' . htmlspecialchars($item['item_image']);
                                } else {
                                    echo 'assets/images/default-product.jpg';
                                }
                            ?>" alt="<?php echo htmlspecialchars($item['item_name']); ?>">
                        </div>
                        <div class="item-info">
                            <h3><?php echo htmlspecialchars($item['item_name']); ?></h3>
                            <p class="item-description"><?php echo htmlspecialchars($item['item_description']); ?></p>
                            <div class="item-price">
                                <i class="fas fa-coins"></i>
                                <span><?php echo number_format($item['item_price'], 0); ?> Coins</span>
                            </div>
                            <div class="seller-info">
                                <i class="fas fa-user"></i>
                                <span><?php echo htmlspecialchars($item['first_name'] . ' ' . $item['last_name']); ?></span>
                            </div>
                            <div class="pickup-point">
                                <i class="fas fa-map-marker-alt"></i>
                                <span><?php echo htmlspecialchars($item['pickup_point']); ?></span>
                            </div>
                            <button class="btn btn-primary" onclick="createOrder('<?php echo $item['seller_id']; ?>', '<?php echo $item['id']; ?>', '<?php echo htmlspecialchars($item['item_name']); ?>', <?php echo $item['item_price']; ?>)">
                                <i class="fas fa-shopping-cart"></i>
                                Create Order
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <?php if (empty($items)): ?>
                <div class="no-items">
                    <p>No items available for purchase.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <style>
        .order-section {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin: 20px 0;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }
        
        .items-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        
        .item-card {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 20px;
            border: 2px solid #e0e0e0;
            transition: all 0.3s ease;
        }
        
        .item-card:hover {
            border-color: #ff6b35;
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(255, 107, 53, 0.2);
        }
        
        .item-image {
            width: 100%;
            height: 200px;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 15px;
        }
        
        .item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .item-info h3 {
            margin-bottom: 10px;
            color: #333;
            font-size: 18px;
        }
        
        .item-description {
            color: #666;
            margin-bottom: 15px;
            line-height: 1.4;
        }
        
        .item-price {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #ff6b35;
            font-weight: bold;
            font-size: 16px;
            margin-bottom: 10px;
        }
        
        .seller-info, .pickup-point {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #666;
            font-size: 14px;
            margin-bottom: 8px;
        }
        
        .btn {
            width: 100%;
            margin-top: 15px;
            padding: 12px;
            font-size: 14px;
        }
        
        .no-items {
            text-align: center;
            padding: 50px;
            color: #666;
        }
    </style>
    
    <script>
        async function createOrder(sellerId, itemId, itemName, itemPrice) {
            try {
                // Create order in database
                const orderData = new FormData();
                orderData.append('buyer_id', '<?php echo $_SESSION['user_id']; ?>');
                orderData.append('seller_id', sellerId);
                orderData.append('item_id', itemId);
                orderData.append('order_amount', itemPrice);
                orderData.append('pickup_location', 'Main Library Entrance');
                orderData.append('notes', 'Order created via test page');
                
                const orderResponse = await fetch('process/create_order.php', {
                    method: 'POST',
                    body: orderData
                });
                
                const orderResult = await orderResponse.json();
                
                if (orderResult.success) {
                    // Create notification for seller
                    const notificationData = new FormData();
                    notificationData.append('receiver_id', sellerId);
                    notificationData.append('item_id', itemId);
                    notificationData.append('notification_type', 'new_order');
                    notificationData.append('title', 'New Order');
                    notificationData.append('message', `<?php echo htmlspecialchars($current_user['first_name']); ?> placed an order for ${itemName}`);
                    
                    const notificationResponse = await fetch('process/create_notification.php', {
                        method: 'POST',
                        body: notificationData
                    });
                    
                    const notificationResult = await notificationResponse.json();
                    
                    if (notificationResult.success) {
                        alert('Order created successfully! The seller has been notified.');
                    } else {
                        alert('Order created but notification failed: ' + notificationResult.message);
                    }
                } else {
                    alert('Failed to create order: ' + orderResult.message);
                }
            } catch (error) {
                console.error('Error creating order:', error);
                alert('Error creating order. Please try again.');
            }
        }
    </script>
</body>
</html> 