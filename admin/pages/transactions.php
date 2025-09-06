<?php
// Admin Transactions: show all payment transactions when buyers make payments

$transactions = [];
try {
    // Get transactions (orders where payment was made) - limit to latest 20
    $stmt = $db->prepare("
        SELECT o.*,
               i.item_name,
               i.item_image,
               i.category,
               bu.first_name AS buyer_first_name,
               bu.last_name AS buyer_last_name,
               bu.student_id AS buyer_student_id,
               su.first_name AS seller_first_name,
               su.last_name AS seller_last_name,
               su.student_id AS seller_student_id,
               bu_un.name AS buyer_university,
               su_un.name AS seller_university
        FROM orders o
        JOIN items i ON o.item_id = i.id
        JOIN users bu ON o.buyer_id = bu.id
        JOIN users su ON o.seller_id = su.id
        LEFT JOIN universities bu_un ON bu.university_id = bu_un.id
        LEFT JOIN universities su_un ON su.university_id = su_un.id
        WHERE o.order_status IN ('pending', 'completed')  -- Only orders where payment was made
        ORDER BY o.created_at DESC
        LIMIT 20
    ");
    $stmt->execute();
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log('Error loading transactions for admin: ' . $e->getMessage());
}

// Calculate transaction statistics
// Uncapped total transactions
$total_transactions = 0;
try {
    $stmt = $db->prepare("SELECT COUNT(*) AS c FROM orders WHERE order_status IN ('pending','completed')");
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_transactions = (int)($row['c'] ?? 0);
} catch (Exception $e) {
    error_log('Error counting transactions: ' . $e->getMessage());
}
$total_revenue = array_sum(array_column($transactions, 'order_amount'));
$pending_transactions = count(array_filter($transactions, function($t) {
    return $t['order_status'] === 'pending';
}));
$completed_transactions = count(array_filter($transactions, function($t) {
    return $t['order_status'] === 'completed';
}));
?>

<div class="stats-grid">
    <div class="stat-card transactions">
        <div class="stat-icon">
            <i class="fas fa-exchange-alt"></i>
        </div>
        <div class="stat-value"><?php echo $total_transactions; ?></div>
        <div class="stat-label">Total Transactions</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-clock"></i>
        </div>
        <div class="stat-value"><?php echo $pending_transactions; ?></div>
        <div class="stat-label">Pending Transactions</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-value"><?php echo $completed_transactions; ?></div>
        <div class="stat-label">Completed Transactions</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-coins"></i>
        </div>
        <div class="stat-value"><?php echo number_format($total_revenue, 0); ?></div>
        <div class="stat-label">Total Revenue (Coins)</div>
    </div>
</div>

<!-- Transactions Management Table -->
<div class="admin-table-container">
    <div class="admin-table-header">
        <h2>Payment Transactions (Latest 20)</h2>
    </div>
    <div class="admin-filters">
        <input type="text" class="search-input" data-table="transactions-table" data-endpoint="../process/admin_search_transactions.php" placeholder="Search by item name, buyer, or seller...">
        <select class="filter-select" data-table="transactions-table" data-column="4">
            <option value="all">All Statuses</option>
            <option value="pending">Pending</option>
            <option value="completed">Completed</option>
        </select>
        <select class="filter-select" data-table="transactions-table" data-column="5">
            <option value="all">All Categories</option>
            <option value="electronics">Electronics</option>
            <option value="books">Books</option>
            <option value="clothing">Clothing</option>
            <option value="food">Food</option>
            <option value="sports">Sports</option>
            <option value="furniture">Furniture</option>
            <option value="others">Others</option>
        </select>
    </div>
    <div class="table-responsive">
        <table class="admin-table" id="transactions-table">
            <thead>
                <tr>
                    <th>Transaction Details</th>
                    <th>Buyer</th>
                    <th>Seller</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Category</th>
                    <th>Payment Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transactions)): ?>
                    <tr>
                        <td colspan="8" style="text-align:center; padding:2rem; color:#666;">No transactions found</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transactions as $transaction): ?>
                        <tr>
                            <td>
                                <div class="transaction-info">
                                    <?php if ($transaction['item_image']): ?>
                                        <div class="item-image">
                                            <img src="../uploads/item_images/<?php echo htmlspecialchars($transaction['item_image']); ?>" 
                                                 alt="<?php echo htmlspecialchars($transaction['item_name']); ?>"
                                                 style="width:50px; height:50px; object-fit:cover; border-radius:6px;">
                                        </div>
                                    <?php endif; ?>
                                    <div class="transaction-details">
                                        <strong><?php echo htmlspecialchars($transaction['item_name']); ?></strong>
                                        <br><small>Transaction ID: <?php echo htmlspecialchars($transaction['id']); ?></small>
                                        <br><small><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($transaction['pickup_location']); ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($transaction['buyer_first_name'] . ' ' . $transaction['buyer_last_name']); ?></strong>
                                <br><small>ID: <?php echo htmlspecialchars($transaction['buyer_student_id']); ?></small>
                                <br><small><?php echo htmlspecialchars($transaction['buyer_university'] ?? 'N/A'); ?></small>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($transaction['seller_first_name'] . ' ' . $transaction['seller_last_name']); ?></strong>
                                <br><small>ID: <?php echo htmlspecialchars($transaction['seller_student_id']); ?></small>
                                <br><small><?php echo htmlspecialchars($transaction['seller_university'] ?? 'N/A'); ?></small>
                            </td>
                            <td>
                                <strong class="amount"><?php echo number_format($transaction['order_amount'], 0); ?> Coins</strong>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $transaction['order_status']; ?>">
                                    <?php echo ucfirst($transaction['order_status']); ?>
                                </span>
                            </td>
                            <td>
                                <span class="category-badge category-<?php echo $transaction['category']; ?>">
                                    <?php echo ucfirst($transaction['category']); ?>
                                </span>
                            </td>
                            <td>
                                <small><?php echo date('M d, Y H:i', strtotime($transaction['created_at'])); ?></small>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn btn-danger btn-sm" onclick="deleteTransaction('<?php echo $transaction['id']; ?>')" title="Delete Transaction">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function deleteTransaction(transactionId) {
    if (confirm('Are you sure you want to delete this transaction? This action cannot be undone.')) {
        // Send AJAX request to delete transaction
        fetch('../process/admin_delete_transaction.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                transaction_id: transactionId,
                action: 'delete'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Transaction deleted successfully!');
                location.reload();
            } else {
                alert('Error deleting transaction: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while deleting the transaction.');
        });
    }
}
</script>
