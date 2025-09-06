<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header('Location: login.php');
    exit();
}

// Include database connection
require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();

$item_id = $_GET['id'] ?? null;
$item = null;
$message = '';
$error = '';

if (!$item_id) {
    header('Location: admin/dashboard.php?page=items');
    exit();
}

// Get item details
try {
    $stmt = $db->prepare("
        SELECT i.*, u.first_name AS seller_first_name, u.last_name AS seller_last_name
        FROM items i
        JOIN users u ON i.seller_id = u.id
        WHERE i.id = ?
    ");
    $stmt->execute([$item_id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$item) {
        header('Location: admin/dashboard.php?page=items');
        exit();
    }
} catch (Exception $e) {
    error_log('Error loading item: ' . $e->getMessage());
    $error = 'Failed to load item details';
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_name = trim($_POST['item_name'] ?? '');
    $item_description = trim($_POST['item_description'] ?? '');
    $item_price = floatval($_POST['item_price'] ?? 0);
    $category = $_POST['category'] ?? '';
    $pickup_point = trim($_POST['pickup_point'] ?? '');
    $condition_status = $_POST['condition_status'] ?? '';
    $status = $_POST['status'] ?? '';
    
    if (empty($item_name) || empty($category) || empty($pickup_point)) {
        $error = 'Please fill in all required fields';
    } elseif ($item_price <= 0) {
        $error = 'Price must be greater than 0';
    } else {
        try {
            $stmt = $db->prepare("
                UPDATE items 
                SET item_name = ?, item_description = ?, item_price = ?, category = ?, 
                    pickup_point = ?, condition_status = ?, status = ?, updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $result = $stmt->execute([
                $item_name, $item_description, $item_price, $category, 
                $pickup_point, $condition_status, $status, $item_id
            ]);
            
            if ($result) {
                $message = 'Item updated successfully!';
                // Reload item data
                $stmt = $db->prepare("
                    SELECT i.*, u.first_name AS seller_first_name, u.last_name AS seller_last_name
                    FROM items i
                    JOIN users u ON i.seller_id = u.id
                    WHERE i.id = ?
                ");
                $stmt->execute([$item_id]);
                $item = $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $error = 'Failed to update item';
            }
        } catch (Exception $e) {
            error_log('Error updating item: ' . $e->getMessage());
            $error = 'Database error occurred';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Item - UniTrade Admin</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="admin-container">
        <!-- Header -->
        <div class="admin-header" style="margin-left: 280px; padding: 1rem 2rem;">
            <h1>Edit Item</h1>
            <a href="admin/dashboard.php?page=items" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Items
            </a>
        </div>
        
        <!-- Main Content -->
        <div class="admin-main" style="margin-left: 280px;">
            <?php if ($error): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>
            
            <?php if ($message): ?>
                <div class="alert alert-info">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo htmlspecialchars($message); ?></span>
                </div>
            <?php endif; ?>
            
            <?php if ($item): ?>
                <div class="admin-table-container">
                    <div class="admin-table-header">
                        <h2>Edit Item: <?php echo htmlspecialchars($item['item_name']); ?></h2>
                    </div>
                    
                    <form method="POST" class="edit-form" style="padding: 2rem;">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="item_name">Item Name *</label>
                                <input type="text" id="item_name" name="item_name" 
                                       value="<?php echo htmlspecialchars($item['item_name']); ?>" 
                                       required class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="item_price">Price (Coins) *</label>
                                <input type="number" id="item_price" name="item_price" 
                                       value="<?php echo $item['item_price']; ?>" 
                                       min="0" step="0.01" required class="form-control">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="category">Category *</label>
                                <select id="category" name="category" required class="form-control">
                                    <option value="">Select Category</option>
                                    <option value="electronics" <?php echo $item['category'] === 'electronics' ? 'selected' : ''; ?>>Electronics</option>
                                    <option value="books" <?php echo $item['category'] === 'books' ? 'selected' : ''; ?>>Books</option>
                                    <option value="clothing" <?php echo $item['category'] === 'clothing' ? 'selected' : ''; ?>>Clothing</option>
                                    <option value="food" <?php echo $item['category'] === 'food' ? 'selected' : ''; ?>>Food</option>
                                    <option value="sports" <?php echo $item['category'] === 'sports' ? 'selected' : ''; ?>>Sports</option>
                                    <option value="furniture" <?php echo $item['category'] === 'furniture' ? 'selected' : ''; ?>>Furniture</option>
                                    <option value="others" <?php echo $item['category'] === 'others' ? 'selected' : ''; ?>>Others</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="condition_status">Condition</label>
                                <select id="condition_status" name="condition_status" class="form-control">
                                    <option value="">Select Condition</option>
                                    <option value="new" <?php echo $item['condition_status'] === 'new' ? 'selected' : ''; ?>>New</option>
                                    <option value="like_new" <?php echo $item['condition_status'] === 'like_new' ? 'selected' : ''; ?>>Like New</option>
                                    <option value="good" <?php echo $item['condition_status'] === 'good' ? 'selected' : ''; ?>>Good</option>
                                    <option value="fair" <?php echo $item['condition_status'] === 'fair' ? 'selected' : ''; ?>>Fair</option>
                                    <option value="poor" <?php echo $item['condition_status'] === 'poor' ? 'selected' : ''; ?>>Poor</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="pickup_point">Pickup Point *</label>
                            <input type="text" id="pickup_point" name="pickup_point" 
                                   value="<?php echo htmlspecialchars($item['pickup_point']); ?>" 
                                   required class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="item_description">Description</label>
                            <textarea id="item_description" name="item_description" rows="4" 
                                      class="form-control"><?php echo htmlspecialchars($item['item_description']); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="status">Status</label>
                            <select id="status" name="status" class="form-control">
                                <option value="active" <?php echo $item['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="sold" <?php echo $item['status'] === 'sold' ? 'selected' : ''; ?>>Sold</option>
                                <option value="inactive" <?php echo $item['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Item
                            </button>
                            <a href="admin/dashboard.php?page=items" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
                
                <!-- Item Info -->
                <div class="admin-table-container" style="margin-top: 2rem;">
                    <div class="admin-table-header">
                        <h2>Item Information</h2>
                    </div>
                    <div style="padding: 1.5rem;">
                        <div class="item-info">
                            <?php if ($item['item_image']): ?>
                                <div class="item-image">
                                    <img src="uploads/item_images/<?php echo htmlspecialchars($item['item_image']); ?>" 
                                         alt="<?php echo htmlspecialchars($item['item_name']); ?>"
                                         style="width:100px; height:100px; object-fit:cover; border-radius:8px;">
                                </div>
                            <?php endif; ?>
                            <div class="item-details">
                                <p><strong>Seller:</strong> <?php echo htmlspecialchars($item['seller_first_name'] . ' ' . $item['seller_last_name']); ?></p>
                                <p><strong>Created:</strong> <?php echo date('M d, Y H:i', strtotime($item['created_at'])); ?></p>
                                <p><strong>Last Updated:</strong> <?php echo date('M d, Y H:i', strtotime($item['updated_at'])); ?></p>
                                <p><strong>Views:</strong> <?php echo number_format($item['views_count']); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <style>
    .edit-form {
        max-width: 800px;
    }
    
    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
        margin-bottom: 1rem;
    }
    
    .form-group {
        margin-bottom: 1.5rem;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 600;
        color: #495057;
    }
    
    .form-control {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        font-size: 1rem;
        transition: border-color 0.3s ease;
    }
    
    .form-control:focus {
        outline: none;
        border-color: #007bff;
        box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
    }
    
    .form-actions {
        display: flex;
        gap: 1rem;
        margin-top: 2rem;
    }
    
    .item-info {
        display: flex;
        gap: 1.5rem;
        align-items: flex-start;
    }
    
    .item-details p {
        margin: 0.5rem 0;
        color: #495057;
    }
    
    .item-details strong {
        color: #2c3e50;
    }
    </style>
</body>
</html>
