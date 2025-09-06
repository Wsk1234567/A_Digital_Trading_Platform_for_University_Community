<?php
require_once 'config/database.php';

// Get universities for dropdown
$database = new Database();
$conn = $database->getConnection();

$universities = [];
try {
    $stmt = $conn->prepare("SELECT id, name FROM universities ORDER BY name");
    $stmt->execute();
    $universities = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Handle error silently for now
}

// Initialize variables
$student_id = $first_name = $last_name = $email = $university_id = '';
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get and sanitize input
    $student_id = trim($_POST['student_id'] ?? '');
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $university_id = trim($_POST['university_id'] ?? '');

    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validation
    if (empty($student_id)) {
        $errors['student_id'] = 'Student ID is required';
    } elseif (strlen($student_id) < 5) {
        $errors['student_id'] = 'Student ID must be at least 5 characters';
    }

    if (empty($first_name)) {
        $errors['first_name'] = 'First name is required';
    }
    if (empty($last_name)) {
        $errors['last_name'] = 'Last name is required';
    }

    if (empty($email)) {
        $errors['email'] = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Invalid email format';
    } elseif (!str_ends_with($email, 'edu.my')) {
        $errors['email'] = 'Email must end with edu.my';
    }

    if (empty($university_id)) {
        $errors['university_id'] = 'University selection is required';
    }



    if (empty($password)) {
        $errors['password'] = 'Password is required';
    } elseif (strlen($password) < 6) {
        $errors['password'] = 'Password must be at least 6 characters';
    }
    if ($password !== $confirm_password) {
        $errors['confirm_password'] = 'Passwords do not match';
    }

    // Check if email already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $errors['email'] = 'This email is already registered.';
    }
    // Check if student ID already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE student_id = ?");
    $stmt->execute([$student_id]);
    if ($stmt->fetch()) {
        $errors['student_id'] = 'This student ID is already registered.';
    }

    // Set default profile picture
    $profile_picture = 'default-avatar.png';

    // If no errors, insert user and redirect
    if (empty($errors)) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        // Generate custom user ID
        $stmt = $conn->prepare("SELECT id FROM users ORDER BY id DESC LIMIT 1");
        $stmt->execute();
        $last_id = $stmt->fetchColumn();
        if ($last_id) {
            $number = intval(substr($last_id, 1));
            $next_number = $number + 1;
        } else {
            $next_number = 1;
        }
        $user_id = 'U' . str_pad($next_number, 5, '0', STR_PAD_LEFT);
        $stmt = $conn->prepare("
            INSERT INTO users (id, student_id, first_name, last_name, email, password_hash, university_id, profile_picture)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $result = $stmt->execute([
            $user_id,
            $student_id,
            $first_name,
            $last_name,
            $email,
            $password_hash,
            $university_id,
            $profile_picture
        ]);
        if ($result) {
            header('Location: login.php?register=success');
            exit;
        } else {
            $errors['general'] = 'Registration failed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - UniTrade</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    <div class="container">
        <div class="form-container">
            <h1 class="form-title">
                <i class="fas fa-user-plus"></i>
                Create Account
            </h1>
            <?php if (!empty($errors['general'])): ?>
                <div class="error-message" style="display:block; text-align:center; margin-bottom:15px;">
                    <?php echo $errors['general']; ?>
                </div>
            <?php endif; ?>
            <form id="registerForm" action="register.php" method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label for="student_id">
                            <i class="fas fa-id-card"></i>
                            Student ID
                        </label>
                        <input type="text" id="student_id" name="student_id" value="<?php echo htmlspecialchars($student_id); ?>" required>
                        <?php if (!empty($errors['student_id'])): ?>
                            <div class="error-message" style="display:block;"> <?php echo $errors['student_id']; ?> </div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="email">
                            <i class="fas fa-envelope"></i>
                            Email Address (edu.my)
                        </label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                        <?php if (!empty($errors['email'])): ?>
                            <div class="error-message" style="display:block;"> <?php echo $errors['email']; ?> </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="first_name">
                            <i class="fas fa-user"></i>
                            First Name
                        </label>
                        <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($first_name); ?>" required>
                        <?php if (!empty($errors['first_name'])): ?>
                            <div class="error-message" style="display:block;"> <?php echo $errors['first_name']; ?> </div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="last_name">
                            <i class="fas fa-user"></i>
                            Last Name
                        </label>
                        <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($last_name); ?>" required>
                        <?php if (!empty($errors['last_name'])): ?>
                            <div class="error-message" style="display:block;"> <?php echo $errors['last_name']; ?> </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="form-group">
                    <label for="university">
                        <i class="fas fa-university"></i>
                        University
                    </label>
                    <select id="university" name="university_id" required>
                        <option value="" disabled <?php echo $university_id===''?'selected':''; ?>>Select your university</option>
                        <?php foreach ($universities as $university): ?>
                            <option value="<?php echo $university['id']; ?>" <?php if ($university_id===$university['id']) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($university['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($errors['university_id'])): ?>
                        <div class="error-message" style="display:block;"> <?php echo $errors['university_id']; ?> </div>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i>
                        Password
                    </label>
                    <input type="password" id="password" name="password" required>
                    <?php if (!empty($errors['password'])): ?>
                        <div class="error-message" style="display:block;"> <?php echo $errors['password']; ?> </div>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="confirm_password">
                        <i class="fas fa-lock"></i>
                        Confirm Password
                    </label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                    <?php if (!empty($errors['confirm_password'])): ?>
                        <div class="error-message" style="display:block;"> <?php echo $errors['confirm_password']; ?> </div>
                    <?php endif; ?>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i>
                    Create Account
                </button>
            </form>
            <div class="form-links">
                Already have an account? 
                <a href="login.php">
                    <i class="fas fa-sign-in-alt"></i>
                    Login here
                </a>
            </div>
        </div>
    </div>
</body>
</html> 