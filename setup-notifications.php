<?php
session_start();
require_once 'config/database.php';

$database = new Database();
$conn = $database->getConnection();

$messages = [];
$errors = [];

// Function to execute SQL file
function executeSQLFile($conn, $filename) {
    global $messages, $errors;
    
    if (!file_exists($filename)) {
        $errors[] = "File not found: $filename";
        return false;
    }
    
    $sql = file_get_contents($filename);
    
    try {
        // Split SQL by semicolon and execute each statement
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        
        foreach ($statements as $statement) {
            if (!empty($statement)) {
                $conn->exec($statement);
            }
        }
        
        $messages[] = "Successfully executed: $filename";
        return true;
    } catch (PDOException $e) {
        $errors[] = "Error executing $filename: " . $e->getMessage();
        return false;
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $setup_notifications = isset($_POST['setup_notifications']);
    $setup_orders = isset($_POST['setup_orders']);
    $setup_chat = isset($_POST['setup_chat']);
    
    if ($setup_notifications) {
        executeSQLFile($conn, 'database/notifications.sql');
    }
    
    if ($setup_orders) {
        executeSQLFile($conn, 'database/orders.sql');
    }
    
    if ($setup_chat) {
        executeSQLFile($conn, 'database/chat_messages.sql');
    }
}

// Check current status
$tables_status = [];

try {
    $stmt = $conn->query("SHOW TABLES LIKE 'notifications'");
    $tables_status['notifications'] = $stmt->rowCount() > 0;
} catch (Exception $e) {
    $tables_status['notifications'] = false;
}

try {
    $stmt = $conn->query("SHOW TABLES LIKE 'orders'");
    $tables_status['orders'] = $stmt->rowCount() > 0;
} catch (Exception $e) {
    $tables_status['orders'] = false;
}

try {
    $stmt = $conn->query("SHOW TABLES LIKE 'chat_messages'");
    $tables_status['chat_messages'] = $stmt->rowCount() > 0;
} catch (Exception $e) {
    $tables_status['chat_messages'] = false;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UniTrade - Setup Notices</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container">
        <div class="setup-section">
            <h1><i class="fas fa-bell"></i> Notice System Setup</h1>
            <p>This page helps you set up the notice system for UniTrade.</p>
            
            <?php if (!empty($messages)): ?>
                <div class="success-messages">
                    <h3>Success Messages:</h3>
                    <ul>
                        <?php foreach ($messages as $message): ?>
                            <li><i class="fas fa-check"></i> <?php echo htmlspecialchars($message); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($errors)): ?>
                <div class="error-messages">
                    <h3>Errors:</h3>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <div class="status-section">
                <h2>Current Status</h2>
                <div class="status-grid">
                                    <div class="status-item <?php echo $tables_status['notifications'] ? 'success' : 'error'; ?>">
                    <i class="fas <?php echo $tables_status['notifications'] ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                    <span>Notices Table</span>
                    <small><?php echo $tables_status['notifications'] ? 'Installed' : 'Not installed'; ?></small>
                </div>
                    
                    <div class="status-item <?php echo $tables_status['orders'] ? 'success' : 'error'; ?>">
                        <i class="fas <?php echo $tables_status['orders'] ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                        <span>Orders Table</span>
                        <small><?php echo $tables_status['orders'] ? 'Installed' : 'Not installed'; ?></small>
                    </div>
                    
                    <div class="status-item <?php echo $tables_status['chat_messages'] ? 'success' : 'error'; ?>">
                        <i class="fas <?php echo $tables_status['chat_messages'] ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                        <span>Chat Messages Table</span>
                        <small><?php echo $tables_status['chat_messages'] ? 'Installed' : 'Not installed'; ?></small>
                    </div>
                </div>
            </div>
            
            <form method="POST" class="setup-form">
                <h2>Setup Options</h2>
                
                <div class="setup-option">
                    <label>
                        <input type="checkbox" name="setup_notifications" <?php echo !$tables_status['notifications'] ? 'checked' : ''; ?>>
                        <span class="checkmark"></span>
                        Setup Notices Table
                    </label>
                    <p>Creates the notices table for storing user notices.</p>
                </div>
                
                <div class="setup-option">
                    <label>
                        <input type="checkbox" name="setup_orders" <?php echo !$tables_status['orders'] ? 'checked' : ''; ?>>
                        <span class="checkmark"></span>
                        Setup Orders Table
                    </label>
                    <p>Creates the orders table for storing order information.</p>
                </div>
                
                <div class="setup-option">
                    <label>
                        <input type="checkbox" name="setup_chat" <?php echo !$tables_status['chat_messages'] ? 'checked' : ''; ?>>
                        <span class="checkmark"></span>
                        Setup Chat Messages Table
                    </label>
                    <p>Creates the chat_messages table for storing chat messages.</p>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-download"></i>
                    Run Setup
                </button>
            </form>
            
            <div class="test-links">
                <h2>Test Links</h2>
                <div class="link-grid">
                                         <a href="test-notifications.php" class="test-link">
                         <i class="fas fa-bell"></i>
                         Test Notices
                     </a>
                     <a href="create-order.php" class="test-link">
                         <i class="fas fa-shopping-cart"></i>
                         Test Order Creation
                     </a>
                     <a href="test-orders-system.php" class="test-link">
                         <i class="fas fa-shopping-bag"></i>
                         Test Orders System
                     </a>
                     <a href="chat.php?item_id=I00008&other_user_id=U00002" class="test-link">
                         <i class="fas fa-comments"></i>
                         Test Chat Messages
                     </a>
                </div>
            </div>
        </div>
    </div>
    
    <style>
        .setup-section {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin: 20px 0;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }
        
        .setup-section h1 {
            color: #ff6b35;
            margin-bottom: 10px;
        }
        
        .success-messages {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            border-radius: 10px;
            padding: 15px;
            margin: 20px 0;
        }
        
        .error-messages {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            border-radius: 10px;
            padding: 15px;
            margin: 20px 0;
        }
        
        .status-section {
            margin: 30px 0;
        }
        
        .status-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        
        .status-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 15px;
            border-radius: 10px;
            border: 2px solid;
        }
        
        .status-item.success {
            background: #d4edda;
            border-color: #c3e6cb;
            color: #155724;
        }
        
        .status-item.error {
            background: #f8d7da;
            border-color: #f5c6cb;
            color: #721c24;
        }
        
        .status-item span {
            font-weight: 600;
        }
        
        .status-item small {
            margin-left: auto;
            font-size: 12px;
        }
        
        .setup-form {
            margin: 30px 0;
        }
        
        .setup-option {
            margin: 20px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
            border-left: 4px solid #ff6b35;
        }
        
        .setup-option label {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            cursor: pointer;
        }
        
        .setup-option p {
            margin: 10px 0 0 25px;
            color: #666;
            font-size: 14px;
        }
        
        .test-links {
            margin-top: 30px;
        }
        
        .link-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        
        .test-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 15px;
            background: #ff6b35;
            color: white;
            text-decoration: none;
            border-radius: 10px;
            transition: all 0.3s ease;
        }
        
        .test-link:hover {
            background: #e55a2b;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 107, 53, 0.3);
        }
    </style>
</body>
</html> 