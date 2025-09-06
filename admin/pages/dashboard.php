<!-- Dashboard Overview -->
<div class="stats-grid">
    <div class="stat-card users">
        <div class="stat-icon">
            <i class="fas fa-users"></i>
        </div>
        <div class="stat-value"><?php echo $stats['total_users'] ?? 0; ?></div>
        <div class="stat-label">Total Users</div>
    </div>
    
    <div class="stat-card items">
        <div class="stat-icon">
            <i class="fas fa-box"></i>
        </div>
        <div class="stat-value"><?php echo $stats['total_items'] ?? 0; ?></div>
        <div class="stat-label">Total Items</div>
    </div>
    
    <div class="stat-card orders">
        <div class="stat-icon">
            <i class="fas fa-shopping-cart"></i>
        </div>
        <div class="stat-value"><?php echo $stats['total_orders'] ?? 0; ?></div>
        <div class="stat-label">Total Orders</div>
    </div>
    
    <div class="stat-card transactions">
        <div class="stat-icon">
            <i class="fas fa-exchange-alt"></i>
        </div>
        <div class="stat-value"><?php echo $stats['total_transactions'] ?? 0; ?></div>
        <div class="stat-label">Completed Transactions</div>
    </div>
    
    <div class="stat-card redeems">
        <div class="stat-icon">
            <i class="fas fa-money-bill-wave"></i>
        </div>
        <div class="stat-value"><?php echo $stats['pending_redeems'] ?? 0; ?></div>
        <div class="stat-label">Pending Redeem Requests</div>
    </div>
    
    <div class="stat-card feedback">
        <div class="stat-icon">
            <i class="fas fa-comments"></i>
        </div>
        <div class="stat-value"><?php echo $stats['total_feedback'] ?? 0; ?></div>
        <div class="stat-label">Total Feedback</div>
    </div>
    
    <div class="stat-card rating">
        <div class="stat-icon">
            <i class="fas fa-star"></i>
        </div>
        <div class="stat-value"><?php echo $stats['avg_feedback_rating'] ?? 0; ?></div>
        <div class="stat-label">Avg. Rating</div>
    </div>
</div>

<!-- Recent Activity -->
<div class="admin-table-container">
    <div class="admin-table-header">
        <h2>Recent Activity</h2>
        <div class="admin-table-actions">
            <a href="?page=redeem-requests" class="btn btn-primary">
                <i class="fas fa-eye"></i>
                View All Redeem Requests
            </a>
        </div>
    </div>
    
    <div class="admin-content">
        <p>Welcome to the UniTrade Admin Dashboard. Here you can manage users, items, orders, and most importantly, approve or reject redeem requests from sellers.</p>
        
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i>
            <strong>Important:</strong> Pending redeem requests require your attention. Sellers are waiting for approval to receive their earnings.
        </div>
        
        <?php if ($stats['pending_redeems'] > 0): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                <strong>Action Required:</strong> You have <?php echo $stats['pending_redeems']; ?> pending redeem request(s) that need to be processed.
                <a href="?page=redeem-requests" class="btn btn-primary btn-sm" style="margin-left: 1rem;">
                    Process Now
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Quick Actions -->
<div class="admin-table-container" style="margin-top: 2rem;">
    <div class="admin-table-header">
        <h2>Quick Actions</h2>
    </div>
    
    <div class="admin-content">
        <div class="quick-actions-grid">
            <a href="?page=users" class="quick-action-card">
                <i class="fas fa-users"></i>
                <h3>Manage Users</h3>
                <p>View, edit, or delete user accounts</p>
            </a>
            
            <a href="?page=items" class="quick-action-card">
                <i class="fas fa-box"></i>
                <h3>Manage Items</h3>
                <p>Monitor and manage marketplace items</p>
            </a>
            
            <a href="?page=orders" class="quick-action-card">
                <i class="fas fa-shopping-cart"></i>
                <h3>View Orders</h3>
                <p>Track all marketplace orders</p>
            </a>
            
            <a href="?page=feedback" class="quick-action-card">
                <i class="fas fa-comments"></i>
                <h3>Manage Feedback</h3>
                <p>View and manage user feedback</p>
            </a>
            
            <a href="?page=redeem-requests" class="quick-action-card">
                <i class="fas fa-money-bill-wave"></i>
                <h3>Redeem Requests</h3>
                <p>Approve or reject seller withdrawals</p>
            </a>
        </div>
    </div>
</div>

<style>
.quick-actions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-top: 1rem;
}

.quick-action-card {
    background: white;
    padding: 2rem;
    border-radius: 15px;
    text-decoration: none;
    color: inherit;
    border: 2px solid #e9ecef;
    transition: all 0.3s ease;
    text-align: center;
}

.quick-action-card:hover {
    border-color: #f39c12;
    transform: translateY(-5px);
    box-shadow: 0 10px 30px rgba(243, 156, 18, 0.2);
}

.quick-action-card i {
    font-size: 3rem;
    color: #f39c12;
    margin-bottom: 1rem;
}

.quick-action-card h3 {
    margin: 0 0 1rem 0;
    color: #2c3e50;
    font-size: 1.3rem;
}

.quick-action-card p {
    margin: 0;
    color: #6c757d;
    font-size: 0.9rem;
}

.alert {
    padding: 1rem 1.5rem;
    border-radius: 10px;
    margin: 1rem 0;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.alert-info {
    background: #d1ecf1;
    color: #0c5460;
    border-left: 4px solid #17a2b8;
}

.alert-warning {
    background: #fff3cd;
    color: #856404;
    border-left: 4px solid #ffc107;
}

.alert i {
    font-size: 1.2rem;
}
</style>
