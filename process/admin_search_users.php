<?php
session_start();
header('Content-Type: application/json');

// Admin only
if (!isset($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../config/database.php';

try {
    $body = json_decode(file_get_contents('php://input'), true);
    $q = isset($body['q']) ? trim($body['q']) : '';

    $database = new Database();
    $db = $database->getConnection();

    $sql = "SELECT u.*, un.name AS university_name
            FROM users u
            LEFT JOIN universities un ON u.university_id = un.id
            WHERE (
                :q = ''
                OR u.first_name LIKE :like
                OR u.last_name LIKE :like
                OR u.email LIKE :like
                OR u.student_id LIKE :like
            )
            ORDER BY u.created_at DESC
            LIMIT 20";

    $stmt = $db->prepare($sql);
    $like = "%" . $q . "%";
    $stmt->bindValue(':q', $q);
    $stmt->bindValue(':like', $like);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Build tbody HTML
    ob_start();
    if (empty($rows)) {
        echo '<tr><td colspan="6" style="text-align: center; padding: 3rem;">No users found</td></tr>';
    } else {
        foreach ($rows as $user) {
            $fullName = htmlspecialchars($user['first_name'] . ' ' . $user['last_name']);
            $studentId = htmlspecialchars($user['student_id']);
            $email = htmlspecialchars($user['email']);
            $univ = htmlspecialchars($user['university_name'] ?? 'N/A');
            $created = $user['created_at'] ? date('M d, Y', strtotime($user['created_at'])) : '';
            $coins = isset($user['uni_coins']) ? (int)$user['uni_coins'] : 0;
            $sellerWallet = isset($user['seller_wallet']) ? (int)$user['seller_wallet'] : 0;
            $isAdmin = !empty($user['is_admin']);
            echo '<tr>';
            echo '<td><strong>' . $fullName . '</strong><br><small>ID: ' . $studentId . '</small><br><small>Joined: ' . $created . '</small></td>';
            echo '<td><div class="contact-info"><div>' . $email . '</div></div></td>';
            echo '<td><span class="university-name">' . $univ . '</span></td>';
            echo '<td><div class="wallet-info">';
            echo '<div class="coins"><i class="fas fa-coins"></i> ' . $coins . ' Coins</div>';
            if ($sellerWallet > 0) {
                echo '<div class="seller-wallet"><i class="fas fa-wallet"></i> ' . $sellerWallet . ' Coins</div>';
            }
            echo '</div></td>';
            echo '<td><span class="status-badge status-' . ($isAdmin ? 'admin' : 'user') . '">' . ($isAdmin ? 'Admin' : 'User') . '</span></td>';
            echo '<td><div class="action-buttons">';
            echo '<button class="btn btn-primary btn-sm" onclick="viewUserDetails(\'' . htmlspecialchars($user['id']) . '\')"><i class="fas fa-eye"></i> View</button> ';
            echo '<button class="btn btn-secondary btn-sm" onclick="editUser(\'' . htmlspecialchars($user['id']) . '\')"><i class="fas fa-edit"></i> Edit</button> ';
            if (!$isAdmin) {
                echo '<button class="btn btn-danger btn-sm" onclick="adminFunctions.deleteUser(\'' . htmlspecialchars($user['id']) . '\')"><i class="fas fa-trash"></i> Delete</button>';
            }
            echo '</div></td>';
            echo '</tr>';
        }
    }
    $html = ob_get_clean();

    echo json_encode(['success' => true, 'html' => $html, 'note' => 'Showing up to 20 results']);
} catch (Exception $e) {
    error_log('admin_search_users error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
?>

