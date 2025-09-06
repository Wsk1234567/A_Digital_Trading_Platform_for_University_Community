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

$item_id = $_GET['id'] ?? null;
$item = null;
$message = '';
$error = '';

if (!$item_id) {
    header('Location: sell.php');
    exit();
}

// Get item details and verify ownership
try {
    $stmt = $db->prepare("
        SELECT i.*, u.first_name AS seller_first_name, u.last_name AS seller_last_name
        FROM items i
        JOIN users u ON i.seller_id = u.id
        WHERE i.id = ? AND i.seller_id = ?
    ");
    $stmt->execute([$item_id, $_SESSION['user_id']]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$item) {
        header('Location: sell.php');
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
    
    if (empty($item_name) || empty($category) || empty($pickup_point)) {
        $error = 'Please fill in all required fields';
    } elseif ($item_price <= 0) {
        $error = 'Price must be greater than 0';
    } else {
        try {
            $stmt = $db->prepare("
                UPDATE items 
                SET item_name = ?, item_description = ?, item_price = ?, category = ?, 
                    pickup_point = ?, condition_status = ?, updated_at = CURRENT_TIMESTAMP
                WHERE id = ? AND seller_id = ?
            ");
            $result = $stmt->execute([
                $item_name, $item_description, $item_price, $category, 
                $pickup_point, $condition_status, $item_id, $_SESSION['user_id']
            ]);
            
            if ($result) {
                $message = 'Item updated successfully!';
                // Reload item data
                $stmt = $db->prepare("
                    SELECT i.*, u.first_name AS seller_first_name, u.last_name AS seller_last_name
                    FROM items i
                    JOIN users u ON i.seller_id = u.id
                    WHERE i.id = ? AND i.seller_id = ?
                ");
                $stmt->execute([$item_id, $_SESSION['user_id']]);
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
    <title>Edit My Item - UniTrade</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .edit-container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 2rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .edit-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e9ecef;
        }
        
        .edit-header h1 {
            color: #2c3e50;
            margin: 0;
            font-size: 1.8rem;
        }
        
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: #6c757d;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .back-btn:hover {
            background: #5a6268;
            transform: translateY(-1px);
        }
        
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-warning {
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.3);
            color: #856404;
        }
        
        .alert-info {
            background: rgba(13, 202, 240, 0.1);
            border: 1px solid rgba(13, 202, 240, 0.3);
            color: #055160;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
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
            padding-top: 1.5rem;
            border-top: 1px solid #e9ecef;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #0056b3, #004085);
            transform: translateY(-1px);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-1px);
        }
        
        .item-preview {
            margin-top: 2rem;
            padding: 1.5rem;
            background: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #e9ecef;
        }
        
        .item-preview h3 {
            color: #495057;
            margin-bottom: 1rem;
        }
        
        .preview-image {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        
        .preview-info p {
            margin: 0.5rem 0;
            color: #6c757d;
        }
        
        .preview-info strong {
            color: #495057;
        }
        
        @media (max-width: 768px) {
            .edit-container {
                margin: 1rem;
                padding: 1rem;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .edit-header {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="edit-container">
        <!-- Header -->
        <div class="edit-header">
            <h1><i class="fas fa-edit"></i> Edit My Item</h1>
            <a href="sell.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to My Items
            </a>
        </div>
        
        <!-- Messages -->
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
            <!-- Edit Form -->
            <form method="POST" class="edit-form">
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
                            <option value="">Select category</option>
                            <option value="electronics" <?php echo $item['category'] === 'electronics' ? 'selected' : ''; ?>>Electronics</option>
                            <option value="books" <?php echo $item['category'] === 'books' ? 'selected' : ''; ?>>Books</option>
                            <option value="clothing" <?php echo $item['category'] === 'clothing' ? 'selected' : ''; ?>>Clothing</option>
                            <option value="food" <?php echo $item['category'] === 'food' ? 'selected' : ''; ?>>Food & Drinks</option>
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
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Item
                    </button>
                    <a href="sell.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
            
            <!-- Item Preview -->
            <div class="item-preview">
                <h3><i class="fas fa-eye"></i> Item Preview</h3>
                <?php if ($item['item_image']): ?>
                    <img src="uploads/item_images/<?php echo htmlspecialchars($item['item_image']); ?>" 
                         alt="<?php echo htmlspecialchars($item['item_name']); ?>"
                         class="preview-image">
                <?php endif; ?>
                <div class="preview-info">
                    <p><strong>Seller:</strong> <?php echo htmlspecialchars($item['seller_first_name'] . ' ' . $item['seller_last_name']); ?></p>
                    <p><strong>Created:</strong> <?php echo date('M d, Y H:i', strtotime($item['created_at'])); ?></p>
                    <p><strong>Last Updated:</strong> <?php echo date('M d, Y H:i', strtotime($item['updated_at'])); ?></p>
                    <p><strong>Views:</strong> <?php echo number_format($item['views_count']); ?></p>
                    <p><strong>Status:</strong> <?php echo ucfirst($item['status']); ?></p>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>
