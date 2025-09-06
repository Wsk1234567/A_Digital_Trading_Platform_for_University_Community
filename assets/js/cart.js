/**
 * CART.JS - 购物车功能模块
 * 
 * 这个文件负责处理用户购物车的所有交互功能，包括：
 * 
 * 🛒 购物车管理 (Cart Management)
 * - 显示购物车中的商品列表
 * - 商品数量增加/减少
 * - 商品从购物车中移除
 * - 购物车为空时的提示
 * 
 * 💰 价格计算 (Price Calculation)
 * - 实时计算商品总价
 * - 单个商品价格显示
 * - 总价更新和显示
 * 
 * 🔄 动态更新 (Dynamic Updates)
 * - 数量变化时自动更新价格
 * - 移除商品后实时刷新显示
 * - 购物车徽章数量更新
 * 
 * 📱 用户交互 (User Interaction)
 * - 数量输入框验证
 * - 确认删除对话框
 * - 操作成功/失败提示
 * 
 * 技术特点：
 * - 使用Fetch API进行异步数据操作
 * - 事件监听器和用户交互处理
 * - DOM操作和动态内容更新
 * - 表单验证和用户确认
 * 
 * 作者: UniTrade Development Team
 * 版本: 1.0
 * 最后更新: 2024
 */

// Cart Page Functionality
console.log('=== CART JS LOADED ===');

// View item function
function viewItem(itemId) {
    console.log('Viewing item:', itemId);
    
    // Check if item still exists before redirecting
    checkItemExists(itemId).then(exists => {
        if (exists) {
            // Item exists, redirect to item details
            window.location.href = `item-details.php?id=${itemId}`;
        } else {
            // Item doesn't exist, show modal and remove from cart
            showItemNotFoundModal(itemId);
        }
    });
}

// Remove item from cart
function removeFromCart(cartId, itemId) {
    console.log('Removing item from cart:', cartId, itemId);
    
    if (confirm('Are you sure you want to remove this item from your cart?')) {
        // Call backend to remove item
        fetch('process/remove_from_cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                cart_id: cartId,
                item_id: itemId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Remove item from DOM
                const cartItem = document.querySelector(`[data-item-id="${itemId}"]`);
                if (cartItem) {
                    cartItem.style.animation = 'slideOut 0.3s ease';
                    setTimeout(() => {
                        cartItem.remove();
                        updateCartCount();
                        checkEmptyCart();
                    }, 300);
                }
            } else {
                alert('Error removing item from cart');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error removing item from cart');
        });
    }
}

// Check if item exists
async function checkItemExists(itemId) {
    try {
        const response = await fetch(`process/check_item_exists.php?id=${itemId}`);
        const data = await response.json();
        return data.exists;
    } catch (error) {
        console.error('Error checking item:', error);
        return false;
    }
}

// Show item not found modal
function showItemNotFoundModal(itemId) {
    const modal = document.getElementById('item-not-found-modal');
    modal.style.display = 'block';
    
    // Remove item from cart automatically
    removeItemFromCart(itemId);
}

// Close modal
function closeModal() {
    const modal = document.getElementById('item-not-found-modal');
    modal.style.display = 'none';
}

// Remove item from cart (called when item not found)
function removeItemFromCart(itemId) {
    console.log('Automatically removing item from cart:', itemId);
    
    // Find the cart item and remove it
    const cartItem = document.querySelector(`[data-item-id="${itemId}"]`);
    if (cartItem) {
        // Get cart ID from the remove button
        const removeBtn = cartItem.querySelector('.remove-item-btn');
        const cartId = removeBtn.getAttribute('onclick').match(/'([^']+)'/)[1];
        
        // Call backend to remove item
        fetch('process/remove_from_cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                cart_id: cartId,
                item_id: itemId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Remove item from DOM with animation
                cartItem.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => {
                    cartItem.remove();
                    updateCartCount();
                    checkEmptyCart();
                }, 300);
            }
        })
        .catch(error => {
            console.error('Error removing item:', error);
        });
    }
}

// Update cart count in navbar
function updateCartCount() {
    const cartItems = document.querySelectorAll('.cart-item');
    const cartCount = cartItems.length;
    
    // Update navbar cart count if it exists
    const navbarCartCount = document.querySelector('.cart-count');
    if (navbarCartCount) {
        navbarCartCount.textContent = cartCount;
        if (cartCount === 0) {
            navbarCartCount.style.display = 'none';
        }
    }
}

// Check if cart is empty and show empty state
function checkEmptyCart() {
    const cartItems = document.querySelectorAll('.cart-item');
    const cartContainer = document.querySelector('.cart-items-container');
    const emptyCart = document.querySelector('.empty-cart');
    
    if (cartItems.length === 0) {
        // Show empty cart state
        if (cartContainer) {
            cartContainer.style.display = 'none';
        }
        if (emptyCart) {
            emptyCart.style.display = 'block';
        }
    }
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('item-not-found-modal');
    if (event.target === modal) {
        closeModal();
    }
}

// Add slide out animation
const style = document.createElement('style');
style.textContent = `
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(-100%);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);

// Initialize cart functionality
document.addEventListener('DOMContentLoaded', function() {
    console.log('Cart page loaded');
    
    // Update cart count on page load
    updateCartCount();
    
    // Check if cart is empty
    checkEmptyCart();
});
