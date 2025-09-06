<?php
// Get redeem requests from database
$redeem_requests = [];
try {
    $stmt = $db->prepare("
        SELECT rr.*, u.first_name, u.last_name, u.email, u.student_id
        FROM redeem_requests rr
        JOIN users u ON rr.seller_id = u.id
        ORDER BY rr.created_at DESC
        LIMIT 20
    ");
    $stmt->execute();
    $redeem_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log("Error getting redeem requests: " . $e->getMessage());
}
?>

<!-- Redeem Requests Management -->
<div class="admin-filters">
    <div class="filter-group">
        <label for="status-filter">Status</label>
        <select id="status-filter" class="filter-select" data-table="redeem-requests-table" data-column="3">
            <option value="all">All Status</option>
            <option value="pending">Pending</option>
            <option value="approved">Approved</option>
            <option value="rejected">Rejected</option>
        </select>
    </div>
    
    <div class="filter-group">
        <label for="search-redeem">Search</label>
        <input type="text" id="search-redeem" class="search-input" data-table="redeem-requests-table" placeholder="Search by seller name, email, or student ID...">
    </div>
</div>

<div class="admin-table-container">
    <div class="admin-table-header">
        <h2>Redeem Requests (Latest 20)</h2>
        <div class="admin-table-actions">
            <span class="pending-count">
                <i class="fas fa-clock"></i>
                <?php echo count(array_filter($redeem_requests, function($r) { return $r['status'] === 'pending'; })); ?> Pending
            </span>
        </div>
    </div>
    
    <div class="table-responsive">
        <table class="admin-table" id="redeem-requests-table">
            <thead>
                <tr>
                    <th>Seller</th>
                    <th>Amount</th>
                    <th>Payment Method</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($redeem_requests)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 3rem;">
                            <i class="fas fa-inbox" style="font-size: 3rem; color: #ddd; margin-bottom: 1rem; display: block;"></i>
                            <p style="color: #666; margin: 0;">No redeem requests found</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($redeem_requests as $request): ?>
                        <tr>
                            <td>
                                <div class="user-info">
                                    <strong><?php echo htmlspecialchars($request['first_name'] . ' ' . $request['last_name']); ?></strong>
                                    <br>
                                    <small><?php echo htmlspecialchars($request['email']); ?></small>
                                    <br>
                                    <small>ID: <?php echo htmlspecialchars($request['student_id']); ?></small>
                                </div>
                            </td>
                            <td>
                                <strong>RM <?php echo number_format($request['amount'], 2); ?></strong>
                            </td>
                            <td>
                                <span class="payment-method">
                                    <i class="fas fa-<?php echo $request['payment_method'] === 'bank' ? 'university' : 'credit-card'; ?>"></i>
                                    <?php echo ucfirst($request['payment_method']); ?>
                                </span>
                                <br>
                                <small><?php echo htmlspecialchars($request['account_details']); ?></small>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $request['status']; ?>">
                                    <?php echo ucfirst($request['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php echo date('M d, Y H:i', strtotime($request['created_at'])); ?>
                            </td>
                            <td>
                                <?php if ($request['status'] === 'pending'): ?>
                                    <button class="btn btn-success btn-sm" onclick="adminFunctions.approveRedeemRequest('<?php echo $request['id']; ?>')">
                                        <i class="fas fa-check"></i>
                                        Approve
                                    </button>
                                    <button class="btn btn-danger btn-sm" onclick="adminFunctions.rejectRedeemRequest('<?php echo $request['id']; ?>')">
                                        <i class="fas fa-times"></i>
                                        Reject
                                    </button>
                                <?php else: ?>
                                    <span class="status-note">
                                        <?php if ($request['status'] === 'approved'): ?>
                                            <i class="fas fa-check-circle" style="color: #27ae60;"></i>
                                            Approved on <?php echo date('M d, Y', strtotime($request['updated_at'])); ?>
                                        <?php elseif ($request['status'] === 'rejected'): ?>
                                            <i class="fas fa-times-circle" style="color: #e74c3c;"></i>
                                            Rejected on <?php echo date('M d, Y', strtotime($request['updated_at'])); ?>
                                            <?php if ($request['rejection_reason']): ?>
                                                <br>
                                                <small>Reason: <?php echo htmlspecialchars($request['rejection_reason']); ?></small>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
.user-info strong {
    color: #2c3e50;
    font-size: 1rem;
}

.user-info small {
    color: #6c757d;
    font-size: 0.8rem;
}

.payment-method {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: #495057;
    font-weight: 600;
}

.payment-method i {
    color: #f39c12;
}

.pending-count {
    background: #fff3cd;
    color: #856404;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.status-note {
    font-size: 0.8rem;
    color: #6c757d;
}

.table-responsive {
    overflow-x: auto;
}

@media (max-width: 768px) {
    .admin-table th,
    .admin-table td {
        padding: 0.8rem;
        font-size: 0.9rem;
    }
    
    .btn-sm {
        padding: 0.2rem 0.5rem;
        font-size: 0.7rem;
    }
}
</style>
