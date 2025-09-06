document.addEventListener('DOMContentLoaded', () => {
	const root = document.getElementById('item-details-root');
	if (!root) return;

	const itemId = root.dataset.itemId;
	const sellerId = root.dataset.sellerId;
	const buyerId = root.dataset.buyerId;
	const price = root.dataset.itemPrice;
	const pickup = root.dataset.pickupPoint;

	let imageFiles = [];
	try {
		imageFiles = JSON.parse(root.dataset.images || '[]');
	} catch {}

	let currentImageIndex = 0;
	const mainImage = document.getElementById('main-image');
	const prevBtn = document.getElementById('image-prev');
	const nextBtn = document.getElementById('image-next');
	const currentImageEl = document.getElementById('current-image');

	function updateImage() {
		const file = imageFiles[currentImageIndex];
		if (!mainImage) return;
		mainImage.src = (file && file !== 'default-product.jpg')
			? ('uploads/item_images/' + file)
			: 'assets/images/default-product.jpg';
		if (currentImageEl) currentImageEl.textContent = String(currentImageIndex + 1);
	}

	function changeImage(delta) {
		if (!imageFiles.length) return;
		currentImageIndex = (currentImageIndex + delta + imageFiles.length) % imageFiles.length;
		updateImage();
	}

	if (prevBtn) prevBtn.addEventListener('click', () => changeImage(-1));
	if (nextBtn) nextBtn.addEventListener('click', () => changeImage(1));
	if (imageFiles.length) updateImage();

	const makeOrderBtn = document.getElementById('make-order-btn');
	const loadingOverlay = document.getElementById('loading-overlay');
	const successMsg = document.getElementById('success-message');
	const closeSuccessBtn = document.getElementById('close-success-btn');
	const contactSellerBtn = document.getElementById('contact-seller-btn');

	async function makeOrder() {
		if (!itemId || !sellerId || !buyerId) return;
		if (loadingOverlay) loadingOverlay.style.display = 'flex';
		try {
			const form = new FormData();
			form.append('buyer_id', buyerId);
			form.append('seller_id', sellerId);
			form.append('item_id', itemId);
			form.append('order_amount', price || '0');
			form.append('pickup_location', pickup || '');
			form.append('notes', 'Order created from item details page');

			const res = await fetch('process/create_order.php', { method: 'POST', body: form });
			const data = await res.json();
			if (!data.success) throw new Error(data.message || 'Failed to create order');

			await new Promise(r => setTimeout(r, 3000));
			if (loadingOverlay) loadingOverlay.style.display = 'none';
			if (successMsg) successMsg.style.display = 'flex';
			if (typeof window.loadOrdersCount === 'function') window.loadOrdersCount();
		} catch (e) {
			alert('Failed to create order: ' + e.message);
			if (loadingOverlay) loadingOverlay.style.display = 'none';
		}
	}

	function goToChat() {
		if (!itemId || !sellerId) return;
		window.location.href = `chat.php?item_id=${encodeURIComponent(itemId)}&other_user_id=${encodeURIComponent(sellerId)}`;
	}

	function closeSuccess() {
		if (successMsg) successMsg.style.display = 'none';
	}

	if (makeOrderBtn) makeOrderBtn.addEventListener('click', makeOrder);
	if (contactSellerBtn) contactSellerBtn.addEventListener('click', goToChat);
	if (closeSuccessBtn) closeSuccessBtn.addEventListener('click', closeSuccess);
});


