// Simple Reviews Display
console.log('=== REVIEWS JS LOADED ===');

// Wait for page to load
window.addEventListener('load', function() {
    console.log('=== PAGE LOADED ===');
    
    // Get elements
    const gallery = document.getElementById('reviews-gallery');
    const leftBtn = document.getElementById('reviews-nav-left');
    const rightBtn = document.getElementById('reviews-nav-right');
    
    if (!gallery || !leftBtn || !rightBtn) {
        console.log('ERROR: Some elements not found!');
        return;
    }
    
    // Hide all navigation buttons - not needed
    leftBtn.style.display = 'none';
    rightBtn.style.display = 'none';
    
    // Set gallery to 100% width to fill the full row
    gallery.style.width = '100%';
    
    console.log('Reviews displayed - no navigation needed');
});
