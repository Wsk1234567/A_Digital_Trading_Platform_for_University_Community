document.addEventListener('DOMContentLoaded', function() {
    // Initialize admin functionality
    initializeAdminFeatures();
    
    // Initialize data tables
    initializeDataTables();
    
    // Initialize search and filters
    initializeSearchFilters();
});

function initializeAdminFeatures() {
    // Handle sidebar navigation
    const navItems = document.querySelectorAll('.sidebar-nav .nav-item');
    navItems.forEach(item => {
        item.addEventListener('click', function() {
            // Remove active class from all items
            navItems.forEach(nav => nav.classList.remove('active'));
            // Add active class to clicked item
            this.classList.add('active');
        });
    });
    
    // Handle responsive sidebar
    const sidebarToggle = document.querySelector('.sidebar-toggle');
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            document.querySelector('.admin-sidebar').classList.toggle('collapsed');
        });
    }
}

function initializeDataTables() {
    // Initialize sortable tables
    const tables = document.querySelectorAll('.admin-table');
    tables.forEach(table => {
        const headers = table.querySelectorAll('th[data-sortable]');
        headers.forEach(header => {
            header.addEventListener('click', function() {
                sortTable(table, this);
            });
        });
    });
}

function initializeSearchFilters() {
    // Handle search functionality
    const searchInputs = document.querySelectorAll('.search-input');
    searchInputs.forEach(input => {
        const endpoint = input.dataset.endpoint;
        const tableId = input.dataset.table;
        const table = tableId ? document.getElementById(tableId) : null;
        const debounced = debounce(function() {
            const searchTerm = input.value.trim();
            if (endpoint && table) {
                remoteSearchAndRender(endpoint, searchTerm, table);
            } else if (table) {
                // Fallback to client-side filter
                filterTable(table, searchTerm.toLowerCase());
            }
        }, 300);
        input.addEventListener('input', debounced);
    });
    
    // Handle filter dropdowns
    const filterSelects = document.querySelectorAll('.filter-select');
    filterSelects.forEach(select => {
        select.addEventListener('change', function() {
            const filterValue = this.value;
            const tableId = this.dataset.table;
            const table = document.getElementById(tableId);
            if (table) {
                filterTableByColumn(table, filterValue, this.dataset.column);
            }
        });
    });
}

function debounce(fn, delay) {
    let t;
    return function() {
        clearTimeout(t);
        const args = arguments;
        const ctx = this;
        t = setTimeout(function() { fn.apply(ctx, args); }, delay);
    };
}

async function remoteSearchAndRender(endpoint, searchTerm, table) {
    try {
        const resp = await fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ q: searchTerm })
        });
        const data = await resp.json();
        if (!data || !data.success) return;
        const tbody = table.querySelector('tbody');
        if (tbody) {
            tbody.innerHTML = data.html || '';
        }
        // Optionally update a results note if provided
        if (data.note) {
            const noteEl = table.closest('.admin-table-container')?.querySelector('.results-note');
            if (noteEl) noteEl.textContent = data.note;
        }
    } catch (e) {
        console.error('Remote search error:', e);
    }
}

function sortTable(table, header) {
    const column = Array.from(header.parentNode.children).indexOf(header);
    const rows = Array.from(table.querySelectorAll('tbody tr'));
    const isAscending = header.classList.contains('asc');
    
    // Remove sort classes from all headers
    table.querySelectorAll('th').forEach(th => {
        th.classList.remove('asc', 'desc');
    });
    
    // Sort rows
    rows.sort((a, b) => {
        const aValue = a.children[column]?.textContent.trim() || '';
        const bValue = b.children[column]?.textContent.trim() || '';
        
        // Check if values are numbers
        const aNum = parseFloat(aValue);
        const bNum = parseFloat(bValue);
        
        if (!isNaN(aNum) && !isNaN(bNum)) {
            return isAscending ? bNum - aNum : aNum - bNum;
        } else {
            return isAscending ? 
                bValue.localeCompare(aValue) : 
                aValue.localeCompare(bValue);
        }
    });
    
    // Reorder rows
    const tbody = table.querySelector('tbody');
    rows.forEach(row => tbody.appendChild(row));
    
    // Update header class
    header.classList.add(isAscending ? 'desc' : 'asc');
}

function filterTable(table, searchTerm) {
    const rows = table.querySelectorAll('tbody tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        if (!searchTerm || text.includes(searchTerm)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

function filterTableByColumn(table, filterValue, columnIndex) {
    const rows = table.querySelectorAll('tbody tr');
    
    rows.forEach(row => {
        if (filterValue === 'all') {
            row.style.display = '';
        } else {
            const cellValue = row.children[columnIndex].textContent.trim();
            if (cellValue === filterValue) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        }
    });
}

// Admin action functions
function approveRedeemRequest(requestId) {
    if (confirm('Are you sure you want to approve this redeem request?')) {
        fetch('../process/admin_approve_redeem.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                request_id: requestId,
                action: 'approve'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Redeem request approved successfully!', 'success');
                // Refresh the page or update the table
                location.reload();
            } else {
                showNotification(data.message || 'Failed to approve request.', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('An error occurred while processing the request.', 'error');
        });
    }
}

function rejectRedeemRequest(requestId) {
    const reason = prompt('Please provide a reason for rejection:');
    if (reason !== null) {
        fetch('../process/admin_approve_redeem.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                request_id: requestId,
                action: 'reject',
                reason: reason
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Redeem request rejected successfully!', 'success');
                location.reload();
            } else {
                showNotification(data.message || 'Failed to reject request.', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('An error occurred while processing the request.', 'error');
        });
    }
}

function deleteUser(userId) {
    if (confirm('Are you sure you want to delete this user? This action cannot be undone.')) {
        fetch('../process/admin_delete_user.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                user_id: userId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('User deleted successfully!', 'success');
                location.reload();
            } else {
                showNotification(data.message || 'Failed to delete user.', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('An error occurred while deleting the user.', 'error');
        });
    }
}

function deleteItem(itemId) {
    if (confirm('Are you sure you want to delete this item? This action cannot be undone.')) {
        fetch('../process/admin_delete_item.php', {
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
                showNotification('Item deleted successfully!', 'success');
                location.reload();
            } else {
                showNotification(data.message || 'Failed to delete item.', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('An error occurred while deleting the item.', 'error');
        });
    }
}

// Delete rating/review
function deleteRating(ratingId) {
	if (confirm('Are you sure you want to delete this rating? This action cannot be undone.')) {
		fetch('../process/admin_delete_rating.php', {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
			},
			body: JSON.stringify({
				rating_id: ratingId
			})
		})
		.then(response => response.json())
		.then(data => {
			if (data.success) {
				showNotification('Rating deleted successfully', 'success');
				// Remove the row from the table
				const row = document.querySelector(`tr[data-rating-id="${ratingId}"]`);
				if (row) row.remove();
				// Reload the page to refresh data
				setTimeout(() => location.reload(), 1000);
			} else {
				showNotification('Error deleting rating: ' + data.message, 'error');
			}
		})
		.catch(error => {
			console.error('Error:', error);
			showNotification('Error deleting rating', 'error');
		});
	}
}

// Utility functions
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
        <span>${message}</span>
        <button class="notification-close">&times;</button>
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
        display: flex;
        align-items: center;
        gap: 1rem;
    `;
    
    document.body.appendChild(notification);
    
    // Close button
    notification.querySelector('.notification-close').addEventListener('click', () => {
        notification.remove();
    });
    
    // Auto-remove after 5 seconds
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
    @keyframes slideInRight { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
    @keyframes slideOutRight { from { transform: translateX(0); opacity: 1; } to { transform: translateX(100%); opacity: 0; } }
`;
document.head.appendChild(style);

// Export functions for use in other scripts
window.adminFunctions = {
    approveRedeemRequest,
    rejectRedeemRequest,
    deleteUser,
    deleteItem,
    deleteRating,
    showNotification
};
