/**
 * NAVBAR.JS - 导航栏交互功能模块
 * 
 * 这个文件负责处理网站顶部导航栏的所有交互功能，包括：
 * 
 * 🚨 通知系统 (Notifications System)
 * - 实时加载用户通知
 * - 显示未读通知数量
 * - 通知点击处理和状态更新
 * - 通知下拉菜单的显示/隐藏
 * 
 * 📋 订单徽章 (Orders Badge)
 * - 实时更新待处理订单数量
 * - 订单状态变化时自动刷新
 * 
 * 💰 钱包充值 (Wallet Top-up)
 * - 点击钱包显示充值弹窗
 * - 充值包选择和确认
 * - 充值成功后更新余额显示
 * 
 * 🔄 实时更新功能
 * - 定期刷新通知和订单数据
 * - 用户操作后的即时反馈
 * 
 * 技术特点：
 * - 使用现代ES6+语法 (async/await, fetch API)
 * - 事件委托和动态事件绑定
 * - 响应式UI更新
 * - 错误处理和用户反馈
 * 
 * 作者: UniTrade Development Team
 * 版本: 1.0
 * 最后更新: 2024
 */

// Navbar interactions: notifications, orders badge, and wallet top-up

document.addEventListener('DOMContentLoaded', function() {
	// ========================= Notifications =========================
	const notificationIcon = document.getElementById('notification-icon');
	const notificationDropdown = document.getElementById('notification-dropdown');
	const notificationBadge = document.getElementById('notification-badge');
	const notificationList = document.getElementById('notification-list');

	let notifications = [];
	let unreadCount = 0;

	// Keep this block active for wallet top-up behavior, but disable its legacy
	// notification handlers to avoid double-binding with the newer implementation below.

	if (false && notificationIcon && notificationDropdown) {
		notificationIcon.addEventListener('click', function(e) {
			e.preventDefault();
			e.stopPropagation();
			notificationDropdown.classList.toggle('show');
			loadNotifications();
		});

		// Make the whole container clickable as a fallback
		const notificationContainer = notificationIcon.closest('.notification-container');
		if (notificationContainer) {
			notificationContainer.addEventListener('click', function(ev) {
				if (!notificationDropdown.classList.contains('show')) {
					notificationDropdown.classList.add('show');
					loadNotifications();
				}
				ev.stopPropagation();
			});
		}

		document.addEventListener('click', function(e) {
			if (!notificationIcon.contains(e.target) && !notificationDropdown.contains(e.target)) {
				notificationDropdown.classList.remove('show');
			}
		});
	}

	async function loadNotifications() {
		if (!notificationList) return;
		try {
			const response = await fetch('process/get_notifications.php');
			const data = await response.json();
			if (data.success) {
				notifications = data.notifications || [];
				unreadCount = data.unread_count || 0;
				if (notificationBadge) {
					if (unreadCount > 0) {
						notificationBadge.textContent = '';
						notificationBadge.style.display = 'block';
					} else {
						notificationBadge.style.display = 'none';
					}
				}
				renderNotifications();
			}
		} catch (error) {
			console.error('Error loading notifications:', error);
		}
	}

	function renderNotifications() {
		if (!notificationList) return;
		if (!notifications || notifications.length === 0) {
			notificationList.innerHTML = '<div class="no-notifications">No notifications</div>';
			return;
		}
		notificationList.innerHTML = notifications.map(notification => `
			<div class="notification-item ${notification.is_read ? 'read' : 'unread'}" data-id="${notification.id}">
				<div class="notification-content">
					<div class="notification-title">${notification.title}</div>
					<div class="notification-message">${notification.message}</div>
					<div class="notification-time">${formatTime(notification.created_at)}</div>
				</div>
				${notification.sender_id ? `
					<div class="notification-sender">
						<img src="${notification.profile_picture && notification.profile_picture !== 'default-avatar.png' ? 
							'uploads/profile_pictures/' + notification.profile_picture : 
							'assets/images/default-avatar.png'}" alt="Sender">
					</div>
				` : ''}
			</div>
		`).join('');

		notificationList.querySelectorAll('.notification-item').forEach(item => {
			item.addEventListener('click', function() {
				const notificationId = this.dataset.id;
				const notification = notifications.find(n => String(n.id) === String(notificationId));
				if (notification) {
					markNotificationAsRead(notificationId);
					this.classList.remove('unread');
					this.classList.add('read');
					if (notification.notification_type === 'new_message' || notification.notification_type === 'new_order') {
						window.location.href = `chat.php?item_id=${notification.item_id}&other_user_id=${notification.sender_id}`;
					}
				}
			});
		});
	}

	async function markNotificationAsRead(notificationId) {
		try {
			const formData = new FormData();
			formData.append('notification_id', notificationId);
			await fetch('process/mark_notification_read.php', { method: 'POST', body: formData });
			if (typeof unreadCount === 'number') {
				unreadCount = Math.max(0, unreadCount - 1);
				if (notificationBadge) {
					if (unreadCount > 0) {
						notificationBadge.textContent = '';
						notificationBadge.style.display = 'block';
					} else {
						notificationBadge.style.display = 'none';
					}
				}
			}
		} catch (error) {
			console.error('Error marking notification as read:', error);
		}
	}

	function formatTime(timestamp) {
		const date = new Date(timestamp);
		const now = new Date();
		const diff = now - date;
		const minutes = Math.floor(diff / 60000);
		const hours = Math.floor(diff / 3600000);
		const days = Math.floor(diff / 86400000);
		if (minutes < 1) return 'Just now';
		if (minutes < 60) return `${minutes}m ago`;
		if (hours < 24) return `${hours}h ago`;
		if (days < 7) return `${days}d ago`;
		return date.toLocaleDateString();
	}

	// Initial load and interval for notifications
	loadNotifications();
	setInterval(loadNotifications, 30000);

	// ========================= Orders Badge (disabled) =========================
	const ordersBadge = document.getElementById('orders-badge');
	if (ordersBadge) {
		ordersBadge.style.display = 'none';
	}

	// ========================= Wallet Top-up =========================
	const walletDisplay = document.querySelector('.wallet-display');
	const overlay = document.getElementById('topup-overlay');
	const confirmOverlay = document.getElementById('topup-confirm-overlay');
	const nextBtn = document.getElementById('topup-next');
	const cancelBtn = document.getElementById('topup-cancel');
	const confirmCoinsSpan = document.getElementById('confirm-coins');
	const confirmBaseSpan = document.getElementById('confirm-base');
	const confirmFeeRateSpan = document.getElementById('confirm-fee-rate');
	const confirmFeeAmountSpan = document.getElementById('confirm-fee-amount');
	const confirmTotalSpan = document.getElementById('confirm-total');
	const confirmCancel = document.getElementById('confirm-cancel');
	const confirmSubmit = document.getElementById('confirm-submit');
	const optionElems = document.querySelectorAll('.topup-option');
	let selectedPackage = null;

	function openOverlay() { if (overlay) overlay.classList.add('show'); }
	function closeOverlay() { if (overlay) overlay.classList.remove('show'); }
	function openConfirm() { if (confirmOverlay) confirmOverlay.classList.add('show'); }
	function closeConfirm() { if (confirmOverlay) confirmOverlay.classList.remove('show'); }
	function resetOptions() {
		optionElems.forEach(o => o.classList.remove('selected'));
		selectedPackage = null;
		if (nextBtn) nextBtn.disabled = true;
	}
	function formatPrice(value) { return Number(value).toFixed(2); }
	function getFeeRateForPackage(coins) {
		switch (coins) {
			case 50: return 0.10;
			case 100: return 0.08;
			case 200: return 0.06;
			default: return 0;
		}
	}

	if (walletDisplay) {
		walletDisplay.style.cursor = 'pointer';
		walletDisplay.addEventListener('click', openOverlay);
	}

	// Fallback delegation to ensure click always works
	document.body.addEventListener('click', function(e) {
		const trigger = e.target.closest && e.target.closest('.wallet-display');
		if (trigger) openOverlay();
	});

	if (overlay) {
		overlay.addEventListener('click', function(e) {
			if (e.target === overlay) { closeOverlay(); resetOptions(); }
		});
	}

	optionElems.forEach(opt => {
		opt.addEventListener('click', function() {
			optionElems.forEach(o => o.classList.remove('selected'));
			this.classList.add('selected');
			selectedPackage = parseInt(this.dataset.coins, 10);
			if (nextBtn) nextBtn.disabled = false;
		});
	});

	if (cancelBtn) {
		cancelBtn.addEventListener('click', function() { closeOverlay(); resetOptions(); });
	}

	if (nextBtn) {
		nextBtn.addEventListener('click', function() {
			if (!selectedPackage) return;
			const base = selectedPackage;
			const feeRate = getFeeRateForPackage(selectedPackage);
			const feeAmount = base * feeRate;
			const total = base + feeAmount;
			if (confirmCoinsSpan) confirmCoinsSpan.textContent = String(selectedPackage);
			if (confirmBaseSpan) confirmBaseSpan.textContent = `RM ${formatPrice(base)}`;
			if (confirmFeeRateSpan) confirmFeeRateSpan.textContent = `${Math.round(feeRate * 100)}%`;
			if (confirmFeeAmountSpan) confirmFeeAmountSpan.textContent = `RM ${formatPrice(feeAmount)}`;
			if (confirmTotalSpan) confirmTotalSpan.textContent = `RM ${formatPrice(total)}`;
			openConfirm();
		});
	}

	if (confirmCancel) {
		confirmCancel.addEventListener('click', function() { closeConfirm(); });
	}

	if (confirmOverlay) {
		confirmOverlay.addEventListener('click', function(e) { if (e.target === confirmOverlay) closeConfirm(); });
	}

	if (confirmSubmit) {
		confirmSubmit.addEventListener('click', async function() {
			if (!selectedPackage) return;
			try {
				const formData = new FormData();
				formData.append('package', selectedPackage);
				const response = await fetch('process/topup_coins.php', { method: 'POST', body: formData });
				const data = await response.json();
				if (data.success) {
					const walletAmount = document.getElementById('wallet-amount');
					if (walletAmount) walletAmount.textContent = data.new_balance;
					closeConfirm();
					closeOverlay();
					resetOptions();
				} else {
					alert(data.message || 'Top up failed');
				}
			} catch (err) {
				console.error('Top up error:', err);
				alert('Top up failed');
			}
		});
	}
});

// Navbar functionality
document.addEventListener('DOMContentLoaded', function() {
    initializeNotifications();
    initializeTopupModal();
    initializeWalletUpdate();
});

// Initialize notification functionality
function initializeNotifications() {
    const notificationIcon = document.getElementById('notification-icon');
    const notificationDropdown = document.getElementById('notification-dropdown');
    const notificationBadge = document.getElementById('notification-badge');
    const notificationList = document.getElementById('notification-list');
    
    if (!notificationIcon || !notificationDropdown) return;
    
    let notifications = [];
    let unreadCount = 0;
    
    // Toggle notification dropdown; hide red dot on open (treat as viewed)
    notificationIcon.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        const wasOpen = notificationDropdown.classList.contains('show');
        notificationDropdown.classList.toggle('show');
        if (!wasOpen) {
            // Mark all as read in backend so red dot does not reappear immediately
            fetch('process/mark_all_notifications_read.php', { method: 'POST' }).catch(()=>{});
            unreadCount = 0;
            if (notificationBadge) notificationBadge.style.display = 'none';
        }
        loadNotifications();
    });
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        if (!notificationIcon.contains(e.target) && !notificationDropdown.contains(e.target)) {
            notificationDropdown.classList.remove('show');
        }
    });
    
    // Load notifications
    async function loadNotifications() {
        try {
            const response = await fetch('process/get_notifications.php');
            const data = await response.json();
            
            if (data.success) {
                notifications = data.notifications;
                unreadCount = data.unread_count;
                
                // Update badge: show red dot only, no number
                if (unreadCount > 0) {
                    notificationBadge.textContent = '';
                    notificationBadge.style.display = 'block';
                } else {
                    notificationBadge.style.display = 'none';
                }
                
                // Render notifications
                renderNotifications();
            }
        } catch (error) {
            console.error('Error loading notifications:', error);
        }
    }
    
    // Render notifications
    function renderNotifications() {
        if (notifications.length === 0) {
            notificationList.innerHTML = '<div class="no-notifications">No notifications</div>';
            return;
        }
        
        notificationList.innerHTML = notifications.map(notification => `
            <div class="notification-item ${notification.is_read ? 'read' : 'unread'}" data-id="${notification.id}">
                <div class="notification-content">
                    <div class="notification-title">${notification.title}</div>
                    <div class="notification-message">${notification.message}</div>
                    <div class="notification-time">${formatTime(notification.created_at)}</div>
                </div>
                ${notification.sender_id ? `
                    <div class="notification-sender">
                        <img src="${notification.profile_picture && notification.profile_picture !== 'default-avatar.png' ? 
                            'uploads/profile_pictures/' + notification.profile_picture : 
                            'assets/images/default-avatar.png'}" alt="Sender">
                    </div>
                ` : ''}
            </div>
        `).join('');
        
        // Add click handlers
        notificationList.querySelectorAll('.notification-item').forEach(item => {
            item.addEventListener('click', function() {
                const notificationId = this.dataset.id;
                const notification = notifications.find(n => n.id === notificationId);
                
                if (notification) {
                    // Mark as read
                    markNotificationAsRead(notificationId);
                    this.classList.remove('unread');
                    this.classList.add('read');
                    
                    // Navigate to chat based on notification type
                    if (notification.notification_type === 'new_message') {
                        // Navigate to chat with sender
                        window.location.href = `chat.php?item_id=${notification.item_id}&other_user_id=${notification.sender_id}`;
                    } else if (notification.notification_type === 'new_order') {
                        // Navigate to orders page
                        window.location.href = 'orders_history.php';
                    }
                }
            });
        });
    }
    
    // Mark notification as read
    async function markNotificationAsRead(notificationId) {
        try {
            await fetch('process/mark_notification_read.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `notification_id=${notificationId}`
            });
            
            // Update unread count and badge (red dot only)
            unreadCount = Math.max(0, unreadCount - 1);
            if (unreadCount > 0) {
                notificationBadge.textContent = '';
                notificationBadge.style.display = 'block';
            } else {
                notificationBadge.style.display = 'none';
            }
        } catch (error) {
            console.error('Error marking notification as read:', error);
        }
    }
    
    // Format time
    function formatTime(timestamp) {
        const date = new Date(timestamp);
        const now = new Date();
        const diff = now - date;
        
        if (diff < 60000) { // Less than 1 minute
            return 'Just now';
        } else if (diff < 3600000) { // Less than 1 hour
            const minutes = Math.floor(diff / 60000);
            return `${minutes}m ago`;
        } else if (diff < 86400000) { // Less than 1 day
            const hours = Math.floor(diff / 3600000);
            return `${hours}h ago`;
        } else {
            return date.toLocaleDateString();
        }
    }
}

// Initialize topup modal functionality
function initializeTopupModal() {
    const topupBtn = document.getElementById('topup-btn');
    const topupModal = document.getElementById('topup-modal');
    const confirmCancel = document.getElementById('confirm-cancel');
    const confirmSubmit = document.getElementById('confirm-submit');
    const topupInput = document.getElementById('topup-amount');
    const confirmPrice = document.getElementById('confirm-price');
    
    if (!topupBtn || !topupModal) return;
    
    // Show modal
    topupBtn.addEventListener('click', function() {
        topupModal.style.display = 'flex';
    });
    
    // Hide modal
    confirmCancel.addEventListener('click', function() {
        topupModal.style.display = 'none';
        topupInput.value = '';
        confirmPrice.textContent = '0.00';
    });
    
    // Close modal when clicking outside
    topupModal.addEventListener('click', function(e) {
        if (e.target === topupModal) {
            topupModal.style.display = 'none';
            topupInput.value = '';
            confirmPrice.textContent = '0.00';
        }
    });
    
    // Update confirm price
    topupInput.addEventListener('input', function() {
        const amount = parseFloat(this.value) || 0;
        const price = amount * 0.10; // RM 0.10 per coin
        confirmPrice.textContent = price.toFixed(2);
    });
    
    // Submit topup
    confirmSubmit.addEventListener('click', function() {
        const amount = parseInt(topupInput.value);
        if (amount && amount > 0) {
            submitTopup(amount);
        } else {
            alert('Please enter a valid amount');
        }
    });
}

// Submit topup request
async function submitTopup(amount) {
    try {
        const formData = new FormData();
        formData.append('amount', amount);
        
        const response = await fetch('process/topup_coins.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert('Topup successful! You will receive ' + amount + ' coins.');
            // Refresh page to update wallet amount
            window.location.reload();
        } else {
            alert('Topup failed: ' + data.message);
        }
    } catch (error) {
        console.error('Error submitting topup:', error);
        alert('Topup failed. Please try again.');
    }
}

// Initialize wallet update functionality
function initializeWalletUpdate() {
    // Update wallet amount if user is logged in
    if (window.walletAmountData) {
        const walletAmount = document.getElementById('wallet-amount');
        if (walletAmount) {
            walletAmount.textContent = window.walletAmountData;
        }
    }
}

// Load orders count
async function loadOrdersCount() {
    try {
        const response = await fetch('process/get_orders_count.php');
        const data = await response.json();
        
        if (data.success) {
            const ordersBadge = document.getElementById('orders-badge');
            if (ordersBadge) {
                if (data.count > 0) {
                    ordersBadge.textContent = data.count;
                    ordersBadge.style.display = 'block';
                } else {
                    ordersBadge.style.display = 'none';
                }
            }
        }
    } catch (error) {
        console.error('Error loading orders count:', error);
    }
}

// Initialize orders count on page load
document.addEventListener('DOMContentLoaded', function() {
    loadOrdersCount();
}); 