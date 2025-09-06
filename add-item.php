<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'config/database.php';

$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $conn = $database->getConnection();
    
    try {
        // Generate unique item ID
        $stmt = $conn->prepare("SELECT COUNT(*) FROM items");
        $stmt->execute();
        $count = $stmt->fetchColumn();
        $item_id = 'I' . str_pad($count + 1, 5, '0', STR_PAD_LEFT);
        
        // Handle single image upload
        $item_image = 'default-product.jpg';
        $target_dir = "uploads/item_images/";
        
        // Ensure directory exists
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        // Process single image
        if (isset($_FILES["item_image"]) && $_FILES["item_image"]["error"] == 0) {
            $file = $_FILES["item_image"];
            $file_extension = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
            
            // Check if image file is actual image
            $allowed_types = array('jpg', 'jpeg', 'png', 'gif');
            if (in_array($file_extension, $allowed_types)) {
                // Generate unique filename
                $filename = $item_id . "_1_" . time() . "." . $file_extension;
                $target_file = $target_dir . $filename;
                
                if (move_uploaded_file($file["tmp_name"], $target_file)) {
                    $item_image = $filename;
                }
            }
        }
        
        // Insert item into database
        $stmt = $conn->prepare("
            INSERT INTO items (id, seller_id, item_name, item_description, item_price, category, item_image, pickup_point, condition_status, status) 
            VALUES (:id, :seller_id, :item_name, :item_description, :item_price, :category, :item_image, :pickup_point, :condition_status, 'active')
        ");
        
        $stmt->bindParam(':id', $item_id);
        $stmt->bindParam(':seller_id', $_SESSION['user_id']);
        $stmt->bindParam(':item_name', $_POST['item_name']);
        $stmt->bindParam(':item_description', $_POST['item_description']);
        $stmt->bindParam(':item_price', $_POST['item_price']);
        $stmt->bindParam(':category', $_POST['category']);
        $stmt->bindParam(':item_image', $item_image);
        $stmt->bindParam(':pickup_point', $_POST['pickup_point']);
        $stmt->bindParam(':condition_status', $_POST['condition']);
        
        if ($stmt->execute()) {
            $message = "Item uploaded successfully!";
            // Redirect to sell page after successful upload
            header('Location: sell.php?success=1');
            exit;
        } else {
            $error = "Error uploading item. Please try again.";
        }
        
    } catch(PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UniTrade - Upload Item</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/add-item.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="container">
        <div class="product-overview-section">
            <div class="section-header">
                <div class="flex-title">
                    <div class="title-line"></div>
                    <h1 class="section-title">
                        <i class="fas fa-plus-circle"></i>
                        Upload New Item
                    </h1>
                    <div class="title-line"></div>
                </div>
                <p class="section-subtitle">Share your items with the university community</p>
            </div>
            
            <?php if ($message): ?>
                <div class="message success"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="message error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data" class="upload-content">
                <!-- Left side - Image Upload -->
                <div class="image-upload-section">
                    <h3 class="image-upload-title">
                        <i class="fas fa-image"></i>
                        Item Image
                    </h3>
                    <div class="image-preview-container">
                        <div class="image-preview main-image upload-icon" onclick="document.getElementById('item_image').click()">
                            <i class="fas fa-plus"></i>
                        </div>
                    </div>
                    <p style="text-align: center; color: #666; font-size: 14px;">
                        Click to upload your item image
                    </p>
                    
                    <input type="file" id="item_image" name="item_image" class="image-input" accept="image/*" onchange="previewImage(this)">
                </div>
                
                <!-- Right side - Form Details -->
                <div class="form-section">
                    <h3 class="form-title">
                        <i class="fas fa-edit"></i>
                        Item Details
                    </h3>
                    
                    <div class="form-group">
                        <label for="item_name">Item Name *</label>
                        <input type="text" id="item_name" name="item_name" required placeholder="Enter item name">
                    </div>
                    
                    <div class="form-group">
                        <label for="category">Category *</label>
                        <select id="category" name="category" required>
                            <option value="">Select category</option>
                            <option value="electronics">Electronics</option>
                            <option value="books">Books</option>
                            <option value="clothing">Clothing</option>
                            <option value="food">Food & Drinks</option>
                            <option value="sports">Sports</option>
                            <option value="furniture">Furniture</option>
                            <option value="others">Others</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="item_description">Description *</label>
                        <textarea id="item_description" name="item_description" required placeholder="Describe your item..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="condition">Condition *</label>
                        <select id="condition" name="condition" required>
                            <option value="">Select condition</option>
                            <option value="new">New</option>
                            <option value="like_new">Like New</option>
                            <option value="good">Good</option>
                            <option value="fair">Fair</option>
                            <option value="poor">Poor</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="item_price">Price (Coins) *</label>
                        <input type="number" id="item_price" name="item_price" required min="1" placeholder="Enter price in coins">
                    </div>
                    
                    <div class="form-group">
                        <label for="pickup_point">Pickup Location *</label>
                        <select id="pickup_point" name="pickup_point" required>
                            <option value="">Select pickup location</option>
                            <option value="Main Library Entrance">Main Library Entrance</option>
                            <option value="Student Center">Student Center</option>
                            <option value="Cafeteria">Cafeteria</option>
                            <option value="University Bookstore">University Bookstore</option>
                            <option value="Parking Lot A">Parking Lot A</option>
                            <option value="Dormitory Lobby">Dormitory Lobby</option>
                            <option value="Academic Building Entrance">Academic Building Entrance</option>
                            <option value="Sports Complex">Sports Complex</option>
                            <option value="Computer Lab">Computer Lab</option>
                            <option value="Study Hall">Study Hall</option>
                            <option value="Campus Security Office">Campus Security Office</option>
                            <option value="Student Union">Student Union</option>
                            <option value="Bus Stop">Bus Stop</option>
                            <option value="Campus Mall">Campus Mall</option>
                            <option value="Library Study Room">Library Study Room</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="upload-btn">
                        <i class="fas fa-upload"></i>
                        Upload Item
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function previewImage(input) {
            const preview = document.querySelector('.image-preview');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
                    preview.classList.remove('upload-icon');
                    preview.classList.add('main-image');
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }
        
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
</body>
</html> 