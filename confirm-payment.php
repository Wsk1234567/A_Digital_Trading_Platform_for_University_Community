<?php
session_start();

if (!isset($_SESSION['user_id'])) {
	header('Location: login.php');
	exit;
}

require_once 'config/database.php';

$item_id = isset($_GET['item_id']) ? $_GET['item_id'] : '';
$seller_id = isset($_GET['seller_id']) ? $_GET['seller_id'] : '';

if ($item_id === '' || $seller_id === '') {
	header('Location: index.php');
	exit;
}

$database = new Database();
$conn = $database->getConnection();

$item = null;
$seller = null;
$buyer = null;
$order = null;

try {
	// Fetch item
	$stmt = $conn->prepare("\n\t\tSELECT * FROM items WHERE id = :item_id AND status = 'active'\n\t");
	$stmt->bindParam(':item_id', $item_id);
	$stmt->execute();
	$item = $stmt->fetch(PDO::FETCH_ASSOC);
	if (!$item) {
		header('Location: index.php');
		exit;
	}

	// Fetch seller
	$stmt = $conn->prepare("SELECT id, first_name, last_name, profile_picture, email FROM users WHERE id = :id");
	$stmt->bindParam(':id', $seller_id);
	$stmt->execute();
	$seller = $stmt->fetch(PDO::FETCH_ASSOC);
	if (!$seller) {
		header('Location: index.php');
		exit;
	}

	// Fetch buyer
	$stmt = $conn->prepare("SELECT id, first_name, last_name, profile_picture, uni_coins FROM users WHERE id = :id");
	$stmt->bindParam(':id', $_SESSION['user_id']);
	$stmt->execute();
	$buyer = $stmt->fetch(PDO::FETCH_ASSOC);

	// Ensure active order exists (only pending considered active)
	$stmt = $conn->prepare("\n\t\tSELECT * FROM orders\n\t\tWHERE item_id = :item_id AND buyer_id = :buyer_id AND seller_id = :seller_id\n\t\tAND order_status = 'pending'\n\t\tORDER BY created_at DESC\n\t\tLIMIT 1\n\t");
	$stmt->bindParam(':item_id', $item_id);
	$stmt->bindParam(':buyer_id', $_SESSION['user_id']);
	$stmt->bindParam(':seller_id', $seller_id);
	$stmt->execute();
	$order = $stmt->fetch(PDO::FETCH_ASSOC);
	if (!$order) {
		header('Location: index.php');
		exit;
	}

} catch (PDOException $e) {
	error_log('Confirm payment load error: ' . $e->getMessage());
	header('Location: index.php');
	exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Confirm Payment - UniTrade</title>
	<link rel="stylesheet" href="assets/css/style.css">
	<link rel="stylesheet" href="assets/css/confirm-payment.css">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
	<?php include 'includes/navbar.php'; ?>

	<div class="confirm-container"
		data-item-id="<?php echo htmlspecialchars($item_id); ?>"
		data-seller-id="<?php echo htmlspecialchars($seller_id); ?>"
		data-order-id="<?php echo htmlspecialchars($order['id']); ?>"
		data-amount="<?php echo htmlspecialchars($order['order_amount']); ?>">
		<div class="card">
			<div class="stepper">
				<div class="step active" data-step="1">
					<div class="circle">1</div>
					<div class="label">Payment Info</div>
				</div>
				<div class="divider"></div>
				<div class="step" data-step="2">
					<div class="circle">2</div>
					<div class="label">Confirm Payment</div>
				</div>
			</div>

			<div class="steps-content">
				<!-- Step 1: Payment Info -->
				<div class="step-content active" id="step-1">
					<h2><i class="fas fa-receipt"></i> Payment Information</h2>
					<div class="info-grid">
						<div class="info-card">
							<h3><i class="fas fa-box"></i> Item Details</h3>
							<div class="info-row">
								<div class="thumb">
									<img src="<?php echo ($item['item_image'] && $item['item_image'] !== 'default-product.jpg') ? ('uploads/item_images/' . htmlspecialchars($item['item_image'])) : 'assets/images/default-product.jpg'; ?>" alt="Item">
								</div>
								<div class="meta">
									<div class="title"><?php echo htmlspecialchars($item['item_name']); ?></div>
									<div class="price"><i class="fas fa-coins"></i> <?php echo number_format($order['order_amount'], 0); ?> Coins</div>
									<div class="pickup"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($item['pickup_point']); ?></div>
								</div>
							</div>
						</div>
						<div class="info-card">
							<h3><i class="fas fa-user"></i> Seller Details</h3>
							<div class="seller-row">
								<div class="avatar">
									<img src="<?php echo ($seller['profile_picture'] && $seller['profile_picture'] !== 'default-avatar.png') ? ('uploads/profile_pictures/' . htmlspecialchars($seller['profile_picture'])) : 'assets/images/default-avatar.png'; ?>" alt="Seller">
								</div>
								<div class="meta">
									<div class="name"><?php echo htmlspecialchars($seller['first_name'] . ' ' . $seller['last_name']); ?></div>
									<div class="email"><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($seller['email']); ?></div>
								</div>
							</div>
						</div>
					</div>
					<div class="actions">
						<button class="btn btn-primary next-btn" id="to-step-2">Next</button>
					</div>
				</div>

				<!-- Step 2: Confirm Payment -->
				<div class="step-content" id="step-2">
					<h2><i class="fas fa-shield-alt"></i> Confirm Payment</h2>
					<div class="warning">
						<i class="fas fa-exclamation-triangle"></i>
						Please make sure you have received the item before confirming the payment. UniTrade is not responsible for any disputes.
					</div>
					<div class="summary">
						<div class="row">
							<span>Total Amount</span>
							<strong><i class="fas fa-coins"></i> <?php echo number_format($order['order_amount'], 0); ?> Coins</strong>
						</div>
						<div class="row">
							<span>Your Balance</span>
							<strong><i class="fas fa-wallet"></i> <?php echo number_format($buyer['uni_coins'], 0); ?> Coins</strong>
						</div>
					</div>
					<div class="actions">
						<button class="btn btn-secondary prev-btn" id="back-to-1">Back</button>
						<button class="btn btn-primary confirm-btn" id="open-password-modal">Confirm</button>
					</div>
				</div>
			</div>
		</div>
	</div>

	<!-- Password Modal -->
	<div id="password-modal" class="modal">
		<div class="modal-content">
			<div class="modal-header">
				<h3><i class="fas fa-lock"></i> Enter Your Password</h3>
			</div>
			<div class="modal-body">
				<label for="payment-password" class="input-label">For your security, please confirm your account password</label>
				<div class="password-field">
					<i class="fas fa-shield-alt left-icon"></i>
					<input type="password" id="payment-password" placeholder="Enter password" maxlength="100">
					<button type="button" class="toggle-password" id="toggle-password" aria-label="Show password"><i class="fas fa-eye"></i></button>
				</div>
				<p class="password-hint"><i class="fas fa-info-circle"></i> Please be cautious with money transfers. Follow the principle of cash-on-delivery: only confirm payment after receiving the item.</p>
			</div>
			<div class="modal-footer">
				<button class="btn btn-secondary" id="cancel-password">Cancel</button>
				<button class="btn btn-primary" id="confirm-payment">Confirm Payment</button>
			</div>
		</div>
	</div>

	<script src="assets/js/confirm-payment.js"></script>
</body>
</html>
