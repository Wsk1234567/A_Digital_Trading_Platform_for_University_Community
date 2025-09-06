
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
    <nav class="navbar">
        <div class="nav-content">
            <!-- Logo on the left -->
            <a href="index.php" class="logo">
                <i class="fas fa-exchange-alt"></i>
                UniTrade
            </a>
            
            <?php if (isset($_SESSION['user_id'])): ?>
                <!-- Search bar in the middle (only shown after login) -->
                <div class="search-section">
                    <form action="index.php" method="GET" class="search-container">
                        <input type="text" name="search" placeholder="Search for items..." class="search-input" value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                        <button type="submit" class="search-btn">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>
                
                <!-- Right side container for nav items and user section -->
                <div class="nav-right-container">
                    <!-- Navigation items -->
                    <div class="nav-links">
                        <div class="notification-container">
                            <a href="#" class="nav-item notification-icon" id="notification-icon">
                                <i class="fas fa-bell"></i>
                                <span class="notification-badge" id="notification-badge" style="display: none;">0</span>
                            </a>
                            <div class="notification-dropdown" id="notification-dropdown">
                                <div class="notification-header">
                                    <h3>Notices</h3>
                                </div>
                                <div class="notification-list" id="notification-list">
                                    <!-- Notifications will be loaded here -->
                                </div>
                            </div>
                        </div>
                        <a href="sell.php" class="nav-item">
                            <i class="fas fa-plus-circle"></i>
                            Sell
                        </a>
                        <a href="cart.php" class="nav-item">
                            <i class="fas fa-shopping-cart"></i>
                            Cart
                        </a>
                        <div class="orders-container">
                            <a href="orders_history.php" class="nav-item orders-icon" id="orders-icon">
                                <i class="fas fa-shopping-bag"></i>
                                Orders
                                <span class="orders-badge" id="orders-badge" style="display: none;">0</span>
                            </a>
                        </div>
                    </div>
                    
                    <!-- User section -->
                    <div class="user-section">
                        <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin']): ?>
                            <a href="admin/dashboard.php" class="admin-dashboard-btn">
                                <i class="fas fa-shield-alt"></i>
                                Admin Dashboard
                            </a>
                        <?php endif; ?>
                        <div class="wallet-display" id="wallet-trigger">
                            <i class="fas fa-coins"></i>
                            <span id="wallet-amount"><?php echo isset($_SESSION['uni_coins']) ? $_SESSION['uni_coins'] : '0'; ?></span>
                        </div>
                        <div class="user-info">
                            <a href="profile.php" class="user-avatar-link">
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
                            ?>" 
                                 alt="Profile" class="user-avatar">
                            </a>
                            <span class="username"><?php echo htmlspecialchars($_SESSION['first_name']); ?></span>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <!-- Default navigation for non-logged in users -->
                <div class="nav-right-container">
                    <div class="nav-links">
                        <a href="login.php" class="nav-item">
                            <i class="fas fa-sign-in-alt"></i>
                            Login
                        </a>
                        <a href="register.php" class="nav-item">
                            <i class="fas fa-user-plus"></i>
                            Register
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </nav>
    
    <!-- Top Up Modals -->
    <div id="topup-overlay" class="topup-overlay">
        <div class="topup-modal">
            <div class="topup-header">Top Up UniTrade Coins</div>
            <div class="topup-options">
                <div class="topup-option" data-coins="50" data-fee-rate="0.10">
                    <div class="option-coins"><i class="fas fa-coins"></i> 50 Coins</div>
                    <div class="option-price">RM 55.00</div>
                </div>
                <div class="topup-option" data-coins="100" data-fee-rate="0.08">
                    <div class="option-coins"><i class="fas fa-coins"></i> 100 Coins</div>
                    <div class="option-price">RM 108.00</div>
                </div>
                <div class="topup-option" data-coins="200" data-fee-rate="0.06">
                    <div class="option-coins"><i class="fas fa-coins"></i> 200 Coins</div>
                    <div class="option-price">RM 212.00</div>
                </div>
            </div>
            <div class="topup-actions">
                <button id="topup-cancel" class="btn btn-secondary">Cancel</button>
                <button id="topup-next" class="btn btn-primary" disabled>Next</button>
            </div>
                        </div>
                            </div>

    <div id="topup-confirm-overlay" class="topup-overlay">
        <div class="confirm-modal">
            <div class="confirm-title">Confirm Top Up</div>
            <div class="confirm-body">
                <div class="confirm-center">
                    <div class="coins-large"><i class="fas fa-coins"></i> <span id="confirm-coins">0</span> Coins</div>
                    <div class="confirm-divider"></div>
                    <div class="pay-total">Total <span id="confirm-total">RM 0.00</span></div>
                </div>
            </div>
            <div class="topup-actions">
                <button id="confirm-cancel" class="btn btn-secondary">Cancel</button>
                <button id="confirm-submit" class="btn btn-primary">Confirm</button>
            </div>
        </div>
    </div>

    <!-- Load JavaScript -->
    <script>
        // Pass PHP data to JavaScript
        window.walletAmountData = <?php echo isset($_SESSION['uni_coins']) ? $_SESSION['uni_coins'] : 'null'; ?>;
    </script> 
    <script src="assets/js/navbar.js"></script>
</body>
</html>