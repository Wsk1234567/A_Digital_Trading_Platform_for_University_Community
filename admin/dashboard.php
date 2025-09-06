<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header('Location: ../login.php');
    exit();
}

// Get current page from URL parameter
$current_page = $_GET['page'] ?? 'dashboard';

// Include database connection
require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get admin statistics
$stats = [];
try {
    // Total users
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM users");
    $stmt->execute();
    $stats['total_users'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Total items
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM items");
    $stmt->execute();
    $stats['total_items'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Total orders
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM orders");
    $stmt->execute();
    $stats['total_orders'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Pending redeem requests
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM redeem_requests WHERE status = 'pending'");
    $stmt->execute();
    $stats['pending_redeems'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Total transactions
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM orders WHERE status = 'completed'");
    $stmt->execute();
    $stats['total_transactions'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Total feedback
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM feedback");
    $stmt->execute();
    $stats['total_feedback'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Average feedback rating
    $stmt = $db->prepare("SELECT AVG(rating) as avg_rating FROM feedback");
    $stmt->execute();
    $stats['avg_feedback_rating'] = round($stmt->fetch(PDO::FETCH_ASSOC)['avg_rating'], 1);
    
} catch (Exception $e) {
    error_log("Error getting admin stats: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - UniTrade</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="admin-container">
        <!-- Left Sidebar -->
        <div class="admin-sidebar">
            <div class="sidebar-header">
                <div class="logo">
                    <i class="fas fa-shield-alt"></i>
                    <span>UniTrade Admin</span>
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <a href="?page=dashboard" class="nav-item <?php echo $current_page === 'dashboard' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
                
                <a href="?page=users" class="nav-item <?php echo $current_page === 'users' ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i>
                    <span>Users</span>
                </a>
                
                <a href="?page=items" class="nav-item <?php echo $current_page === 'items' ? 'active' : ''; ?>">
                    <i class="fas fa-box"></i>
                    <span>Items</span>
                </a>
                
                <a href="?page=orders" class="nav-item <?php echo $current_page === 'orders' ? 'active' : ''; ?>">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Orders</span>
                </a>
                
                <a href="?page=transactions" class="nav-item <?php echo $current_page === 'transactions' ? 'active' : ''; ?>">
                    <i class="fas fa-exchange-alt"></i>
                    <span>Transactions</span>
                </a>
                
                <a href="?page=redeem-requests" class="nav-item <?php echo $current_page === 'redeem-requests' ? 'active' : ''; ?>">
                    <i class="fas fa-money-bill-wave"></i>
                    <span>Redeem Requests</span>
                    <?php if ($stats['pending_redeems'] > 0): ?>
                        <span class="badge"><?php echo $stats['pending_redeems']; ?></span>
                    <?php endif; ?>
                </a>
                
                <a href="?page=feedback" class="nav-item <?php echo $current_page === 'feedback' ? 'active' : ''; ?>">
                    <i class="fas fa-comments"></i>
                    <span>Feedback</span>
                </a>
                
                <a href="?page=reviews" class="nav-item <?php echo $current_page === 'reviews' ? 'active' : ''; ?>">
                    <i class="fas fa-star"></i>
                    <span>Reviews</span>
                </a>
            </nav>
            
            <div class="sidebar-footer">
                <div class="admin-user-profile">
                    <div class="user-profile-box">
                        <div class="user-avatar">
                            <?php if ($_SESSION['profile_picture'] && $_SESSION['profile_picture'] !== 'default-avatar.png'): ?>
                                <img src="../uploads/profile_pictures/<?php echo htmlspecialchars($_SESSION['profile_picture']); ?>" 
                                     alt="Profile Picture" 
                                     style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
                            <?php else: ?>
                                <div class="avatar-placeholder">
                                    <?php echo strtoupper(substr($_SESSION['first_name'], 0, 1) . substr($_SESSION['last_name'], 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="user-info">
                            <div class="user-name"><?php echo htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></div>
                        </div>
                    </div>
                </div>
                
                <a href="../index.php" class="nav-item">
                    <i class="fas fa-home"></i>
                    <span>Back to Site</span>
                </a>
                
                <a href="../logout.php" class="nav-item">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="admin-main">
            <div class="admin-header">
                <h1><?php echo ucfirst(str_replace('-', ' ', $current_page)); ?></h1>
            </div>
            
            <div class="admin-content">
                <?php
                // Load content based on current page
                $content_file = "pages/{$current_page}.php";
                if (file_exists($content_file)) {
                    include $content_file;
                } else {
                    // Default dashboard content
                    include 'pages/dashboard.php';
                }
                ?>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/admin.js"></script>
    <script>
        // Make user profile box clickable with enhanced interaction
        document.addEventListener('DOMContentLoaded', function() {
            const userProfileBox = document.querySelector('.user-profile-box');
            if (userProfileBox) {
                // Add click event
                userProfileBox.addEventListener('click', function() {
                    window.location.href = '../profile.php';
                });
                
                // Add keyboard support for accessibility
                userProfileBox.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        window.location.href = '../profile.php';
                    }
                });
                
                // Make it focusable
                userProfileBox.setAttribute('tabindex', '0');
                userProfileBox.setAttribute('role', 'button');
                userProfileBox.setAttribute('aria-label', 'Click to go to profile page');
            }
        });
    </script>
</body>
</html>
