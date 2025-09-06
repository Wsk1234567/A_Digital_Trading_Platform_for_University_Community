<?php
// Simple script to setup feedback table
require_once 'config/database.php';

try {
    $pdo = new PDO("mysql:host=localhost;dbname=unitrade_db", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create feedback table
    $sql = "CREATE TABLE IF NOT EXISTS feedback (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id VARCHAR(10) NOT NULL,
        rating TINYINT NOT NULL CHECK (rating >= 1 AND rating <= 5),
        comment TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_user_id (user_id),
        INDEX idx_rating (rating),
        INDEX idx_created_at (created_at)
    )";
    
    $pdo->exec($sql);
    echo "Feedback table created successfully!<br>";
    
    // Insert sample data
    $sample_data = [
        ['U00001', 5, 'Great platform! Easy to use and very helpful for students.'],
        ['U00002', 4, 'Love the interface, but could use more categories.'],
        ['U00003', 5, 'Excellent service, helped me sell my books quickly!']
    ];
    
    $stmt = $pdo->prepare("INSERT INTO feedback (user_id, rating, comment) VALUES (?, ?, ?)");
    
    foreach ($sample_data as $data) {
        try {
            $stmt->execute($data);
            echo "Sample feedback added: " . $data[2] . "<br>";
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) { // Duplicate entry
                echo "Sample feedback already exists.<br>";
            } else {
                echo "Error adding sample feedback: " . $e->getMessage() . "<br>";
            }
        }
    }
    
    echo "<br>Setup complete! You can now use the feedback system.";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
