<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Include database connection
require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get user information
$user_id = $_SESSION['user_id'];
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    $errors = [];
    
    // Validation
    if (empty($first_name)) {
        $errors[] = "First name is required";
    }
    if (empty($last_name)) {
        $errors[] = "Last name is required";
    }
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    // Check if email already exists (excluding current user)
    if (!empty($email)) {
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user_id]);
        if ($stmt->fetch()) {
            $errors[] = "Email already exists";
        }
    }
    
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            if (!empty($password)) {
                // Update with new password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, password = ? WHERE id = ?");
                $stmt->execute([$first_name, $last_name, $email, $hashed_password, $user_id]);
            } else {
                // Update without password
                $stmt = $db->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ? WHERE id = ?");
                $stmt->execute([$first_name, $last_name, $email, $user_id]);
            }
            
            // Update session
            $_SESSION['first_name'] = $first_name;
            $_SESSION['last_name'] = $last_name;
            $_SESSION['email'] = $email;
            
            $db->commit();
            
            // Redirect back to profile with success message
            header('Location: profile.php?success=1');
            exit();
            
        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = "An error occurred. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - UniTrade</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/profile.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="profile-container">
        <div class="edit-profile-header">
            <a href="profile.php" class="back-btn">
                <i class="fas fa-arrow-left"></i>
                Back to Profile
            </a>
            <h1><i class="fas fa-user-edit"></i> Edit Personal Information</h1>
        </div>

        <div class="edit-profile-content">
            <?php if (!empty($errors)): ?>
                <div class="error-messages">
                    <?php foreach ($errors as $error): ?>
                        <div class="error-message">
                            <i class="fas fa-exclamation-circle"></i>
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="edit-profile-form">
                <div class="form-section">
                    <h2><i class="fas fa-user"></i> Basic Information</h2>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="first-name">First Name</label>
                            <input type="text" id="first-name" name="first_name" 
                                   value="<?php echo htmlspecialchars($user['first_name']); ?>" 
                                   class="form-input" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="last-name">Last Name</label>
                            <input type="text" id="last-name" name="last_name" 
                                   value="<?php echo htmlspecialchars($user['last_name']); ?>" 
                                   class="form-input" required>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <h2><i class="fas fa-envelope"></i> Contact Information</h2>
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" 
                               value="<?php echo htmlspecialchars($user['email']); ?>" 
                               class="form-input" required>
                    </div>
                </div>

                <div class="form-section">
                    <h2><i class="fas fa-lock"></i> Security</h2>
                    <div class="form-group">
                        <label for="password">New Password</label>
                        <input type="password" id="password" name="password" 
                               class="form-input" placeholder="Leave blank to keep current password">
                        <small class="form-help">
                            Leave blank if you don't want to change your password
                        </small>
                    </div>
                </div>

                <div class="form-section">
                    <h2><i class="fas fa-info-circle"></i> Read-Only Information</h2>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Student ID</label>
                            <input type="text" value="<?php echo htmlspecialchars($user['student_id']); ?>" 
                                   class="form-input readonly" readonly>
                            <small class="form-help">
                                Student ID cannot be changed
                            </small>
                        </div>
                        
                        <div class="form-group">
                            <label>School Name</label>
                            <input type="text" value="<?php echo htmlspecialchars($user['school_name']); ?>" 
                                   class="form-input readonly" readonly>
                            <small class="form-help">
                                School name cannot be changed
                            </small>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="window.location.href='profile.php'">
                        <i class="fas fa-times"></i>
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="assets/js/edit-profile.js"></script>
</body>
</html>
