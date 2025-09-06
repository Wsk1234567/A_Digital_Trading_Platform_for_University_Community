<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'config/database.php';

// Get item ID from URL
$item_id = isset($_GET['id']) ? $_GET['id'] : '';

if (empty($item_id)) {
    header('Location: index.php');
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$item = null;
$seller = null;

try {
    // Get item details with seller information
    $stmt = $conn->prepare("
        SELECT i.*, u.first_name, u.last_name, u.profile_picture, u.contact_number, u.user_level
        FROM items i 
        JOIN users u ON i.seller_id = u.id 
        WHERE i.id = :item_id AND i.status = 'active'
    ");
    $stmt->bindParam(':item_id', $item_id);
    $stmt->execute();
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$item) {
        header('Location: index.php');
        exit;
    }

    // Prevent seller from viewing their own item details page for purchase flow
    if ($item['seller_id'] === $_SESSION['user_id']) {
        header('Location: index.php');
        exit;
    }
    
    // Get all images for this item
    $image_files = [];
    $upload_dir = "uploads/item_images/";
    
    // Check for multiple images (I00008_1_1753861754.jpg, I00008_2_1753861754.jpg, etc.)
    if ($item['item_image'] && $item['item_image'] !== 'default-product.jpg') {
        $base_filename = pathinfo($item['item_image'], PATHINFO_FILENAME);
        $base_parts = explode('_', $base_filename);
        
        if (count($base_parts) >= 2) {
            $item_prefix = $base_parts[0] . '_' . $base_parts[1];
            $timestamp = $base_parts[2] ?? '';
            
            // Look for all images with this prefix
            for ($i = 1; $i <= 5; $i++) {
                $pattern = $upload_dir . $item_prefix . '_' . $i . '_' . $timestamp . '.*';
                $files = glob($pattern);
                if (!empty($files)) {
                    $image_files[] = basename($files[0]);
                }
            }
        }
    }
    
    // If no multiple images found, use the main image
    if (empty($image_files)) {
        $image_files[] = $item['item_image'] ?: 'default-product.jpg';
    }
    
    // Update view count
    $stmt = $conn->prepare("UPDATE items SET views_count = views_count + 1 WHERE id = :item_id");
    $stmt->bindParam(':item_id', $item_id);
    $stmt->execute();

    // Seller ratings summary
    $avg_rating = 0;
    $rating_count = 0;
    $recent_reviews = [];

    $stmt = $conn->prepare("SELECT ROUND(AVG(rating),1) AS avg_rating, COUNT(*) AS rating_count FROM ratings WHERE seller_id = :seller_id");
    $stmt->bindParam(':seller_id', $item['seller_id']);
    $stmt->execute();
    $ratingSummary = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($ratingSummary) {
        $avg_rating = (float)($ratingSummary['avg_rating'] ?? 0);
        $rating_count = (int)($ratingSummary['rating_count'] ?? 0);
    }

    // Latest 6 reviews
    $stmt = $conn->prepare("
        SELECT r.rating, r.feedback, r.created_at, u.first_name, u.last_name, u.profile_picture
        FROM ratings r
        JOIN users u ON r.buyer_id = u.id
        WHERE r.seller_id = :seller_id
        ORDER BY r.created_at DESC
        LIMIT 6
    ");
    $stmt->bindParam(':seller_id', $item['seller_id']);
    $stmt->execute();
    $recent_reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    error_log("Error fetching item details: " . $e->getMessage());
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UniTrade - <?php echo htmlspecialchars($item['item_name']); ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/item-details.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="item-details-main-container">
        <div class="item-details-section"
             id="item-details-root"
             data-item-id="<?php echo htmlspecialchars($item['id']); ?>"
             data-seller-id="<?php echo htmlspecialchars($item['seller_id']); ?>"
             data-buyer-id="<?php echo htmlspecialchars($_SESSION['user_id']); ?>"
             data-item-price="<?php echo htmlspecialchars($item['item_price']); ?>"
             data-pickup-point="<?php echo htmlspecialchars($item['pickup_point']); ?>"
             data-images="<?php echo htmlspecialchars(json_encode($image_files), ENT_QUOTES, 'UTF-8'); ?>">
                <!-- Breadcrumb -->
                <div class="breadcrumb">
                    <a href="index.php" class="breadcrumb-link">
                        <i class="fas fa-home"></i>
                        Home
                    </a>
                    <i class="fas fa-chevron-right"></i>
                    <a href="index.php" class="breadcrumb-link">Browse Items</a>
                    <i class="fas fa-chevron-right"></i>
                    <span class="breadcrumb-current"><?php echo htmlspecialchars($item['item_name']); ?></span>
                </div>

                <div class="item-details-container">
                    <!-- Left Side - Images -->
                    <div class="item-images-section" id="item-images">
                        <div class="main-image-container">
                            <img id="main-image" src="<?php 
                                if ($image_files[0] && $image_files[0] !== 'default-product.jpg') {
                                    echo 'uploads/item_images/' . htmlspecialchars($image_files[0]);
                                } else {
                                    echo 'assets/images/default-product.jpg';
                                }
                            ?>" alt="<?php echo htmlspecialchars($item['item_name']); ?>">
                            
                            <?php if (count($image_files) > 1): ?>
                            <div class="image-navigation">
                                <button class="nav-btn prev-btn" id="image-prev">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <div class="image-counter">
                                    <span id="current-image">1</span> / <span id="total-images"><?php echo count($image_files); ?></span>
                                </div>
                                <button class="nav-btn next-btn" id="image-next">
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Right Side - Details -->
                    <div class="item-info-section">
                        <div class="item-header">
                            <h1 class="item-title"><?php echo htmlspecialchars($item['item_name']); ?></h1>
                            <div class="item-price">
                                <i class="fas fa-coins"></i>
                                <span><?php echo number_format($item['item_price'], 0); ?> Coins</span>
                            </div>
                        </div>

                        <div class="item-meta">
                            <div class="meta-item">
                                <i class="fas fa-tag"></i>
                                <span>Category: <?php echo ucfirst(htmlspecialchars($item['category'])); ?></span>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-star"></i>
                                <span>Condition: <?php echo ucfirst(str_replace('_', ' ', htmlspecialchars($item['condition_status']))); ?></span>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-eye"></i>
                                <span><?php echo $item['views_count']; ?> views</span>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-calendar"></i>
                                <span>Listed on <?php echo date('M d, Y', strtotime($item['created_at'])); ?></span>
                            </div>
                        </div>

                        <div class="item-description">
                            <h3>Description</h3>
                            <p><?php echo nl2br(htmlspecialchars($item['item_description'])); ?></p>
                        </div>

                        <div class="pickup-info">
                            <h3>Pickup Information</h3>
                            <div class="pickup-details">
                                <i class="fas fa-map-marker-alt"></i>
                                <span><?php echo htmlspecialchars($item['pickup_point']); ?></span>
                            </div>
                        </div>



                        <!-- Action Buttons -->
                        <div class="action-buttons">
                            <button class="btn btn-secondary add-to-cart-btn" id="add-to-cart-btn" 
                                    data-item-id="<?php echo htmlspecialchars($item['id']); ?>">
                                <i class="fas fa-shopping-cart"></i>
                                Add to Cart
                            </button>
                            <button class="btn btn-primary make-order-btn" id="make-order-btn">
                                <i class="fas fa-shopping-bag"></i>
                                Make Order
                            </button>
                        </div>
                        
                    </div>
                    


                    
                </div>
            </div>
        </div>
    </div>

    <!-- Separate seller info container that visually joins the details card -->
    <div class="seller-info-container">
        <div class="seller-info-block">
            <div class="seller-row-title">Seller info</div>
            <div class="seller-info-grid">
                <div class="seller-left">
                    <img class="seller-avatar-200" src="<?php
                        $pp = $item['profile_picture'] ?? 'default-avatar.png';
                        echo ($pp && $pp !== 'default-avatar.png')
                          ? 'uploads/profile_pictures/' . htmlspecialchars($pp)
                          : 'assets/images/default-avatar.png';
                    ?>" alt="Seller">
                </div>
                <div class="seller-right">
                    <div class="seller-name-big"><?php echo htmlspecialchars($item['first_name'] . ' ' . $item['last_name']); ?></div>
                    <div class="seller-rate-big">
                        <i class="fas fa-star"></i>
                        <span class="rating-number"><?php echo number_format($avg_rating, 1); ?></span>
                        <span class="rating-count">(<?php echo $rating_count; ?>)</span>
                    </div>
                </div>
            </div>
            
            <!-- Seller Reviews Section -->
            <div class="seller-reviews-section">
                <h3 class="reviews-title">Buyer Reviews</h3>
                

                <div class="reviews-container">
                    <button class="nav-btn reviews-nav-btn reviews-nav-left" id="reviews-nav-left">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    
                    <div class="reviews-gallery" id="reviews-gallery">
                        <?php if (!empty($recent_reviews)): ?>
                            <?php foreach ($recent_reviews as $review): ?>
                                <div class="review-card">
                                    <div class="review-header">
                                        <img class="reviewer-avatar" src="<?php
                                            $pp = $review['profile_picture'] ?? 'default-avatar.png';
                                            echo ($pp && $pp !== 'default-avatar.png')
                                              ? 'uploads/profile_pictures/' . htmlspecialchars($pp)
                                              : 'assets/images/default-avatar.png';
                                        ?>" alt="Reviewer">
                                        <div class="reviewer-info">
                                            <div class="reviewer-name"><?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?></div>
                                            <div class="review-rating">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'star-filled' : 'star-empty'; ?>"></i>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="review-content">
                                        <p><?php echo htmlspecialchars($review['feedback']); ?></p>
                                    </div>
                                    <div class="review-date">
                                        <?php echo date('M d, Y', strtotime($review['created_at'])); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="no-reviews">
                                <p>No reviews yet</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <button class="nav-btn reviews-nav-btn reviews-nav-right" id="reviews-nav-right">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Loading Overlay -->
    <div id="loading-overlay" class="loading-overlay" style="display: none;">
        <div class="loading-content">
            <div class="loading-spinner">
                <div class="spinner-ring"></div>
                <div class="spinner-ring"></div>
                <div class="spinner-ring"></div>
            </div>
            <h2>Creating Your Order...</h2>
            <p>Please wait while we process your order</p>
        </div>
    </div>

    <!-- Success Message -->
    <div id="success-message" class="success-message" style="display: none;">
        <div class="success-content">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h2>Order Created Successfully!</h2>
            <p>Your order has been created. Please contact the seller to arrange pickup.</p>
            <div class="success-actions">
                <button class="btn btn-primary" id="contact-seller-btn">
                    <i class="fas fa-comments"></i>
                    Contact Seller
                </button>
                <button class="btn btn-secondary" id="close-success-btn">
                    <i class="fas fa-times"></i>
                    Close
                </button>
            </div>
        </div>
    </div>

    <script src="assets/js/item-details.js"></script>
    <script src="assets/js/item-details-reviews.js"></script>
    <script src="assets/js/item-details-cart.js"></script>
</body>
</html> 