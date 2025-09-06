<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'config/database.php';

// Get parameters from URL
$item_id = isset($_GET['item_id']) ? $_GET['item_id'] : '';
$other_user_id = isset($_GET['other_user_id']) ? $_GET['other_user_id'] : '';

if (empty($item_id) || empty($other_user_id)) {
    header('Location: index.php');
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$item = null;
$current_user = null;
$other_user = null;

try {
    // Get item details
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
    
    // Get current user info
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = :user_id");
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    $current_user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get other user info
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = :user_id");
    $stmt->bindParam(':user_id', $other_user_id);
    $stmt->execute();
    $other_user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Determine if current user is seller or buyer
    $is_seller = ($_SESSION['user_id'] === $item['seller_id']);

    // Require an active order between users for this item before allowing chat
    $stmt = $conn->prepare("\n        SELECT id FROM orders\n        WHERE item_id = :item_id\n          AND ((buyer_id = :me AND seller_id = :other) OR (buyer_id = :other AND seller_id = :me))\n          AND order_status = 'pending'\n        LIMIT 1\n    ");
    $stmt->bindParam(':item_id', $item_id);
    $stmt->bindParam(':me', $_SESSION['user_id']);
    $stmt->bindParam(':other', $other_user_id);
    $stmt->execute();
    $active_order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$active_order) {
        header('Location: index.php');
        exit;
    }
    
} catch(PDOException $e) {
    error_log("Error fetching chat data: " . $e->getMessage());
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UniTrade - Chat</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/chat.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="chat-container">
        <!-- Left Side - Other User -->
        <div class="chat-left-panel">
            <!-- Other User Info -->
            <div class="other-user-info">
                <div class="user-avatar">
                    <img src="<?php 
                        if ($other_user['profile_picture'] && $other_user['profile_picture'] !== 'default-avatar.png') {
                            echo 'uploads/profile_pictures/' . htmlspecialchars($other_user['profile_picture']);
                        } else {
                            echo 'assets/images/default-avatar.png';
                        }
                    ?>" alt="User">
                </div>
                <div class="user-details">
                    <h3><?php echo htmlspecialchars($other_user['first_name'] . ' ' . $other_user['last_name']); ?></h3>
                    <p class="user-level"><?php echo ucfirst($other_user['user_level']); ?> User</p>
                    <p class="user-role"><?php echo $is_seller ? 'Buyer' : 'Seller'; ?></p>
                </div>
            </div>

            <?php if (!$is_seller): ?>
            <!-- Item Details (only show for buyer, since seller owns the item) -->
            <div class="item-details-panel">
                <h3>Item Details</h3>
                <div class="item-card">
                    <div class="item-image">
                        <img src="<?php 
                            if ($item['item_image'] && $item['item_image'] !== 'default-product.jpg') {
                                echo 'uploads/item_images/' . htmlspecialchars($item['item_image']);
                            } else {
                                echo 'assets/images/default-product.jpg';
                            }
                        ?>" alt="<?php echo htmlspecialchars($item['item_name']); ?>">
                    </div>
                    <div class="item-info">
                        <h4><?php echo htmlspecialchars($item['item_name']); ?></h4>
                        <div class="item-price">
                            <i class="fas fa-coins"></i>
                            <span><?php echo number_format($item['item_price'], 0); ?> Coins</span>
                        </div>
                        <div class="item-meta">
                            <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($item['pickup_point']); ?></p>
                            <p><i class="fas fa-star"></i> <?php echo ucfirst(str_replace('_', ' ', htmlspecialchars($item['condition_status']))); ?></p>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Center - Chat Area -->
        <div class="chat-center-panel">
            <!-- Chat Header -->
            <div class="chat-header">
                <div class="chat-title">
                    <h2>Chat about <?php echo htmlspecialchars($item['item_name']); ?></h2>
                    <p class="chat-subtitle"><?php echo $is_seller ? 'Talking with buyer' : 'Talking with seller'; ?></p>
                </div>
                <div class="chat-actions">
                    <button class="btn btn-sm btn-secondary" onclick="window.history.back()">
                        <i class="fas fa-arrow-left"></i>
                        Back
                    </button>
                </div>
            </div>
            
            <!-- Messages Area -->
            <div class="messages-container" id="messages-container">
                <div class="message system-message">
                    <p>Chat started for item: <?php echo htmlspecialchars($item['item_name']); ?></p>
                </div>
                <!-- Messages will be loaded here -->
            </div>
            
            <!-- Message Input -->
            <div class="message-input-container">
                <div class="input-group">
                    <input type="text" id="message-input" placeholder="Type your message..." maxlength="500">
                    <button id="send-button" class="send-btn">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Right Side - Current User -->
        <div class="chat-right-panel">
            <div class="current-user-info">
                <div class="user-avatar">
                    <img src="<?php 
                        if ($current_user['profile_picture'] && $current_user['profile_picture'] !== 'default-avatar.png') {
                            echo 'uploads/profile_pictures/' . htmlspecialchars($current_user['profile_picture']);
                        } else {
                            echo 'assets/images/default-avatar.png';
                        }
                    ?>" alt="You">
                </div>
                <div class="user-details">
                    <h3><?php echo htmlspecialchars($current_user['first_name'] . ' ' . $current_user['last_name']); ?></h3>
                    <p class="user-level"><?php echo ucfirst($current_user['user_level']); ?> User</p>
                    <p class="user-role"><?php echo $is_seller ? 'Seller' : 'Buyer'; ?></p>
                </div>
            </div>

            <?php if ($is_seller): ?>
            <!-- User Stats (only show for seller) -->
            <div class="user-stats">
                <div class="stat-item">
                    <i class="fas fa-coins"></i>
                    <span><?php echo number_format($current_user['uni_coins'], 0); ?> Coins</span>
                </div>
                <div class="stat-item">
                    <i class="fas fa-wallet"></i>
                    <span><?php echo number_format($current_user['seller_wallet'], 0); ?> Wallet</span>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!$is_seller): ?>
            <!-- Action Buttons (only show for buyer) -->
            <div class="action-buttons">
                <button class="btn btn-danger cancel-order-btn" onclick="showCancelConfirm()">
                    <i class="fas fa-times"></i>
                    Cancel Order
                </button>
                <a href="confirm-payment.php?item_id=<?php echo htmlspecialchars($item['id']); ?>&seller_id=<?php echo htmlspecialchars($other_user['id']); ?>" class="btn btn-primary make-payment-btn">
                    <i class="fas fa-credit-card"></i>
                    Make Payment
                </a>
            </div>
            <?php endif; ?>

            <?php if ($is_seller): ?>
            <!-- Item Details (only show for seller, since they own the item) -->
            <div class="item-details-panel">
                <h3>Item Details</h3>
                <div class="item-card">
                    <div class="item-image">
                        <img src="<?php 
                            if ($item['item_image'] && $item['item_image'] !== 'default-product.jpg') {
                                echo 'uploads/item_images/' . htmlspecialchars($item['item_image']);
                            } else {
                                echo 'assets/images/default-product.jpg';
                            }
                        ?>" alt="<?php echo htmlspecialchars($item['item_name']); ?>">
                    </div>
                    <div class="item-info">
                        <h4><?php echo htmlspecialchars($item['item_name']); ?></h4>
                        <div class="item-price">
                            <i class="fas fa-coins"></i>
                            <span><?php echo number_format($item['item_price'], 0); ?> Coins</span>
                        </div>
                        <div class="item-meta">
                            <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($item['pickup_point']); ?></p>
                            <p><i class="fas fa-star"></i> <?php echo ucfirst(str_replace('_', ' ', htmlspecialchars($item['condition_status']))); ?></p>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Cancel Order Confirmation Modal -->
    <div id="cancelModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Cancel Order Confirmation</h3>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to cancel this order?</p>
                <p><strong>Warning:</strong> After cancellation, you will no longer be able to see the chat history.</p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="hideCancelConfirm()">No</button>
                <button class="btn btn-danger" onclick="confirmCancelOrder()">Confirm</button>
            </div>
        </div>
    </div>

    <script>
        // Chat functionality
        const currentUserId = '<?php echo $_SESSION['user_id']; ?>';
        const otherUserId = '<?php echo $other_user['id']; ?>';
        const itemId = '<?php echo $item_id; ?>';
        
        // DOM elements
        const messagesContainer = document.getElementById('messages-container');
        const messageInput = document.getElementById('message-input');
        const sendButton = document.getElementById('send-button');

        // Load chat messages from database
        async function loadMessages() {
            try {
                const response = await fetch(`process/get_messages.php?item_id=${itemId}&other_user_id=${otherUserId}`);
                const data = await response.json();
                
                if (data.success) {
                    // Only reload if there are new messages or it's the first load
                    const currentMessageCount = messagesContainer.querySelectorAll('.message:not(.system-message)').length;
                    
                    if (data.messages.length > currentMessageCount || currentMessageCount === 0) {
                        // Clear existing messages except system message
                        const systemMessage = messagesContainer.querySelector('.system-message');
                        messagesContainer.innerHTML = '';
                        if (systemMessage) {
                            messagesContainer.appendChild(systemMessage);
                        }
                        
                        // Add messages to UI
                        data.messages.forEach(message => {
                            addMessageToUI(message);
                        });
                        
                        scrollToBottom();
                    }
                }
            } catch (error) {
                console.error('Error loading messages:', error);
            }
        }

        // Send message function
        async function sendMessage() {
            const messageText = messageInput.value.trim();
            if (!messageText) return;

            // Disable send button while sending
            sendButton.disabled = true;
            sendButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

            try {
                const formData = new FormData();
                formData.append('receiver_id', otherUserId);
                formData.append('item_id', itemId);
                formData.append('message', messageText);

                const response = await fetch('process/send_message.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    // Create message object with correct sender info
                    const sentMessage = {
                        ...data.data,
                        sender_id: currentUserId,
                        receiver_id: otherUserId
                    };
                    
                    // Add message to UI
                    addMessageToUI(sentMessage);
                    
                    // Clear input
                    messageInput.value = '';
                } else {
                    alert('Failed to send message: ' + data.message);
                }
            } catch (error) {
                console.error('Error sending message:', error);
                alert('Failed to send message. Please try again.');
            } finally {
                // Re-enable send button
                sendButton.disabled = false;
                sendButton.innerHTML = '<i class="fas fa-paper-plane"></i>';
            }
        }

        // Add message to UI
        function addMessageToUI(message) {
            const messageElement = document.createElement('div');
            
            // Determine if this message is from current user
            const isFromCurrentUser = message.sender_id === currentUserId;
            messageElement.className = `message ${isFromCurrentUser ? 'sent' : 'received'}`;
            
            const dt = new Date(message.created_at);
            const date = dt.toLocaleDateString([], { year: 'numeric', month: 'short', day: '2-digit' });
            const time = dt.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            
            messageElement.innerHTML = `
                <div class="message-content">
                    <p>${message.message}</p>
                    <span class="message-time">${date} ${time}</span>
                </div>
            `;
            
            messagesContainer.appendChild(messageElement);
            scrollToBottom();
        }

        // Scroll to bottom of messages
        function scrollToBottom() {
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        }

        // Show cancel confirmation modal
        function showCancelConfirm() {
            document.getElementById('cancelModal').style.display = 'block';
        }

        // Hide cancel confirmation modal
        function hideCancelConfirm() {
            document.getElementById('cancelModal').style.display = 'none';
        }

        // Confirm cancel order
        function confirmCancelOrder() {
            const confirmBtn = document.querySelector('.modal-footer .btn-danger');
            const originalText = confirmBtn.innerHTML;
            confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Cancelling...';
            confirmBtn.disabled = true;

            const formData = new FormData();
            formData.append('item_id', itemId);
            formData.append('other_user_id', otherUserId);

            fetch('process/cancel_order.php', {
                method: 'POST',
                body: formData
            }).then(r => r.json()).then(data => {
                if (data.success) {
                    hideCancelConfirm();
                    window.location.href = data.redirect_url || 'index.php';
                } else {
                    alert('Failed to cancel order: ' + (data.message || 'Unknown error'));
                    confirmBtn.innerHTML = originalText;
                    confirmBtn.disabled = false;
                }
            }).catch(err => {
                console.error('Cancel error', err);
                alert('Failed to cancel order. Please try again.');
                confirmBtn.innerHTML = originalText;
                confirmBtn.disabled = false;
            });
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('cancelModal');
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        }

        // Event listeners
        sendButton.addEventListener('click', sendMessage);
        messageInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                sendMessage();
            }
        });

        // Load messages on page load
        window.addEventListener('load', function() {
            loadMessages();
        });

        // Auto-refresh messages every 10 seconds (less frequent to avoid flickering)
        setInterval(loadMessages, 10000);

        // Update wallet amount if user is logged in
        <?php if (isset($_SESSION['uni_coins'])): ?>
        const walletAmount = document.getElementById('wallet-amount');
        if (walletAmount) {
            walletAmount.textContent = <?php echo $_SESSION['uni_coins']; ?>;
        }
        <?php endif; ?>
    </script>
</body>
</html> 