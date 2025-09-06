document.addEventListener('DOMContentLoaded', function() {
    // Form validation
    const form = document.querySelector('.edit-profile-form');
    const inputs = form.querySelectorAll('input[required]');
    
    // Real-time validation
    inputs.forEach(input => {
        input.addEventListener('blur', function() {
            validateField(this);
        });
        
        input.addEventListener('input', function() {
            clearFieldError(this);
        });
    });
    
    // Form submission
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        if (validateForm()) {
            // Show loading state
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
            submitBtn.disabled = true;
            
            // Submit form
            form.submit();
        }
    });
    
    // Field validation
    function validateField(field) {
        const value = field.value.trim();
        const fieldName = field.name;
        
        clearFieldError(field);
        
        if (field.hasAttribute('required') && !value) {
            showFieldError(field, `${getFieldLabel(field)} is required`);
            return false;
        }
        
        if (fieldName === 'email' && value) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(value)) {
                showFieldError(field, 'Please enter a valid email address');
                return false;
            }
        }
        
        if (fieldName === 'password' && value && value.length < 6) {
            showFieldError(field, 'Password must be at least 6 characters long');
            return false;
        }
        
        return true;
    }
    
    // Form validation
    function validateForm() {
        let isValid = true;
        
        inputs.forEach(input => {
            if (!validateField(input)) {
                isValid = false;
            }
        });
        
        return isValid;
    }
    
    // Show field error
    function showFieldError(field, message) {
        const errorDiv = document.createElement('div');
        errorDiv.className = 'field-error';
        errorDiv.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
        
        field.parentNode.appendChild(errorDiv);
        field.classList.add('error');
    }
    
    // Clear field error
    function clearFieldError(field) {
        const errorDiv = field.parentNode.querySelector('.field-error');
        if (errorDiv) {
            errorDiv.remove();
        }
        field.classList.remove('error');
    }
    
    // Get field label
    function getFieldLabel(field) {
        const label = field.parentNode.querySelector('label');
        return label ? label.textContent.replace(/[^a-zA-Z\s]/g, '').trim() : 'This field';
    }
    
    // Password strength feature removed per design
    
    // Auto-save draft (optional feature)
    let autoSaveTimer;
    
    inputs.forEach(input => {
        input.addEventListener('input', function() {
            clearTimeout(autoSaveTimer);
            autoSaveTimer = setTimeout(() => {
                saveDraft();
            }, 2000); // Save draft after 2 seconds of inactivity
        });
    });
    
    function saveDraft() {
        const formData = new FormData(form);
        const draft = {};
        
        for (let [key, value] of formData.entries()) {
            draft[key] = value;
        }
        
        localStorage.setItem('profile_draft', JSON.stringify(draft));
    }
    
    // Load draft on page load
    function loadDraft() {
        const draft = localStorage.getItem('profile_draft');
        if (draft) {
            try {
                const draftData = JSON.parse(draft);
                
                // Only load draft if it's for the same user (you might want to add user ID check)
                Object.keys(draftData).forEach(key => {
                    const field = form.querySelector(`[name="${key}"]`);
                    if (field && !field.value) {
                        field.value = draftData[key];
                    }
                });
                
                // Show draft loaded notification
                showNotification('Draft loaded from previous session', 'info');
            } catch (e) {
                console.error('Error loading draft:', e);
            }
        }
    }
    
    // Clear draft after successful save
    function clearDraft() {
        localStorage.removeItem('profile_draft');
    }
    
    // Notification system
    function showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
            <span>${message}</span>
            <button class="notification-close">&times;</button>
        `;
        
        document.body.appendChild(notification);
        
        // Auto-remove after 5 seconds
        setTimeout(() => {
            notification.remove();
        }, 5000);
        
        // Close button
        notification.querySelector('.notification-close').addEventListener('click', () => {
            notification.remove();
        });
    }
    
    // Load draft on page load
    loadDraft();
    
    // Clear draft when form is successfully submitted
    if (window.location.search.includes('success=1')) {
        clearDraft();
        showNotification('Profile updated successfully!', 'success');
    }
});
