<?php
session_start();
header('Content-Type: application/json');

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

    $sql = "SELECT o.*, i.item_name, i.item_image, i.category,
                   bu.first_name AS buyer_first_name, bu.last_name AS buyer_last_name, bu.student_id AS buyer_student_id,
                   su.first_name AS seller_first_name, su.last_name AS seller_last_name, su.student_id AS seller_student_id
            FROM orders o
            JOIN items i ON o.item_id = i.id
            JOIN users bu ON o.buyer_id = bu.id
            JOIN users su ON o.seller_id = su.id
            WHERE o.order_status IN ('pending','completed')
              AND (
                :q = ''
                OR i.item_name LIKE :like
                OR bu.first_name LIKE :like OR bu.last_name LIKE :like OR bu.student_id LIKE :like
                OR su.first_name LIKE :like OR su.last_name LIKE :like OR su.student_id LIKE :like
            )
            ORDER BY o.created_at DESC
            LIMIT 20";

    $stmt = $db->prepare($sql);
    $like = "%" . $q . "%";
    $stmt->bindValue(':q', $q);
    $stmt->bindValue(':like', $like);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    ob_start();
    if (empty($rows)) {
        echo '<tr><td colspan="8" style="text-align:center; padding:2rem; color:#666;">No transactions found</td></tr>';
    } else {
        foreach ($rows as $t) {
            echo '<tr>';
            echo '<td><div class="transaction-info">';
            if (!empty($t['item_image'])) {
                $img = htmlspecialchars($t['item_image']);
                $alt = htmlspecialchars($t['item_name']);
                echo '<div class="item-image"><img src="../uploads/item_images/' . $img . '" alt="' . $alt . '" style="width:50px; height:50px; object-fit:cover; border-radius:6px;"></div>';
            }
            echo '<div class="transaction-details">';
            echo '<strong>' . htmlspecialchars($t['item_name']) . '</strong>';
            echo '<br><small>Transaction ID: ' . htmlspecialchars($t['id']) . '</small>';
            echo '<br><small><i class="fas fa-map-marker-alt"></i> ' . htmlspecialchars($t['pickup_location']) . '</small>';
            echo '</div></div></td>';

            echo '<td><strong>' . htmlspecialchars($t['buyer_first_name'] . ' ' . $t['buyer_last_name']) . '</strong><br><small>ID: ' . htmlspecialchars($t['buyer_student_id']) . '</small></td>';
            echo '<td><strong>' . htmlspecialchars($t['seller_first_name'] . ' ' . $t['seller_last_name']) . '</strong><br><small>ID: ' . htmlspecialchars($t['seller_student_id']) . '</small></td>';
            $amount = (int)$t['order_amount'];
            echo '<td><strong class="amount">' . $amount . ' Coins</strong></td>';
            echo '<td><span class="status-badge status-' . htmlspecialchars($t['order_status']) . '">' . ucfirst(htmlspecialchars($t['order_status'])) . '</span></td>';
            echo '<td><span class="category-badge category-' . htmlspecialchars($t['category']) . '">' . ucfirst(htmlspecialchars($t['category'])) . '</span></td>';
            echo '<td><small>' . date('M d, Y H:i', strtotime($t['created_at'])) . '</small></td>';
            echo '<td><div class="action-buttons"><button class="btn btn-danger btn-sm" onclick="deleteTransaction(\'' . htmlspecialchars($t['id']) . '\')" title="Delete Transaction"><i class=\"fas fa-trash\"></i> Delete</button></div></td>';
            echo '</tr>';
        }
    }
    $html = ob_get_clean();

    echo json_encode(['success' => true, 'html' => $html, 'note' => 'Showing up to 20 results']);
} catch (Exception $e) {
    error_log('admin_search_transactions error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
?>

