<?php
session_start();

// For testing purposes, set a mock user session
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 'U00001';
}

require_once 'config/database.php';

$database = new Database();
$conn = $database->getConnection();

echo "<h1>Chat Database Test</h1>";

try {
    // Test if chat_messages table exists
    $stmt = $conn->prepare("SHOW TABLES LIKE 'chat_messages'");
    $stmt->execute();
    $tableExists = $stmt->fetch();
    
    if ($tableExists) {
        echo "<p style='color: green;'>✅ chat_messages table exists</p>";
        
        // Count messages
        $stmt = $conn->prepare("SELECT COUNT(*) FROM chat_messages");
        $stmt->execute();
        $count = $stmt->fetchColumn();
        echo "<p>Total messages in database: $count</p>";
        
        // Show recent messages
        $stmt = $conn->prepare("
            SELECT cm.*, 
                   u1.first_name as sender_name,
                   u2.first_name as receiver_name,
                   i.item_name
            FROM chat_messages cm
            JOIN users u1 ON cm.sender_id = u1.id
            JOIN users u2 ON cm.receiver_id = u2.id
            JOIN items i ON cm.item_id = i.id
            ORDER BY cm.created_at DESC
            LIMIT 10
        ");
        $stmt->execute();
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h2>Recent Messages:</h2>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Sender</th><th>Receiver</th><th>Item</th><th>Message</th><th>Read</th><th>Time</th></tr>";
        
        foreach ($messages as $msg) {
            echo "<tr>";
            echo "<td>{$msg['id']}</td>";
            echo "<td>{$msg['sender_name']}</td>";
            echo "<td>{$msg['receiver_name']}</td>";
            echo "<td>{$msg['item_name']}</td>";
            echo "<td>" . htmlspecialchars(substr($msg['message'], 0, 50)) . "...</td>";
            echo "<td>" . ($msg['is_read'] ? 'Yes' : 'No') . "</td>";
            echo "<td>{$msg['created_at']}</td>";
            echo "</tr>";
        }
        echo "</table>";
        
    } else {
        echo "<p style='color: red;'>❌ chat_messages table does not exist</p>";
        echo "<p>Please run the SQL from database/chat_messages.sql</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

echo "<h2>Test Links:</h2>";
echo "<a href='chat.php?item_id=I00008&other_user_id=U00002'>Test Chat (I00008 with U00002)</a><br>";
echo "<a href='index.php'>Back to Index</a><br>";
?> 