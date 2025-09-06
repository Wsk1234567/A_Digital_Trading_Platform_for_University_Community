document.addEventListener('DOMContentLoaded', function() {
    // Tab switching functionality
    const tabBtns = document.querySelectorAll('.tab-btn');
    const tabContents = document.querySelectorAll('.tab-content');

    tabBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const targetTab = this.getAttribute('data-tab');
            
            // Remove active class from all tabs and contents
            tabBtns.forEach(b => b.classList.remove('active'));
            tabContents.forEach(c => c.classList.remove('active'));
            
            // Add active class to clicked tab and corresponding content
            this.classList.add('active');
            document.getElementById(targetTab + '-tab').classList.add('active');
        });
    });

    // Avatar change functionality
    const avatarContainer = document.querySelector('.avatar-container');
    const avatarInput = document.getElementById('avatar-input');
    const profileAvatar = document.getElementById('profile-avatar');

    avatarContainer.addEventListener('click', function() {
        avatarInput.click();
    });

    avatarInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            // Validate file type
            if (!file.type.startsWith('image/')) {
                alert('Please select an image file.');
                return;
            }

            // Validate file size (max 5MB)
            if (file.size > 5 * 1024 * 1024) {
                alert('Image size should be less than 5MB.');
                return;
            }

            // Show preview
            const reader = new FileReader();
            reader.onload = function(e) {
                profileAvatar.src = e.target.result;
            };
            reader.readAsDataURL(file);

            // Upload to server
            uploadAvatar(file);
        }
    });

    function uploadAvatar(file) {
        const formData = new FormData();
        formData.append('avatar', file);

        fetch('process/update_avatar.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update navbar avatar
                const navbarAvatar = document.querySelector('.user-avatar');
                if (navbarAvatar) {
                    navbarAvatar.src = profileAvatar.src;
                }
                
                // Show success message
                showNotification('Avatar updated successfully!', 'success');
            } else {
                showNotification(data.message || 'Failed to update avatar.', 'error');
                // Revert to original avatar
                location.reload();
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('An error occurred while updating avatar.', 'error');
            location.reload();
        });
    }

    // Profile information update - now handled by edit-profile.php page
    // Profile editing is done on a separate page for better UX

    // Top up wallet functionality
    const topupWalletBtn = document.getElementById('topup-wallet-btn');
    
    if (topupWalletBtn) {
        topupWalletBtn.addEventListener('click', function() {
            // Trigger the topup modal from navbar
            const walletTrigger = document.getElementById('wallet-trigger');
            if (walletTrigger) {
                walletTrigger.click();
            }
        });
    }

    // Redeem request functionality
    const requestRedeemBtn = document.getElementById('request-redeem-btn');
    const redeemModal = document.getElementById('redeem-modal');
    const redeemModalClose = document.getElementById('redeem-modal-close');
    const redeemCancel = document.getElementById('redeem-cancel');
    const redeemConfirm = document.getElementById('redeem-confirm');

    if (requestRedeemBtn) {
        requestRedeemBtn.addEventListener('click', function() {
            redeemModal.classList.add('active');
        });
    }

    if (redeemModalClose) {
        redeemModalClose.addEventListener('click', function() {
            redeemModal.classList.remove('active');
        });
    }

    if (redeemCancel) {
        redeemCancel.addEventListener('click', function() {
            redeemModal.classList.remove('active');
        });
    }

    if (redeemConfirm) {
        redeemConfirm.addEventListener('click', function() {
            const paymentMethod = document.getElementById('payment-method').value;
            const accountDetails = document.getElementById('account-details').value.trim();

            if (!accountDetails) {
                showNotification('Please enter your account details.', 'error');
                return;
            }

            // Submit redeem request
            submitRedeemRequest(paymentMethod, accountDetails);
        });
    }

    function submitRedeemRequest(paymentMethod, accountDetails) {
        redeemConfirm.disabled = true;
        redeemConfirm.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';

        fetch('process/request_redeem.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                payment_method: paymentMethod,
                account_details: accountDetails
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Redeem request submitted. Awaiting admin approval.', 'success');
                redeemModal.classList.remove('active');
                // Show 12 hours pending note
                const note = document.getElementById('redeem-wait-note');
                if (note) note.style.display = '';
                // Keep wallet display stable as Coins
                const el = document.getElementById('seller-wallet-amount');
                if (el) {
                    const raw = el.getAttribute('data-amount');
                    const amountNum = Number.parseInt(raw, 10);
                    el.textContent = Number.isFinite(amountNum) && amountNum > 0 ? (amountNum + ' Coins') : '0 Coins';
                }
            } else {
                showNotification(data.message || 'Failed to submit redeem request.', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('An error occurred while submitting redeem request.', 'error');
        })
        .finally(() => {
            redeemConfirm.disabled = false;
            redeemConfirm.innerHTML = '<i class="fas fa-money-bill-wave"></i> Confirm Redeem';
        });
    }

    function updateEarningsDisplay(newBalance) {
        const amountValue = document.querySelector('.earnings-wallet .amount-value');
        if (amountValue) {
            // Display as integer Coins
            amountValue.textContent = parseInt(newBalance, 10) + ' Coins';
        }
    }

    // Utility functions
    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }

    function showNotification(message, type = 'info') {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <div class="notification-content">
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                <span>${message}</span>
            </div>
        `;

        // Add styles
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: ${type === 'success' ? '#d4edda' : type === 'error' ? '#f8d7da' : '#d1ecf1'};
            color: ${type === 'success' ? '#155724' : type === 'error' ? '#721c24' : '#0c5460'};
            padding: 1rem 1.5rem;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            z-index: 10000;
            max-width: 400px;
            animation: slideInRight 0.3s ease;
        `;

        // Add to page
        document.body.appendChild(notification);

        // Remove after 5 seconds
        setTimeout(() => {
            notification.style.animation = 'slideOutRight 0.3s ease';
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.parentNode.removeChild(notification);
                }
            }, 300);
        }, 5000);
    }

    // Add CSS animations
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @keyframes slideOutRight {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
    `;
    document.head.appendChild(style);

    // Close modal when clicking outside
    if (redeemModal) {
        redeemModal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('active');
            }
        });
    }

    // Close modal with Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && redeemModal && redeemModal.classList.contains('active')) {
            redeemModal.classList.remove('active');
        }
    });

    // Initialize wallet amount display
    function updateWalletDisplay() {
        const walletAmount = document.querySelector('#buyer-tab .amount-value');
        if (walletAmount && window.walletAmountData !== null) {
            walletAmount.textContent = window.walletAmountData + ' Coins';
        }
    }

    // Update wallet display when page loads
    updateWalletDisplay();

    // Listen for wallet updates from navbar
    window.addEventListener('walletUpdated', function(e) {
        const newAmount = e.detail.newAmount;
        const walletAmount = document.querySelector('#buyer-tab .amount-value');
        if (walletAmount) {
            walletAmount.textContent = newAmount + ' Coins';
        }
    });

    // Normalize seller wallet display to avoid NaN and RM formatting
    (function normalizeSellerWallet() {
        const el = document.getElementById('seller-wallet-amount');
        if (!el) return;
        const raw = el.getAttribute('data-amount');
        const amountNum = Number.parseInt(raw, 10);
        if (Number.isFinite(amountNum) && amountNum > 0) {
            el.textContent = amountNum + ' Coins';
        } else {
            el.textContent = '0 Coins';
        }
    })();
});
