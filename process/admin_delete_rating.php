<?php
session_start();
header('Content-Type: application/json');

// Check if user is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Get input data
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Invalid input data']);
    exit();
}

$rating_id = $input['rating_id'] ?? null;
if (!$rating_id) {
    echo json_encode(['success' => false, 'message' => 'Missing rating ID']);
    exit();
}

try {
    require_once '../config/database.php';
    $database = new Database();
    $db = $database->getConnection();
    
    // Check if rating exists
    $stmt = $db->prepare("SELECT rating_id FROM ratings WHERE rating_id = ?");
    $stmt->execute([$rating_id]);
    
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Rating not found']);
        exit();
    }
    
    // Delete the rating
    $stmt = $db->prepare("DELETE FROM ratings WHERE rating_id = ?");
    $stmt->execute([$rating_id]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Rating deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to delete rating']);
    }
    
} catch (Exception $e) {
    error_log("Error deleting rating: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while deleting the rating: ' . $e->getMessage()]);
}
?>