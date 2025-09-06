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
            WHERE (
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
        echo '<tr><td colspan="7" style="text-align:center; padding:2rem; color:#666;">No orders found</td></tr>';
    } else {
        foreach ($rows as $order) {
            echo '<tr>';
            echo '<td><div class="order-info">';
            if (!empty($order['item_image'])) {
                $img = htmlspecialchars($order['item_image']);
                $alt = htmlspecialchars($order['item_name']);
                echo '<div class="item-image"><img src="../uploads/item_images/' . $img . '" alt="' . $alt . '" style="width:50px; height:50px; object-fit:cover; border-radius:6px;"></div>';
            }
            echo '<div class="order-details">';
            echo '<strong>' . htmlspecialchars($order['item_name']) . '</strong>';
            echo '<br><small>Order ID: ' . htmlspecialchars($order['id']) . '</small>';
            echo '<br><small><i class="fas fa-map-marker-alt"></i> ' . htmlspecialchars($order['pickup_location']) . '</small>';
            if (!empty($order['pickup_time'])) {
                echo '<br><small><i class="fas fa-clock"></i> ' . date('M d, Y H:i', strtotime($order['pickup_time'])) . '</small>';
            }
            echo '</div></div></td>';

            echo '<td><strong>' . htmlspecialchars($order['buyer_first_name'] . ' ' . $order['buyer_last_name']) . '</strong>';
            echo '<br><small>ID: ' . htmlspecialchars($order['buyer_student_id']) . '</small></td>';

            echo '<td><strong>' . htmlspecialchars($order['seller_first_name'] . ' ' . $order['seller_last_name']) . '</strong>';
            echo '<br><small>ID: ' . htmlspecialchars($order['seller_student_id']) . '</small></td>';

            $amount = (int)$order['order_amount'];
            echo '<td><strong class="amount">' . $amount . ' Coins</strong>';
            echo '<br><small>Created: ' . date('M d, Y', strtotime($order['created_at'])) . '</small></td>';

            echo '<td><span class="status-badge status-' . htmlspecialchars($order['order_status']) . '">' . ucfirst(htmlspecialchars($order['order_status'])) . '</span></td>';

            echo '<td><span class="category-badge category-' . htmlspecialchars($order['category']) . '">' . ucfirst(htmlspecialchars($order['category'])) . '</span></td>';

            echo '<td><div class="action-buttons">';
            if ($order['order_status'] === 'pending') {
                echo '<button class="btn btn-success btn-sm" onclick="completeOrder(\'' . htmlspecialchars($order['id']) . '\')" title="Mark Complete"><i class=\"fas fa-check\"></i> Complete</button> ';
            }
            echo '<button class="btn btn-danger btn-sm" onclick="adminFunctions.deleteOrder(\'' . htmlspecialchars($order['id']) . '\')" title="Delete Order"><i class=\"fas fa-trash\"></i> Delete</button>';
            echo '</div></td>';

            echo '</tr>';
        }
    }
    $html = ob_get_clean();

    echo json_encode(['success' => true, 'html' => $html, 'note' => 'Showing up to 20 results']);
} catch (Exception $e) {
    error_log('admin_search_orders error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
?>

