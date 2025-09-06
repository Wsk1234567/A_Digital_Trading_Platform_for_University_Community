<?php
session_start();

// For testing purposes, set a mock user session
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 'U00001';
}

require_once 'config/database.php';

$database = new Database();
$conn = $database->getConnection();

echo "<h1>Orders System Test</h1>";

try {
    // Test if orders table exists
    $stmt = $conn->prepare("SHOW TABLES LIKE 'orders'");
    $stmt->execute();
    $tableExists = $stmt->fetch();
    
    if ($tableExists) {
        echo "<p style='color: green;'>✅ orders table exists</p>";
        
        // Count orders
        $stmt = $conn->prepare("SELECT COUNT(*) FROM orders");
        $stmt->execute();
        $count = $stmt->fetchColumn();
        echo "<p>Total orders in database: $count</p>";
        
        // Show recent orders
        $stmt = $conn->prepare("
            SELECT o.*, 
                   i.item_name,
                   u1.first_name as buyer_name,
                   u2.first_name as seller_name
            FROM orders o
            JOIN items i ON o.item_id = i.id
            JOIN users u1 ON o.buyer_id = u1.id
            JOIN users u2 ON o.seller_id = u2.id
            ORDER BY o.created_at DESC
            LIMIT 10
        ");
        $stmt->execute();
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h2>Recent Orders:</h2>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Buyer</th><th>Seller</th><th>Item</th><th>Amount</th><th>Status</th><th>Time</th></tr>";
        
        foreach ($orders as $order) {
            echo "<tr>";
            echo "<td>{$order['id']}</td>";
            echo "<td>{$order['buyer_name']}</td>";
            echo "<td>{$order['seller_name']}</td>";
            echo "<td>{$order['item_name']}</td>";
            echo "<td>{$order['order_amount']} Coins</td>";
            echo "<td>{$order['order_status']}</td>";
            echo "<td>{$order['created_at']}</td>";
            echo "</tr>";
        }
        echo "</table>";
        
    } else {
        echo "<p style='color: red;'>❌ orders table does not exist</p>";
        echo "<p>Please run the SQL from database/orders.sql</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

echo "<h2>Test Links:</h2>";
echo "<a href='orders_history.php'>Orders History Page</a><br>";
echo "<a href='item-details.php?id=I00008'>Test Item Details (Make Order)</a><br>";
echo "<a href='index.php'>Back to Index</a><br>";
?> 