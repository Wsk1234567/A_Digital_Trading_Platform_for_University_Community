<?php
// Admin Items: show and manage all marketplace items

$items = [];
try {
	// Get items with seller info and category details (limit to 20)
	$stmt = $db->prepare("
		SELECT i.*, 
		       u.first_name AS seller_first_name,
		       u.last_name AS seller_last_name,
		       u.student_id AS seller_student_id,
		       un.name AS university_name
		FROM items i
		JOIN users u ON i.seller_id = u.id
		LEFT JOIN universities un ON u.university_id = un.id
		ORDER BY i.created_at DESC
		LIMIT 20
	");
	$stmt->execute();
	$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
	error_log('Error loading items for admin: ' . $e->getMessage());
}

// Get total items count (uncapped)
$total_items = 0;
try {
	$stmt = $db->prepare("SELECT COUNT(*) AS c FROM items");
	$stmt->execute();
	$row = $stmt->fetch(PDO::FETCH_ASSOC);
	$total_items = (int)($row['c'] ?? 0);
} catch (Exception $e) {
	error_log('Error counting items for admin: ' . $e->getMessage());
}

// Get category counts for stats
$category_stats = [];
try {
	$stmt = $db->prepare("
		SELECT category, COUNT(*) as count
		FROM items
		GROUP BY category
		ORDER BY count DESC
	");
	$stmt->execute();
	$category_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
	error_log('Error loading category stats: ' . $e->getMessage());
}
?>

<div class="stats-grid">
	<div class="stat-card items">
		<div class="stat-icon">
			<i class="fas fa-box"></i>
		</div>
		<div class="stat-value"><?php echo $total_items; ?></div>
		<div class="stat-label">Recent Items</div>
	</div>
	<div class="stat-card">
		<div class="stat-icon">
			<i class="fas fa-tags"></i>
		</div>
		<div class="stat-value"><?php echo count($category_stats); ?></div>
		<div class="stat-label">Categories</div>
	</div>
</div>

<!-- Items Management Table -->
<div class="admin-table-container">
	<div class="admin-table-header">
		<h2>Marketplace Items (Latest 20)</h2>
	</div>
	<div class="admin-filters">
		<input type="text" class="search-input" data-table="items-table" data-endpoint="../process/admin_search_items.php" placeholder="Search by item name, seller, or category...">
		<select class="filter-select" data-table="items-table" data-column="4">
			<option value="all">All Categories</option>
			<?php foreach ($category_stats as $cat): ?>
				<option value="<?php echo htmlspecialchars($cat['category']); ?>">
					<?php echo ucfirst(htmlspecialchars($cat['category'])); ?> (<?php echo $cat['count']; ?>)
				</option>
			<?php endforeach; ?>
		</select>
		<select class="filter-select" data-table="items-table" data-column="5">
			<option value="all">All Status</option>
			<option value="active">Active</option>
			<option value="sold">Sold</option>
			<option value="inactive">Inactive</option>
		</select>
	</div>
	<div class="table-responsive">
		<table class="admin-table" id="items-table">
			<thead>
				<tr>
					<th>Item Details</th>
					<th>Seller</th>
					<th>Price</th>
					<th>Category</th>
					<th>Status</th>
					<th>Actions</th>
				</tr>
			</thead>
			<tbody>
				<?php if (empty($items)): ?>
					<tr>
						<td colspan="6" style="text-align:center; padding:2rem; color:#666;">No items found</td>
					</tr>
				<?php else: ?>
					<?php foreach ($items as $item): ?>
						<tr>
							<td>
								<div class="item-info">
									<?php if ($item['item_image']): ?>
										<div class="item-image">
											<img src="../uploads/item_images/<?php echo htmlspecialchars($item['item_image']); ?>" 
												 alt="<?php echo htmlspecialchars($item['item_name']); ?>"
												 style="width:60px; height:60px; object-fit:cover; border-radius:8px;">
										</div>
									<?php endif; ?>
									<div class="item-details">
										<strong><?php echo htmlspecialchars($item['item_name']); ?></strong>
										<br><small><?php echo htmlspecialchars(substr($item['item_description'], 0, 100)) . (strlen($item['item_description']) > 100 ? '...' : ''); ?></small>
										<br><small><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($item['pickup_point']); ?></small>
									</div>
								</div>
							</td>
							<td>
								<strong><?php echo htmlspecialchars($item['seller_first_name'] . ' ' . $item['seller_last_name']); ?></strong>
								<br><small>ID: <?php echo htmlspecialchars($item['seller_student_id']); ?></small>
								<br><small><?php echo htmlspecialchars($item['university_name'] ?? 'N/A'); ?></small>
							</td>
							<td>
								<strong class="price"><?php echo number_format($item['item_price'], 0); ?> Coins</strong>
								<br><small>Condition: <?php echo ucfirst(str_replace('_', ' ', $item['condition_status'] ?? 'N/A')); ?></small>
							</td>
							<td>
								<span class="category-badge category-<?php echo $item['category']; ?>">
									<?php echo ucfirst($item['category']); ?>
								</span>
							</td>
							<td>
								<span class="status-badge status-<?php echo $item['status']; ?>">
									<?php echo ucfirst($item['status']); ?>
								</span>
							</td>
							<td>
								<div class="action-buttons">
									<button class="btn btn-primary btn-sm" onclick="viewItemDetails('<?php echo $item['id']; ?>')" title="View Details">
										<i class="fas fa-eye"></i>
									</button>
									<button class="btn btn-secondary btn-sm" onclick="editItem('<?php echo $item['id']; ?>')" title="Edit Item">
										<i class="fas fa-edit"></i>
									</button>
									<button class="btn btn-danger btn-sm" onclick="adminFunctions.deleteItem('<?php echo $item['id']; ?>')" title="Delete Item">
										<i class="fas fa-trash"></i>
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
function viewItemDetails(itemId) {
	// Open a modal or redirect to item details page
	window.open('../item-details.php?id=' + itemId, '_blank');
}

function editItem(itemId) {
	// Redirect to edit item page
	window.location.href = '../edit-item.php?id=' + itemId;
}

// Remove deactivateItem function since we don't need it anymore
</script>
