// Item Details Cart Functionality
console.log('=== ITEM DETAILS CART JS LOADED ===');

document.addEventListener('DOMContentLoaded', function() {
    const addToCartBtn = document.getElementById('add-to-cart-btn');
    
    if (addToCartBtn) {
        addToCartBtn.addEventListener('click', function() {
            const itemId = this.getAttribute('data-item-id');
            addToCart(itemId);
        });
    }
});

function addToCart(itemId) {
    console.log('Adding item to cart:', itemId);
    
    // Disable button and show loading state
    const addToCartBtn = document.getElementById('add-to-cart-btn');
    const originalText = addToCartBtn.innerHTML;
    
    addToCartBtn.disabled = true;
    addToCartBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
    
    // Call backend to add item to cart
    fetch('process/add_to_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            item_id: itemId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Success - show success message
            addToCartBtn.innerHTML = '<i class="fas fa-check"></i> Added!';
            addToCartBtn.style.background = '#28a745';
            addToCartBtn.style.color = 'white';
            
            // Update navbar cart count if it exists
            updateNavbarCartCount();
            
            // Reset button after 2 seconds
            setTimeout(() => {
                addToCartBtn.disabled = false;
                addToCartBtn.innerHTML = originalText;
                addToCartBtn.style.background = '';
                addToCartBtn.style.color = '';
            }, 2000);
            
        } else {
            // Error - show error message
            addToCartBtn.innerHTML = '<i class="fas fa-times"></i> Error';
            addToCartBtn.style.background = '#dc3545';
            addToCartBtn.style.color = 'white';
            
            // Reset button after 2 seconds
            setTimeout(() => {
                addToCartBtn.disabled = false;
                addToCartBtn.innerHTML = originalText;
                addToCartBtn.style.background = '';
                addToCartBtn.style.color = '';
            }, 2000);
            
            // Show error alert
            if (data.message === 'Item already in cart') {
                alert('This item is already in your cart!');
            } else {
                alert('Error adding item to cart: ' + data.message);
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
        
        // Reset button
        addToCartBtn.disabled = false;
        addToCartBtn.innerHTML = originalText;
        addToCartBtn.style.background = '';
        addToCartBtn.style.color = '';
        
        alert('Error adding item to cart. Please try again.');
    });
}

function updateNavbarCartCount() {
    // Find navbar cart count element and increment it
    const navbarCartCount = document.querySelector('.cart-count');
    if (navbarCartCount) {
        const currentCount = parseInt(navbarCartCount.textContent) || 0;
        navbarCartCount.textContent = currentCount + 1;
        navbarCartCount.style.display = 'inline-block';
    }
}
