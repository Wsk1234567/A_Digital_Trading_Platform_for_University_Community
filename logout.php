<?php
session_start();
require_once 'config/database.php';

// Clear session token from database if exists
if (isset($_SESSION['session_token'])) {
    try {
        $database = new Database();
        $conn = $database->getConnection();
        
        $stmt = $conn->prepare("DELETE FROM sessions WHERE session_token = ?");
        $stmt->execute([$_SESSION['session_token']]);
    } catch (Exception $e) {
        // Log error but continue with logout
        error_log("Logout error: " . $e->getMessage());
    }
}

// Destroy all session data
session_destroy();

// Redirect to homepage
header('Location: index.php');
exit;
?> 