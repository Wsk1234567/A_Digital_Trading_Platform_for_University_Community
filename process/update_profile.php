<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit();
}

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$user_id = $_SESSION['user_id'];
$first_name = trim($_POST['first_name'] ?? '');
$last_name = trim($_POST['last_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

// Validation
if (empty($first_name) || empty($last_name) || empty($email)) {
    echo json_encode(['success' => false, 'message' => 'First name, last name, and email are required']);
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email format']);
    exit();
}

// Check if email is already taken by another user
require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

$stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
$stmt->execute([$email, $user_id]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Email is already taken by another user']);
    exit();
}

// Prepare update query
$update_fields = [];
$params = [];

if (!empty($first_name)) {
    $update_fields[] = "first_name = ?";
    $params[] = $first_name;
}

if (!empty($last_name)) {
    $update_fields[] = "last_name = ?";
    $params[] = $last_name;
}

if (!empty($email)) {
    $update_fields[] = "email = ?";
    $params[] = $email;
}

if (!empty($password)) {
    $update_fields[] = "password = ?";
    $params[] = password_hash($password, PASSWORD_DEFAULT);
}

if (empty($update_fields)) {
    echo json_encode(['success' => false, 'message' => 'No fields to update']);
    exit();
}

// Add user_id to params
$params[] = $user_id;

// Build and execute update query
$sql = "UPDATE users SET " . implode(", ", $update_fields) . " WHERE id = ?";
$stmt = $db->prepare($sql);

if ($stmt->execute($params)) {
    // Update session data
    $_SESSION['first_name'] = $first_name;
    $_SESSION['last_name'] = $last_name;
    $_SESSION['email'] = $email;
    
    echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update profile']);
}
?>
