<?php
$users = [];
try {
	$stmt = $db->prepare("
		SELECT u.*, un.name as university_name 
		FROM users u 
		LEFT JOIN universities un ON u.university_id = un.id 
		ORDER BY u.created_at DESC
		LIMIT 20
	");
	$stmt->execute();
	$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { error_log("Error getting users: " . $e->getMessage()); }
?>

<div class="admin-filters">
	<input type="text" class="search-input" data-table="users-table" data-endpoint="../process/admin_search_users.php" placeholder="Search by name, email, or student ID...">
</div>

<div class="admin-table-container">
	<div class="admin-table-header">
		<h2>Users (Latest 20)</h2>
		<div class="results-note" style="color:#6c757d"></div>
	</div>
	<div class="table-responsive">
		<table class="admin-table" id="users-table">
			<thead>
				<tr>
					<th>User Info</th>
					<th>Contact</th>
					<th>University</th>
					<th>Wallets</th>
					<th>Status</th>
					<th>Actions</th>
				</tr>
			</thead>
			<tbody>
				<?php if (empty($users)): ?>
					<tr><td colspan="6" style="text-align: center; padding: 3rem;">No users found</td></tr>
				<?php else: ?>
					<?php foreach ($users as $user): ?>
						<tr>
							<td>
								<strong><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></strong>
								<br><small>ID: <?php echo htmlspecialchars($user['student_id']); ?></small>
								<br><small>Joined: <?php echo date('M d, Y', strtotime($user['created_at'])); ?></small>
							</td>
							<td>
								<div class="contact-info">
									<div><?php echo htmlspecialchars($user['email']); ?></div>
								</div>
							</td>
							<td><span class="university-name"><?php echo htmlspecialchars($user['university_name'] ?? 'N/A'); ?></span></td>
							<td>
								<div class="wallet-info">
									<div class="coins"><i class="fas fa-coins"></i> <?php echo $user['uni_coins'] ?? 0; ?> Coins</div>
									<?php if (isset($user['seller_wallet']) && $user['seller_wallet'] > 0): ?>
										<div class="seller-wallet"><i class="fas fa-wallet"></i> RM <?php echo number_format($user['seller_wallet'], 2); ?></div>
									<?php endif; ?>
								</div>
							</td>
							<td><span class="status-badge status-<?php echo $user['is_admin'] ? 'admin' : 'user'; ?>"><?php echo $user['is_admin'] ? 'Admin' : 'User'; ?></span></td>
							<td>
								<div class="action-buttons">
									<button class="btn btn-primary btn-sm" onclick="viewUserDetails('<?php echo $user['id']; ?>')"><i class="fas fa-eye"></i> View</button>
									<button class="btn btn-secondary btn-sm" onclick="editUser('<?php echo $user['id']; ?>')"><i class="fas fa-edit"></i> Edit</button>
									<?php if (!$user['is_admin']): ?>
										<button class="btn btn-danger btn-sm" onclick="adminFunctions.deleteUser('<?php echo $user['id']; ?>')"><i class="fas fa-trash"></i> Delete</button>
									<?php endif; ?>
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
function viewUserDetails(userId) { alert('View user details for ID: ' + userId); }
function editUser(userId) { alert('Edit user for ID: ' + userId); }
</script>
