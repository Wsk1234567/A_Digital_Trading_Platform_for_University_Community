<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Include database connection
require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get user information
$user_id = $_SESSION['user_id'];
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Get user's rating and reviews (check if they have sold items)
$seller_rating = 0;
$seller_reviews = [];
$has_sold_items = false;

// Check if user has sold any items
$stmt = $db->prepare("SELECT COUNT(*) as sold_count FROM items WHERE seller_id = ? AND status = 'sold'");
$stmt->execute([$user_id]);
$sold_result = $stmt->fetch(PDO::FETCH_ASSOC);
$has_sold_items = $sold_result['sold_count'] > 0;

if ($has_sold_items) {
    $stmt = $db->prepare("SELECT AVG(rating) as avg_rating FROM ratings WHERE seller_id = ?");
    $stmt->execute([$user_id]);
    $rating_result = $stmt->fetch(PDO::FETCH_ASSOC);
    $seller_rating = $rating_result['avg_rating'] ? round($rating_result['avg_rating'], 1) : 0;
    
    $stmt = $db->prepare("SELECT r.*, u.first_name, u.last_name FROM ratings r 
                         JOIN users u ON r.buyer_id = u.id 
                         WHERE r.seller_id = ? ORDER BY r.created_at DESC LIMIT 5");
    $stmt->execute([$user_id]);
    $seller_reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get seller earnings (money from sales)
$seller_earnings = 0;
if ($has_sold_items) {
    $stmt = $db->prepare("SELECT SUM(total_amount) as total_earnings FROM orders 
                         WHERE seller_id = ? AND status = 'completed'");
    $stmt->execute([$user_id]);
    $earnings_result = $stmt->fetch(PDO::FETCH_ASSOC);
    $seller_earnings = $earnings_result['total_earnings'] ? $earnings_result['total_earnings'] : 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - UniTrade</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/profile.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="profile-container">
        <div class="profile-header">
            <div class="profile-avatar-section">
                <div class="avatar-container">
                    <img src="<?php 
                        if (isset($_SESSION['profile_picture'])) {
                            if ($_SESSION['profile_picture'] === 'default-avatar.png') {
                                echo 'assets/images/default-avatar.png';
                            } else {
                                echo 'uploads/profile_pictures/' . $_SESSION['profile_picture'];
                            }
                        } else {
                            echo 'assets/images/default-avatar.png';
                        }
                    ?>" alt="Profile Picture" class="profile-avatar" id="profile-avatar">
                    <div class="avatar-overlay">
                        <i class="fas fa-camera"></i>
                        <span>Change Photo</span>
                    </div>
                </div>
                <input type="file" id="avatar-input" accept="image/*" style="display: none;">
            </div>
            
            <div class="profile-info">
                <h1 class="profile-name"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h1>
                <p class="profile-role"><?php echo $has_sold_items ? 'Seller & Buyer' : 'Buyer'; ?></p>
            </div>
            
            <div class="profile-actions">
                <a href="logout.php" class="btn btn-logout">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </div>
        </div>

        <div class="profile-content">
            <!-- Profile Information Section -->
            <div class="profile-section">
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-user"></i>
                        Personal Information
                    </h2>
                    <a href="edit-profile.php" class="btn btn-primary edit-btn">
                        <i class="fas fa-edit"></i>
                        Edit Profile
                    </a>
                </div>
                
                <?php if (isset($_GET['success'])): ?>
                    <div class="success-message">
                        <i class="fas fa-check-circle"></i>
                        Profile updated successfully!
                    </div>
                <?php endif; ?>
                
                <div class="info-grid">
                    <div class="info-item">
                        <label>First Name</label>
                        <div class="info-value"><?php echo htmlspecialchars($user['first_name']); ?></div>
                    </div>
                    <div class="info-item">
                        <label>Last Name</label>
                        <div class="info-value"><?php echo htmlspecialchars($user['last_name']); ?></div>
                    </div>
                    <div class="info-item">
                        <label><i class="fas fa-id-card"></i>Student ID</label>
                        <div class="info-value readonly"><?php echo htmlspecialchars($user['student_id']); ?></div>
                    </div>
                    <div class="info-item">
                        <label><i class="fas fa-university"></i>School Name</label>
                        <div class="info-value readonly"><?php echo htmlspecialchars($user['school_name']); ?></div>
                    </div>
                    <div class="info-item">
                        <label><i class="fas fa-envelope"></i>Email</label>
                        <div class="info-value email-value"><?php echo htmlspecialchars($user['email']); ?></div>
                    </div>
                    <div class="info-item">
                        <label><i class="fas fa-lock"></i>Password</label>
                        <div class="info-value">••••••••</div>
                    </div>
                </div>
            </div>

            <!-- Tabs Section -->
            <div class="tabs-section">
                <div class="tabs-header">
                    <button class="tab-btn active" data-tab="buyer">
                        <i class="fas fa-shopping-bag"></i>
                        Buyer
                    </button>
                    <button class="tab-btn" data-tab="seller">
                        <i class="fas fa-store"></i>
                        Seller
                    </button>
                </div>

                <!-- Buyer Tab -->
                <div class="tab-content active" id="buyer-tab">
                    <div class="wallet-card buyer-wallet">
                        <div class="wallet-header">
                            <h3><i class="fas fa-wallet"></i> My Wallet</h3>
                            <div class="wallet-amount">
                                <span class="amount-label">Balance:</span>
                                <span class="amount-value"><?php echo $_SESSION['uni_coins'] ?? '0'; ?> Coins</span>
                            </div>
                        </div>
                        <div class="wallet-actions">
                            <button class="btn btn-primary" id="topup-wallet-btn">
                                <i class="fas fa-plus"></i>
                                Top Up
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Seller Tab -->
                <div class="tab-content" id="seller-tab">
                    <?php if ($has_sold_items): ?>
                        <div class="seller-stats">
                            <div class="stat-card">
                                <div class="stat-icon">
                                    <i class="fas fa-star"></i>
                                </div>
                                <div class="stat-content">
                                    <h4>Rating</h4>
                                    <div class="rating-display">
                                        <span class="rating-value"><?php echo $seller_rating; ?></span>
                                        <div class="stars">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="fas fa-star <?php echo $i <= $seller_rating ? 'filled' : ''; ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="stat-card">
                                <div class="stat-icon">
                                    <i class="fas fa-comments"></i>
                                </div>
                                <div class="stat-content">
                                    <h4>Reviews</h4>
                                    <span class="review-count"><?php echo count($seller_reviews); ?> reviews</span>
                                </div>
                            </div>
                        </div>

                        <div class="reviews-section">
                            <h3>Recent Reviews</h3>
                            <div class="reviews-list">
                                <?php if (empty($seller_reviews)): ?>
                                    <p class="no-reviews">No reviews yet</p>
                                <?php else: ?>
                                    <?php foreach ($seller_reviews as $review): ?>
                                        <div class="review-item">
                                            <div class="review-header">
                                                <span class="reviewer-name"><?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?></span>
                                                <div class="review-rating">
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'filled' : ''; ?>"></i>
                                                    <?php endfor; ?>
                                                </div>
                                            </div>
                                            <p class="review-comment"><?php echo htmlspecialchars($review['comment']); ?></p>
                                            <span class="review-date"><?php echo date('M d, Y', strtotime($review['created_at'])); ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="earnings-wallet">
                            <div class="wallet-header">
                                <h3><i class="fas fa-coins"></i> Seller Wallet</h3>
                                <div class="wallet-amount">
                                    <span class="amount-label">Balance:</span>
                                    <span id="seller-wallet-amount" data-amount="<?php echo isset($user['seller_wallet']) && is_numeric($user['seller_wallet']) ? (float)$user['seller_wallet'] : 0; ?>" class="amount-value"><?php 
                                        $sellerWallet = isset($user['seller_wallet']) && is_numeric($user['seller_wallet']) ? (float)$user['seller_wallet'] : 0;
                                        echo $sellerWallet > 0 ? number_format($sellerWallet, 0) . ' Coins' : '0 Coins';
                                    ?></span>
                                </div>
                            </div>
                            <div class="wallet-actions">
                                <button class="btn btn-success" id="request-redeem-btn" <?php echo ((float)($user['seller_wallet'] ?? 0)) <= 0 ? 'disabled' : ''; ?>>
                                    <i class="fas fa-money-bill-wave"></i>
                                    Request Redeem
                                </button>
                            </div>
                            <div id="redeem-wait-note" class="wallet-note" style="display:none;color:#6c757d;margin-top:8px;">
                                Your request is being processed and may take up to 1 hour.
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="not-seller">
                            <div class="not-seller-content">
                                <i class="fas fa-store-slash"></i>
                                <h3>Not a Seller Yet</h3>
                                <p>Start selling items to see your seller statistics and earnings!</p>
                                <a href="sell.php" class="btn btn-primary">
                                    <i class="fas fa-plus"></i>
                                    Start Selling
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Redeem Request Modal -->
    <div id="redeem-modal" class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Request Redeem</h3>
                <button class="modal-close" id="redeem-modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <p>You are requesting to redeem <strong><?php 
								$sellerWallet = isset($user['seller_wallet']) && is_numeric($user['seller_wallet']) ? (float)$user['seller_wallet'] : 0;
								echo $sellerWallet > 0 ? number_format($sellerWallet, 0) . ' Coins' : '0 Coins';
							?></strong> from your seller wallet.</p>
                <p>After admin approval, the amount will be processed to your selected payment method.</p>
                <div class="redeem-form">
                    <div class="form-group">
                        <label>Payment Method</label>
                        <select id="payment-method" class="form-control">
                            <option value="bank">Bank Transfer</option>
                            <option value="paypal">PayPal</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Account Details</label>
                        <input type="text" id="account-details" class="form-control" placeholder="Enter your account details">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" id="redeem-cancel">Cancel</button>
                <button class="btn btn-success" id="redeem-confirm">Confirm Redeem</button>
            </div>
        </div>
    </div>

    <script src="assets/js/profile.js"></script>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>
