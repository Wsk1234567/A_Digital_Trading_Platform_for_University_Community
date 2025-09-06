<?php
// Admin Orders: show and manage all marketplace orders

$orders = [];
try {
	// Get orders with buyer, seller, and item info (limit to 20)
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
		ORDER BY o.created_at DESC
		LIMIT 20
	");
	$stmt->execute();
	$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
	error_log('Error loading orders for admin: ' . $e->getMessage());
}

// Get total orders count (uncapped)
$total_orders = 0;
try {
	$stmt = $db->prepare("SELECT COUNT(*) AS c FROM orders");
	$stmt->execute();
	$row = $stmt->fetch(PDO::FETCH_ASSOC);
	$total_orders = (int)($row['c'] ?? 0);
} catch (Exception $e) {
	error_log('Error counting orders: ' . $e->getMessage());
}
// Get order status counts for stats
$status_stats = [];
try {
	$stmt = $db->prepare("
		SELECT order_status, COUNT(*) as count
		FROM orders
		WHERE order_status IN ('pending', 'completed')
		GROUP BY order_status
		ORDER BY count DESC
	");
	$stmt->execute();
	$status_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
	error_log('Error loading status stats: ' . $e->getMessage());
}

// Calculate total revenue and completed orders
$total_revenue = array_sum(array_column($orders, 'order_amount'));
$completed_orders = array_filter($orders, function($order) {
	return $order['order_status'] === 'completed';
});
$completed_count = count($completed_orders);
$pending_count = count(array_filter($orders, function($order) {
	return $order['order_status'] === 'pending';
}));
?>

<div class="stats-grid">
	<div class="stat-card orders">
		<div class="stat-icon">
			<i class="fas fa-shopping-cart"></i>
		</div>
		<div class="stat-value"><?php echo $total_orders; ?></div>
		<div class="stat-label">Total Orders</div>
	</div>
	<div class="stat-card">
		<div class="stat-icon">
			<i class="fas fa-clock"></i>
		</div>
		<div class="stat-value"><?php echo $pending_count; ?></div>
		<div class="stat-label">Pending Orders</div>
	</div>
	<div class="stat-card">
		<div class="stat-icon">
			<i class="fas fa-check-circle"></i>
		</div>
		<div class="stat-value"><?php echo $completed_count; ?></div>
		<div class="stat-label">Completed Orders</div>
	</div>
</div>

<!-- Orders Management Table -->
<div class="admin-table-container">
	<div class="admin-table-header">
		<h2>Marketplace Orders (Latest 20)</h2>
	</div>
	<div class="admin-filters">
		<input type="text" class="search-input" data-table="orders-table" data-endpoint="../process/admin_search_orders.php" placeholder="Search by item name, buyer, or seller...">
		<select class="filter-select" data-table="orders-table" data-column="4">
			<option value="all">All Statuses</option>
			<option value="pending">Pending</option>
			<option value="completed">Completed</option>
		</select>
		<select class="filter-select" data-table="orders-table" data-column="5">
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
		<table class="admin-table" id="orders-table">
			<thead>
				<tr>
					<th>Order Details</th>
					<th>Buyer</th>
					<th>Seller</th>
					<th>Amount</th>
					<th>Status</th>
					<th>Category</th>
					<th>Actions</th>
				</tr>
			</thead>
			<tbody>
				<?php if (empty($orders)): ?>
					<tr>
						<td colspan="7" style="text-align:center; padding:2rem; color:#666;">No orders found</td>
					</tr>
				<?php else: ?>
					<?php foreach ($orders as $order): ?>
						<tr>
							<td>
								<div class="order-info">
									<?php if ($order['item_image']): ?>
										<div class="item-image">
											<img src="../uploads/item_images/<?php echo htmlspecialchars($order['item_image']); ?>" 
												 alt="<?php echo htmlspecialchars($order['item_name']); ?>"
												 style="width:50px; height:50px; object-fit:cover; border-radius:6px;">
										</div>
									<?php endif; ?>
									<div class="order-details">
										<strong><?php echo htmlspecialchars($order['item_name']); ?></strong>
										<br><small>Order ID: <?php echo htmlspecialchars($order['id']); ?></small>
										<br><small><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($order['pickup_location']); ?></small>
										<?php if ($order['pickup_time']): ?>
											<br><small><i class="fas fa-clock"></i> <?php echo date('M d, Y H:i', strtotime($order['pickup_time'])); ?></small>
										<?php endif; ?>
									</div>
								</div>
							</td>
							<td>
								<strong><?php echo htmlspecialchars($order['buyer_first_name'] . ' ' . $order['buyer_last_name']); ?></strong>
								<br><small>ID: <?php echo htmlspecialchars($order['buyer_student_id']); ?></small>
								<br><small><?php echo htmlspecialchars($order['buyer_university'] ?? 'N/A'); ?></small>
							</td>
							<td>
								<strong><?php echo htmlspecialchars($order['seller_first_name'] . ' ' . $order['seller_last_name']); ?></strong>
								<br><small>ID: <?php echo htmlspecialchars($order['seller_student_id']); ?></small>
								<br><small><?php echo htmlspecialchars($order['seller_university'] ?? 'N/A'); ?></small>
							</td>
							<td>
								<strong class="amount"><?php echo number_format($order['order_amount'], 0); ?> Coins</strong>
								<br><small>Created: <?php echo date('M d, Y', strtotime($order['created_at'])); ?></small>
							</td>
							<td>
								<span class="status-badge status-<?php echo $order['order_status']; ?>">
									<?php echo ucfirst($order['order_status']); ?>
								</span>
							</td>
							<td>
								<span class="category-badge category-<?php echo $order['category']; ?>">
									<?php echo ucfirst($order['category']); ?>
								</span>
							</td>
							<td>
								<div class="action-buttons">
									<?php if ($order['order_status'] === 'pending'): ?>
										<button class="btn btn-success btn-sm" onclick="completeOrder('<?php echo $order['id']; ?>')" title="Mark Complete">
											<i class="fas fa-check"></i> Complete
										</button>
									<?php endif; ?>
									<button class="btn btn-danger btn-sm" onclick="adminFunctions.deleteOrder('<?php echo $order['id']; ?>')" title="Delete Order">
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
function completeOrder(orderId) {
	if (confirm('Are you sure you want to mark this order as completed?')) {
		// Send AJAX request to complete order
		fetch('../process/admin_complete_order.php', {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
			},
			body: JSON.stringify({
				order_id: orderId,
				action: 'complete'
			})
		})
		.then(response => response.json())
		.then(data => {
			if (data.success) {
				alert('Order marked as completed!');
				location.reload();
			} else {
				alert('Error completing order: ' + data.message);
			}
		})
		.catch(error => {
			console.error('Error:', error);
			alert('An error occurred while completing the order.');
		});
	}
}
</script>
