<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit();
}

// Check if file was uploaded
if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']);
    exit();
}

$file = $_FILES['avatar'];
$user_id = $_SESSION['user_id'];

// Validate file type
$allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
if (!in_array($file['type'], $allowed_types)) {
    echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, and GIF are allowed']);
    exit();
}

// Validate file size (max 5MB)
if ($file['size'] > 5 * 1024 * 1024) {
    echo json_encode(['success' => false, 'message' => 'File size too large. Maximum size is 5MB']);
    exit();
}

// Create uploads directory if it doesn't exist
$upload_dir = '../uploads/profile_pictures/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Generate unique filename
$file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = 'avatar_' . $user_id . '_' . time() . '.' . $file_extension;
$filepath = $upload_dir . $filename;

// Move uploaded file
if (move_uploaded_file($file['tmp_name'], $filepath)) {
    // Update database
    require_once '../config/database.php';
    $database = new Database();
    $db = $database->getConnection();
    
    // Get old profile picture to delete
    $stmt = $db->prepare("SELECT profile_picture FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $old_picture = $stmt->fetchColumn();
    
    // Update user's profile picture
    $stmt = $db->prepare("UPDATE users SET profile_picture = ? WHERE id = ?");
    if ($stmt->execute([$filename, $user_id])) {
        // Update session
        $_SESSION['profile_picture'] = $filename;
        
        // Delete old profile picture if it exists and is not default
        if ($old_picture && $old_picture !== 'default-avatar.png' && file_exists($upload_dir . $old_picture)) {
            unlink($upload_dir . $old_picture);
        }
        
        echo json_encode(['success' => true, 'message' => 'Avatar updated successfully']);
    } else {
        // Delete uploaded file if database update failed
        unlink($filepath);
        echo json_encode(['success' => false, 'message' => 'Failed to update database']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save uploaded file']);
}
?>
