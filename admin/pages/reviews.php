<?php
// Admin Reviews: show seller ratings and received feedback from buyers

// Top sellers by average rating
$top_sellers = [];
$recent_ratings = [];

try {
	// Aggregate ratings per seller
	$stmt = $db->prepare("
		SELECT r.seller_id,
		       AVG(r.rating) AS avg_rating,
		       COUNT(*) AS rating_count,
		       su.first_name AS seller_first_name,
		       su.last_name AS seller_last_name
		FROM ratings r
		JOIN users su ON su.id = r.seller_id
		GROUP BY r.seller_id, su.first_name, su.last_name
		HAVING rating_count > 0
		ORDER BY avg_rating DESC, rating_count DESC
		LIMIT 10
	");
	$stmt->execute();
	$top_sellers = $stmt->fetchAll(PDO::FETCH_ASSOC);

	// Recent ratings list with buyer and seller names (limit to 20)
	$stmt = $db->prepare("
		SELECT r.rating_id,
		       r.seller_id,
		       r.buyer_id,
		       r.rating,
		       r.feedback,
		       r.created_at,
		       su.first_name AS seller_first_name,
		       su.last_name  AS seller_last_name,
		       bu.first_name AS buyer_first_name,
		       bu.last_name  AS buyer_last_name,
		       i.item_name
		FROM ratings r
		JOIN users su ON su.id = r.seller_id
		JOIN users bu ON bu.id = r.buyer_id
		JOIN items i ON i.id = r.item_id
		ORDER BY r.created_at DESC
		LIMIT 20
	");
	$stmt->execute();
	$recent_ratings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
	error_log('Error loading ratings for admin: ' . $e->getMessage());
}

// Uncapped totals for stats cards
$total_recent_ratings = 0;
try {
	$stmt = $db->prepare("SELECT COUNT(*) AS c FROM ratings");
	$stmt->execute();
	$row = $stmt->fetch(PDO::FETCH_ASSOC);
	$total_recent_ratings = (int)($row['c'] ?? 0);
} catch (Exception $e) { error_log('Error counting ratings: ' . $e->getMessage()); }

$total_top_sellers = 0;
try {
	$stmt = $db->prepare("SELECT COUNT(DISTINCT seller_id) AS c FROM ratings");
	$stmt->execute();
	$row = $stmt->fetch(PDO::FETCH_ASSOC);
	$total_top_sellers = (int)($row['c'] ?? 0);
} catch (Exception $e) { error_log('Error counting top sellers: ' . $e->getMessage()); }
?>

<div class="stats-grid">
	<div class="stat-card reviews">
		<div class="stat-icon">
			<i class="fas fa-star"></i>
		</div>
		<div class="stat-value"><?php echo $total_recent_ratings; ?></div>
		<div class="stat-label">Total Ratings</div>
	</div>
	<div class="stat-card top-sellers">
		<div class="stat-icon">
			<i class="fas fa-user-check"></i>
		</div>
		<div class="stat-value"><?php echo $total_top_sellers; ?></div>
		<div class="stat-label">Top Rated Sellers</div>
	</div>
</div>

<!-- Top Sellers Table -->
<div class="admin-table-container" style="margin-bottom: 2rem;">
	<div class="admin-table-header">
		<h2>Top Rated Sellers</h2>
	</div>
	<div class="table-responsive">
		<table class="admin-table" id="top-sellers-table">
			<thead>
				<tr>
					<th>Seller</th>
					<th>Average Rating</th>
					<th>Total Ratings</th>
				</tr>
			</thead>
			<tbody>
				<?php if (empty($top_sellers)): ?>
					<tr>
						<td colspan="3" style="text-align:center; padding:2rem; color:#666;">No seller ratings yet</td>
					</tr>
				<?php else: ?>
					<?php foreach ($top_sellers as $s): ?>
						<tr>
							<td>
								<strong><?php echo htmlspecialchars($s['seller_first_name'] . ' ' . $s['seller_last_name']); ?></strong>
								<br><small>ID: <?php echo htmlspecialchars($s['seller_id']); ?></small>
							</td>
							<td>
								<span class="rating-value" title="Average rating">
									<?php echo number_format((float)$s['avg_rating'], 2); ?> / 5
								</span>
							</td>
							<td><?php echo (int)$s['rating_count']; ?></td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</div>

<!-- Recent Ratings Table -->
<div class="admin-table-container">
	<div class="admin-table-header">
		<h2>Recent Ratings & Feedback (Latest 20)</h2>
	</div>
	<div class="admin-filters">
		<input type="text" class="search-input" data-table="recent-ratings-table" placeholder="Search by seller, buyer, or feedback...">
	</div>
	<div class="table-responsive">
		<table class="admin-table" id="recent-ratings-table">
			<thead>
				<tr>
					<th>Seller</th>
					<th>Buyer</th>
					<th>Item</th>
					<th>Rating</th>
					<th>Feedback</th>
					<th>Date</th>
					<th>Actions</th>
				</tr>
			</thead>
			<tbody>
				<?php if (empty($recent_ratings)): ?>
					<tr>
						<td colspan="7" style="text-align:center; padding:2rem; color:#666;">No ratings found</td>
					</tr>
				<?php else: ?>
					<?php foreach ($recent_ratings as $r): ?>
						<tr>
							<td>
								<strong><?php echo htmlspecialchars($r['seller_first_name'] . ' ' . $r['seller_last_name']); ?></strong>
								<br><small>ID: <?php echo htmlspecialchars($r['seller_id']); ?></small>
							</td>
							<td>
								<?php echo htmlspecialchars($r['buyer_first_name'] . ' ' . $r['buyer_last_name']); ?>
								<br><small>ID: <?php echo htmlspecialchars($r['buyer_id']); ?></small>
							</td>
							<td>
								<small><?php echo htmlspecialchars($r['item_name']); ?></small>
							</td>
							<td>
								<span class="status-badge" style="background:#fff3cd;color:#856404;">
									<?php echo (int)$r['rating']; ?> / 5
								</span>
							</td>
							<td style="max-width:300px;">
								<?php echo htmlspecialchars($r['feedback'] ?? 'No feedback provided'); ?>
							</td>
							<td><?php echo date('M d, Y H:i', strtotime($r['created_at'])); ?></td>
							<td>
								<button class="btn btn-danger btn-sm" onclick="adminFunctions.deleteRating('<?php echo $r['rating_id']; ?>')" title="Delete inappropriate review">
									<i class="fas fa-trash"></i> Delete
								</button>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</div>
