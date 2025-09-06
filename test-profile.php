<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "Please log in first to test the profile page.";
    echo "<br><a href='login.php'>Login</a>";
    exit();
}

echo "<h1>Profile Page Test</h1>";
echo "<p>User ID: " . $_SESSION['user_id'] . "</p>";
echo "<p>First Name: " . ($_SESSION['first_name'] ?? 'Not set') . "</p>";
echo "<p>Last Name: " . ($_SESSION['last_name'] ?? 'Not set') . "</p>";
echo "<p>Email: " . ($_SESSION['email'] ?? 'Not set') . "</p>";
echo "<p>Role: " . ($_SESSION['role'] ?? 'Not set') . "</p>";
echo "<p>Profile Picture: " . ($_SESSION['profile_picture'] ?? 'Not set') . "</p>";
echo "<p>Uni Coins: " . ($_SESSION['uni_coins'] ?? 'Not set') . "</p>";

echo "<br><a href='profile.php'>Go to Profile Page</a>";
echo "<br><a href='index.php'>Back to Home</a>";
?>
