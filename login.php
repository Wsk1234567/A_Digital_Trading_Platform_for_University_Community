<?php
session_start();
require_once 'config/database.php';

$register_success = isset($_GET['register']) && $_GET['register'] === 'success';
$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $admin_key = trim($_POST['admin_key'] ?? '');

    if (empty($email)) {
        $error = 'Email is required.';
    } elseif (empty($password)) {
        $error = 'Password is required.';
    } else {
        $database = new Database();
        $conn = $database->getConnection();
        // Get user from database
        $stmt = $conn->prepare("
            SELECT u.*, un.name as university_name 
            FROM users u 
            JOIN universities un ON u.university_id = un.id 
            WHERE u.email = ?
        ");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            $error = 'Invalid email or password.';
        } elseif (!password_verify($password, $user['password_hash'])) {
            $error = 'Invalid email or password.';
        } else {
            // Admin key check
            $is_admin_login = str_contains(strtolower($email), '@admin.firstcity.edu.my');
            if ($is_admin_login) {
                $correct_admin_key = "admin123";
                if ($admin_key !== $correct_admin_key) {
                    $error = 'Invalid admin key.';
                } else {
                    if (!$user['is_admin']) {
                        $stmt = $conn->prepare("UPDATE users SET is_admin = 1 WHERE id = ?");
                        $stmt->execute([$user['id']]);
                        $user['is_admin'] = true;
                    }
                }
            }
            // If no error, login success
            if (empty($error)) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['student_id'] = $user['student_id'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name'] = $user['last_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['profile_picture'] = $user['profile_picture'];
                $_SESSION['university_id'] = $user['university_id'];
                $_SESSION['university_name'] = $user['university_name'];
                $_SESSION['is_admin'] = $user['is_admin'];
                $_SESSION['user_level'] = $user['user_level'];
                $_SESSION['uni_coins'] = $user['uni_coins'];
                $_SESSION['seller_wallet'] = $user['seller_wallet'];
                header('Location: index.php');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - UniTrade</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    <div class="container">
        <div class="login-form-container">
            <h1 class="form-title">
                <i class="fas fa-sign-in-alt"></i>
                Welcome Back
            </h1>

            <?php if (!empty($error)): ?>
                <div class="error-message" style="display:block; text-align:center; margin-bottom:15px;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            <form id="loginForm" action="login.php" method="POST">
                <div class="form-group">
                    <label for="email">
                        <i class="fas fa-envelope"></i>
                        Email Address
                    </label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                </div>
                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i>
                        Password
                    </label>
                    <input type="password" id="password" name="password" required>
                </div>
                <!-- Admin Key Section (hidden by default) -->
                <div class="admin-section" id="adminSection" style="display:none;">
                    <h3>
                        <i class="fas fa-shield-alt"></i>
                        Admin Authentication
                    </h3>
                    <div class="form-group">
                        <label for="admin_key">
                            <i class="fas fa-key"></i>
                            Admin Key
                        </label>
                        <input type="password" id="admin_key" name="admin_key" placeholder="Enter admin key">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt"></i>
                    Login
                </button>
            </form>
            <div class="form-links">
                Don't have an account? 
                <a href="register.php">
                    <i class="fas fa-user-plus"></i>
                    Register here
                </a>
            </div>
        </div>
    </div>
    <script>
    // Show admin key input if email contains @admin
    document.addEventListener('DOMContentLoaded', function() {
        var emailInput = document.getElementById('email');
        var adminSection = document.getElementById('adminSection');
        emailInput.addEventListener('input', function() {
            if (this.value.toLowerCase().includes('@admin')) {
                adminSection.style.display = 'block';
            } else {
                adminSection.style.display = 'none';
            }
        });
        
        // Show registration success popup if redirected from register page
        <?php if ($register_success): ?>
        showRegistrationSuccessPopup();
        <?php endif; ?>
    });
    
    function showRegistrationSuccessPopup() {
        // Create popup element
        var popup = document.createElement('div');
        popup.style.cssText = `
            position: fixed;
            top: -100px;
            left: 50%;
            transform: translateX(-50%);
            background: linear-gradient(135deg, #4CAF50, #45a049);
            color: white;
            padding: 15px 25px;
            border-radius: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            font-size: 16px;
            font-weight: 500;
            z-index: 1000;
            transition: top 0.5s ease-out, opacity 0.5s ease-out;
        `;
        popup.innerHTML = '<i class="fas fa-check-circle"></i> Registration successful! Please login.';
        
        // Add popup to page
        document.body.appendChild(popup);
        
        // Trigger animation after a small delay
        setTimeout(function() {
            popup.style.top = '20px';
        }, 10);
        
        // Remove popup after 3 seconds
        setTimeout(function() {
            popup.style.opacity = '0';
            popup.style.top = '-100px';
            setTimeout(function() {
                if (popup.parentNode) {
                    popup.parentNode.removeChild(popup);
                }
            }, 500);
        }, 2500);
    }
    </script>
</body>
</html> 