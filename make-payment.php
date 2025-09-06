<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Get parameters from URL
$item_id = isset($_GET['item_id']) ? $_GET['item_id'] : '';
$seller_id = isset($_GET['seller_id']) ? $_GET['seller_id'] : '';

if (empty($item_id) || empty($seller_id)) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UniTrade - Make Payment</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container">
        <div class="payment-container">
            <h1>Make Payment</h1>
            <p>This is a placeholder page for the payment functionality.</p>
            <p>Item ID: <?php echo htmlspecialchars($item_id); ?></p>
            <p>Seller ID: <?php echo htmlspecialchars($seller_id); ?></p>
            
            <div class="payment-actions">
                <a href="chat.php?item_id=<?php echo htmlspecialchars($item_id); ?>&other_user_id=<?php echo htmlspecialchars($seller_id); ?>" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Back to Chat
                </a>
            </div>
        </div>
    </div>
</body>
</html> 