<?php
// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header('Location: ../login.php');
    exit();
}

require_once '../config/database.php';

// Handle feedback deletion
if (isset($_POST['delete_feedback']) && isset($_POST['feedback_id'])) {
    $feedback_id = $_POST['feedback_id'];
    
    try {
        $stmt = $db->prepare("DELETE FROM feedback WHERE id = ?");
        $stmt->execute([$feedback_id]);
        
        $success_message = "Feedback deleted successfully!";
    } catch (PDOException $e) {
        $error_message = "Error deleting feedback: " . $e->getMessage();
    }
}

// Fetch all feedback with user information
try {
    $stmt = $db->prepare("
        SELECT f.*, u.first_name, u.last_name, u.email 
        FROM feedback f 
        JOIN users u ON f.user_id = u.id 
        ORDER BY f.created_at DESC
    ");
    $stmt->execute();
    $feedback_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Error fetching feedback: " . $e->getMessage();
    $feedback_list = [];
}

// Calculate statistics
$total_feedback = count($feedback_list);
$avg_rating = 0;
$rating_counts = array_fill(1, 5, 0);

if ($total_feedback > 0) {
    $total_rating = 0;
    foreach ($feedback_list as $feedback) {
        $total_rating += $feedback['rating'];
        $rating_counts[$feedback['rating']]++;
    }
    $avg_rating = round($total_rating / $total_feedback, 1);
}
?>

<!-- Feedback Management Content -->
            <div class="admin-header">
                <h1><i class="fas fa-comment-dots"></i> Feedback Management</h1>
                <p>Manage user feedback and ratings</p>
            </div>
            
            <?php if (isset($success_message)): ?>
                <div class="alert alert-success"><?php echo $success_message; ?></div>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger"><?php echo $error_message; ?></div>
            <?php endif; ?>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-comments"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $total_feedback; ?></h3>
                        <p>Total Feedback</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $avg_rating; ?></h3>
                        <p>Average Rating</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-thumbs-up"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $rating_counts[5] + $rating_counts[4]; ?></h3>
                        <p>Positive Reviews (4-5 stars)</p>
                    </div>
                </div>
            </div>
            
            <!-- Rating Distribution -->
            <div class="rating-distribution">
                <h3>Rating Distribution</h3>
                <div class="rating-bars">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <div class="rating-bar">
                            <span class="rating-label"><?php echo $i; ?> <i class="fas fa-star"></i></span>
                            <div class="rating-progress">
                                <div class="rating-fill" style="width: <?php echo $total_feedback > 0 ? ($rating_counts[$i] / $total_feedback) * 100 : 0; ?>%"></div>
                            </div>
                            <span class="rating-count"><?php echo $rating_counts[$i]; ?></span>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
            
            <!-- Feedback List -->
            <div class="feedback-list">
                <h3>All Feedback</h3>
                
                <?php if (empty($feedback_list)): ?>
                    <div class="no-data">
                        <i class="fas fa-comment-slash"></i>
                        <p>No feedback available</p>
                    </div>
                <?php else: ?>
                    <div class="table-container">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Rating</th>
                                    <th>Comment</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($feedback_list as $feedback): ?>
                                    <tr>
                                        <td>
                                            <div class="user-info">
                                                <strong><?php echo htmlspecialchars($feedback['first_name'] . ' ' . $feedback['last_name']); ?></strong>
                                                <small><?php echo htmlspecialchars($feedback['email']); ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="rating-display">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <i class="fas fa-star <?php echo $i <= $feedback['rating'] ? 'filled' : ''; ?>"></i>
                                                <?php endfor; ?>
                                                <span class="rating-number"><?php echo $feedback['rating']; ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="comment-text">
                                                <?php echo htmlspecialchars(substr($feedback['comment'], 0, 100)); ?>
                                                <?php if (strlen($feedback['comment']) > 100): ?>
                                                    <span class="comment-more">...</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="date-info">
                                                <?php echo date('M j, Y', strtotime($feedback['created_at'])); ?>
                                                <small><?php echo date('g:i A', strtotime($feedback['created_at'])); ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <button class="btn btn-info btn-sm" onclick="viewFeedback(<?php echo $feedback['id']; ?>, '<?php echo htmlspecialchars($feedback['comment']); ?>', <?php echo $feedback['rating']; ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this feedback?')">
                                                    <input type="hidden" name="feedback_id" value="<?php echo $feedback['id']; ?>">
                                                    <button type="submit" name="delete_feedback" class="btn btn-danger btn-sm">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Feedback View Modal -->
        <div id="feedbackModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Feedback Details</h3>
                    <span class="close">&times;</span>
                </div>
                <div class="modal-body">
                    <div class="feedback-details">
                        <div class="rating-display-modal">
                            <label>Rating:</label>
                            <div id="modalRating"></div>
                        </div>
                        <div class="comment-display">
                            <label>Comment:</label>
                            <p id="modalComment"></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <script>
            // Modal functionality
            const modal = document.getElementById('feedbackModal');
            const closeBtn = document.querySelector('.close');
            
            closeBtn.onclick = function() {
                modal.style.display = 'none';
            }
            
            window.onclick = function(event) {
                if (event.target == modal) {
                    modal.style.display = 'none';
                }
            }
            
            function viewFeedback(id, comment, rating) {
                document.getElementById('modalRating').innerHTML = generateStars(rating);
                document.getElementById('modalComment').textContent = comment;
                modal.style.display = 'block';
            }
            
            function generateStars(rating) {
                let stars = '';
                for (let i = 1; i <= 5; i++) {
                    stars += `<i class="fas fa-star ${i <= rating ? 'filled' : ''}"></i>`;
                }
                stars += `<span class="rating-number">${rating}</span>`;
                return stars;
            }
        </script>
