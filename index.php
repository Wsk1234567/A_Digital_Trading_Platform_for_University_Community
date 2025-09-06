<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'config/database.php';

// Get items from database
$database = new Database();
$conn = $database->getConnection();

$items = [];
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';

try {
    if (!empty($searchQuery)) {
        // Search query
        $stmt = $conn->prepare("
            SELECT i.*, u.first_name, u.last_name, u.profile_picture 
            FROM items i 
            JOIN users u ON i.seller_id = u.id 
            WHERE i.status = 'active' AND i.seller_id <> :current_user
            AND NOT EXISTS (
                SELECT 1 FROM orders o 
                WHERE o.item_id = i.id 
                AND o.order_status IN ('pending', 'confirmed')
            )
            AND (
                i.item_name LIKE :search 
                OR i.item_description LIKE :search 
                OR i.category LIKE :search
                OR u.first_name LIKE :search 
                OR u.last_name LIKE :search
            )
            ORDER BY i.created_at DESC
        ");
        $searchTerm = '%' . $searchQuery . '%';
        $stmt->bindParam(':current_user', $_SESSION['user_id']);
        $stmt->bindParam(':search', $searchTerm);
    } else {
        // No search query - get all items
        $stmt = $conn->prepare("
            SELECT i.*, u.first_name, u.last_name, u.profile_picture 
            FROM items i 
            JOIN users u ON i.seller_id = u.id 
            WHERE i.status = 'active' AND i.seller_id <> :current_user
            AND NOT EXISTS (
                SELECT 1 FROM orders o 
                WHERE o.item_id = i.id 
                AND o.order_status IN ('pending', 'confirmed')
            )
            ORDER BY i.created_at DESC
        ");
        $stmt->bindParam(':current_user', $_SESSION['user_id']);
    }
    $stmt->execute();
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Handle error silently for now
    error_log("Error fetching items: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UniTrade - University Trading Platform</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="container">
        <!-- Product Overview Section -->
        <div class="product-overview-section">
            <div class="section-header">
                <div class="flex-title">
                    <div class="title-line"></div>
                    <h1 class="section-title">
                        <i class="fas fa-shopping-bag"></i>
                        <?php if (!empty($searchQuery)): ?>
                            Search Results for "<?php echo htmlspecialchars($searchQuery); ?>"
                        <?php else: ?>
                            Browse Products
                        <?php endif; ?>
                    </h1>
                    <div class="title-line"></div>
                </div>
                <p class="section-subtitle">
                    <?php if (!empty($searchQuery)): ?>
                        Found <?php echo count($items); ?> item(s) matching your search
                    <?php else: ?>
                        Discover amazing items from your university community
                    <?php endif; ?>
                </p>
            </div>

            <!-- Category Filter Row -->
            <div class="category-filter-container">
                <div class="category-filters">
                    <button class="category-btn active" data-category="all">
                        <i class="fas fa-th-large"></i>
                        All Items
                    </button>
                    <button class="category-btn" data-category="electronics">
                        <i class="fas fa-laptop"></i>
                        Electronics
                    </button>
                    <button class="category-btn" data-category="books">
                        <i class="fas fa-book"></i>
                        Books
                    </button>
                    <button class="category-btn" data-category="clothing">
                        <i class="fas fa-tshirt"></i>
                        Clothing
                    </button>
                    <button class="category-btn" data-category="food">
                        <i class="fas fa-utensils"></i>
                        Food & Drinks
                    </button>
                    <button class="category-btn" data-category="sports">
                        <i class="fas fa-dumbbell"></i>
                        Sports
                    </button>
                    <button class="category-btn" data-category="furniture">
                        <i class="fas fa-couch"></i>
                        Furniture
                    </button>
                    <button class="category-btn" data-category="others">
                        <i class="fas fa-ellipsis-h"></i>
                        Others
                    </button>
                </div>
            </div>

            <!-- Products Grid -->
            <div class="products-grid">
                <?php if (!empty($items)): ?>
                    <?php foreach ($items as $item): ?>
                        <div class="product-item" data-category="<?php echo htmlspecialchars($item['category']); ?>">
                            <a href="item-details.php?id=<?php echo htmlspecialchars($item['id']); ?>" class="product-link">
                                <div class="product-image">
                                    <img src="<?php 
                                        if ($item['item_image'] && $item['item_image'] !== 'default-product.jpg') {
                                            echo 'uploads/item_images/' . htmlspecialchars($item['item_image']);
                                        } else {
                                            echo 'assets/images/default-product.jpg';
                                        }
                                    ?>" alt="<?php echo htmlspecialchars($item['item_name']); ?>">
                                </div>
                                <div class="product-info">
                                    <h3 class="product-name"><?php echo htmlspecialchars($item['item_name']); ?></h3>
                                    <p class="product-description"><?php echo htmlspecialchars($item['item_description']); ?></p>
                                    <div class="product-price">
                                        <i class="fas fa-coins"></i>
                                        <span><?php echo intval($item['item_price']); ?> Coins</span>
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
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <?php if (!empty($searchQuery)): ?>
                        <div class="no-results">
                            <i class="fas fa-search" style="font-size: 48px; color: #ccc; margin-bottom: 20px;"></i>
                            <h3>No items found</h3>
                            <p>No items match your search for "<?php echo htmlspecialchars($searchQuery); ?>"</p>
                            <p>Try different keywords or browse all items</p>
                            <a href="index.php" class="btn btn-primary">Browse All Items</a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>

    <script>
        // Category filter functionality
        document.addEventListener('DOMContentLoaded', function() {
            const categoryBtns = document.querySelectorAll('.category-btn');
            const productItems = document.querySelectorAll('.product-item');

            categoryBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    // Remove active class from all buttons
                    categoryBtns.forEach(b => b.classList.remove('active'));
                    // Add active class to clicked button
                    this.classList.add('active');

                    const selectedCategory = this.getAttribute('data-category');

                    // Show/hide products based on category
                    productItems.forEach(item => {
                        if (selectedCategory === 'all' || item.getAttribute('data-category') === selectedCategory) {
                            item.style.display = 'block';
                        } else {
                            item.style.display = 'none';
                        }
                    });
                });
            });

            // Update wallet amount if user is logged in
            <?php if (isset($_SESSION['uni_coins'])): ?>
            const walletAmount = document.getElementById('wallet-amount');
            if (walletAmount) {
                walletAmount.textContent = <?php echo $_SESSION['uni_coins']; ?>;
            }
            <?php endif; ?>
        });
    </script>
</body>
</html> 