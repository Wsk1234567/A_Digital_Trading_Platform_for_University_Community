<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Handle form submission
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $comment = trim($_POST['comment']);
    $rating = $_POST['rating'];
    
    if (empty($comment)) {
        $message = '<div class="alert alert-danger">Please enter your feedback comment.</div>';
    } else {
        try {
            require_once 'config/database.php';
            
            $database = new Database();
            $pdo = $database->getConnection();
            
            $stmt = $pdo->prepare("INSERT INTO feedback (user_id, rating, comment, created_at) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$_SESSION['user_id'], $rating, $comment]);
            
            $message = '<div class="alert alert-success">Thank you for your feedback! We appreciate your input.</div>';
            
            // Clear form data after successful submission
            $_POST = array();
            
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger">Sorry, there was an error submitting your feedback. Please try again.</div>';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback - UniTrade</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/feedback.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="feedback-main-container">
        <div class="feedback-section">
            <div class="flex-title">
                <div class="title-line"></div>
                <h1 class="section-title">
                    <i class="fas fa-comment-dots"></i>
                    Feedback
                </h1>
                <div class="title-line"></div>
            </div>
            
            <p class="feedback-subtitle">Help us improve UniTrade by sharing your thoughts</p>
            
            <?php echo $message; ?>
            
            <form class="feedback-form" method="POST" action="">
                <div class="form-group">
                    <label for="rating">How would you rate your experience?</label>
                    <div class="rating-input">
                        <input type="radio" id="star5" name="rating" value="5" required>
                        <label for="star5" class="star-label">
                            <i class="fas fa-star"></i>
                        </label>
                        
                        <input type="radio" id="star4" name="rating" value="4">
                        <label for="star4" class="star-label">
                            <i class="fas fa-star"></i>
                        </label>
                        
                        <input type="radio" id="star3" name="rating" value="3">
                        <label for="star3" class="star-label">
                            <i class="fas fa-star"></i>
                        </label>
                        
                        <input type="radio" id="star2" name="rating" value="2">
                        <label for="star2" class="star-label">
                            <i class="fas fa-star"></i>
                        </label>
                        
                        <input type="radio" id="star1" name="rating" value="1">
                        <label for="star1" class="star-label">
                            <i class="fas fa-star"></i>
                        </label>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="comment">Tell us more about your experience:</label>
                    <textarea 
                        id="comment" 
                        name="comment" 
                        rows="6" 
                        placeholder="Share your thoughts, suggestions, or any issues you encountered..."
                        required
                    ><?php echo isset($_POST['comment']) ? htmlspecialchars($_POST['comment']) : ''; ?></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i>
                        Submit Feedback
                    </button>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i>
                        Back to Home
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>
