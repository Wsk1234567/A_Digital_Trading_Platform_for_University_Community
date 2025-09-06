<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'config/database.php';

$database = new Database();
$conn = $database->getConnection();

// Get current user info
$stmt = $conn->prepare("SELECT * FROM users WHERE id = :user_id");
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$current_user = $stmt->fetch(PDO::FETCH_ASSOC);

// Get some sample items for testing
$stmt = $conn->prepare("SELECT * FROM items LIMIT 5");
$stmt->execute();
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get other users for testing
$stmt = $conn->prepare("SELECT * FROM users WHERE id != :user_id LIMIT 3");
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$other_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UniTrade - Test Notices</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container">
        <div class="test-section">
            <h1>Notice Test Page</h1>
            <p>Welcome, <?php echo htmlspecialchars($current_user['first_name']); ?>!</p>
            
            <div class="test-buttons">
                <h2>Test Notice Functions</h2>
                
                <div class="test-group">
                    <h3>Test Message Notices</h3>
                    <?php if (!empty($other_users) && !empty($items)): ?>
                        <button onclick="testMessageNotification('<?php echo $other_users[0]['id']; ?>', '<?php echo $items[0]['id']; ?>', '<?php echo htmlspecialchars($other_users[0]['first_name']); ?>', '<?php echo htmlspecialchars($items[0]['item_name']); ?>')">
                            Send Test Message Notice
                        </button>
                    <?php endif; ?>
                </div>
                
                <div class="test-group">
                    <h3>Test Order Notices</h3>
                    <?php if (!empty($other_users) && !empty($items)): ?>
                        <button onclick="testOrderNotification('<?php echo $other_users[0]['id']; ?>', '<?php echo $items[0]['id']; ?>', '<?php echo htmlspecialchars($other_users[0]['first_name']); ?>', '<?php echo htmlspecialchars($items[0]['item_name']); ?>')">
                            Send Test Order Notice
                        </button>
                    <?php endif; ?>
                </div>
                
                <div class="test-group">
                    <h3>Test System Notices</h3>
                    <button onclick="testSystemNotification()">
                        Send Test System Notice
                    </button>
                </div>
            </div>
            
            <div class="current-notifications">
                <h2>Current Notices</h2>
                <div id="notifications-display">
                    Loading notices...
                </div>
            </div>
        </div>
    </div>
    
    <style>
        .test-section {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin: 20px 0;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }
        
        .test-buttons {
            margin: 30px 0;
        }
        
        .test-group {
            margin: 20px 0;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 15px;
            border-left: 4px solid #ff6b35;
        }
        
        .test-group h3 {
            margin-bottom: 15px;
            color: #333;
        }
        
        .test-group button {
            background: #ff6b35;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .test-group button:hover {
            background: #e55a2b;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 107, 53, 0.3);
        }
        
        .current-notifications {
            margin-top: 30px;
        }
        
        #notifications-display {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            min-height: 200px;
        }
    </style>
    
    <script>
        // Test functions
        async function testMessageNotification(receiverId, itemId, senderName, itemName) {
            try {
                const formData = new FormData();
                formData.append('receiver_id', receiverId);
                formData.append('item_id', itemId);
                formData.append('notification_type', 'new_message');
                formData.append('title', 'New Message');
                formData.append('message', `${senderName} sent you a message about ${itemName}`);
                
                const response = await fetch('process/create_notification.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                if (data.success) {
                    alert('Message notification created successfully!');
                    loadNotificationsDisplay();
                } else {
                    alert('Failed to create notification: ' + data.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Error creating notification');
            }
        }
        
        async function testOrderNotification(sellerId, itemId, buyerName, itemName) {
            try {
                const formData = new FormData();
                formData.append('receiver_id', sellerId);
                formData.append('item_id', itemId);
                formData.append('notification_type', 'new_order');
                formData.append('title', 'New Order');
                formData.append('message', `${buyerName} placed an order for ${itemName}`);
                
                const response = await fetch('process/create_notification.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                if (data.success) {
                    alert('Order notification created successfully!');
                    loadNotificationsDisplay();
                } else {
                    alert('Failed to create notification: ' + data.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Error creating notification');
            }
        }
        
        async function testSystemNotification() {
            try {
                const formData = new FormData();
                formData.append('receiver_id', '<?php echo $_SESSION['user_id']; ?>');
                formData.append('notification_type', 'system');
                formData.append('title', 'System Update');
                formData.append('message', 'This is a test system notification. Your account is working perfectly!');
                
                const response = await fetch('process/create_notification.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                if (data.success) {
                    alert('System notification created successfully!');
                    loadNotificationsDisplay();
                } else {
                    alert('Failed to create notification: ' + data.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Error creating notification');
            }
        }
        
        async function loadNotificationsDisplay() {
            try {
                const response = await fetch('process/get_notifications.php');
                const data = await response.json();
                
                if (data.success) {
                    const display = document.getElementById('notifications-display');
                    
                    if (data.notifications.length === 0) {
                        display.innerHTML = '<p>No notifications found.</p>';
                        return;
                    }
                    
                    display.innerHTML = data.notifications.map(notification => `
                        <div class="notification-item ${notification.is_read ? 'read' : 'unread'}" style="margin-bottom: 15px; padding: 15px; background: white; border-radius: 10px; border-left: 4px solid ${notification.is_read ? '#ccc' : '#ff6b35'};">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                <div>
                                    <div style="font-weight: bold; color: #333; margin-bottom: 5px;">${notification.title}</div>
                                    <div style="color: #666; font-size: 14px; margin-bottom: 5px;">${notification.message}</div>
                                    <div style="color: #999; font-size: 12px;">${formatTime(notification.created_at)}</div>
                                </div>
                                <div style="color: #999; font-size: 12px;">${notification.notification_type}</div>
                            </div>
                        </div>
                    `).join('');
                }
            } catch (error) {
                console.error('Error loading notifications:', error);
                document.getElementById('notifications-display').innerHTML = '<p>Error loading notifications.</p>';
            }
        }
        
        function formatTime(timestamp) {
            const date = new Date(timestamp);
            const now = new Date();
            const diff = now - date;
            
            const minutes = Math.floor(diff / 60000);
            const hours = Math.floor(diff / 3600000);
            const days = Math.floor(diff / 86400000);
            
            if (minutes < 1) return 'Just now';
            if (minutes < 60) return `${minutes}m ago`;
            if (hours < 24) return `${hours}h ago`;
            if (days < 7) return `${days}d ago`;
            
            return date.toLocaleDateString();
        }
        
        // Load notifications on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadNotificationsDisplay();
        });
    </script>
</body>
</html> 