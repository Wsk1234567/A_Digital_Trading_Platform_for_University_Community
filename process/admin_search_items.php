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

    $sql = "SELECT i.*, u.first_name AS seller_first_name, u.last_name AS seller_last_name, u.student_id AS seller_student_id,
                   un.name AS university_name
            FROM items i
            JOIN users u ON i.seller_id = u.id
            LEFT JOIN universities un ON u.university_id = un.id
            WHERE (
                :q = ''
                OR i.item_name LIKE :like
                OR i.category LIKE :like
                OR u.first_name LIKE :like
                OR u.last_name LIKE :like
                OR u.student_id LIKE :like
            )
            ORDER BY i.created_at DESC
            LIMIT 20";

    $stmt = $db->prepare($sql);
    $like = "%" . $q . "%";
    $stmt->bindValue(':q', $q);
    $stmt->bindValue(':like', $like);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    ob_start();
    if (empty($rows)) {
        echo '<tr><td colspan="6" style="text-align:center; padding:2rem; color:#666;">No items found</td></tr>';
    } else {
        foreach ($rows as $item) {
            echo '<tr>';
            echo '<td><div class="item-info">';
            if (!empty($item['item_image'])) {
                $img = htmlspecialchars($item['item_image']);
                $alt = htmlspecialchars($item['item_name']);
                echo '<div class="item-image"><img src="../uploads/item_images/' . $img . '" alt="' . $alt . '" style="width:60px; height:60px; object-fit:cover; border-radius:8px;"></div>';
            }
            echo '<div class="item-details">';
            echo '<strong>' . htmlspecialchars($item['item_name']) . '</strong>';
            $desc = $item['item_description'] ?? '';
            $short = htmlspecialchars(mb_substr($desc, 0, 100)) . (mb_strlen($desc) > 100 ? '...' : '');
            echo '<br><small>' . $short . '</small>';
            echo '<br><small><i class="fas fa-map-marker-alt"></i> ' . htmlspecialchars($item['pickup_point']) . '</small>';
            echo '</div></div></td>';

            echo '<td><strong>' . htmlspecialchars($item['seller_first_name'] . ' ' . $item['seller_last_name']) . '</strong>';
            echo '<br><small>ID: ' . htmlspecialchars($item['seller_student_id']) . '</small>';
            echo '<br><small>' . htmlspecialchars($item['university_name'] ?? 'N/A') . '</small></td>';

            $price = (int)$item['item_price'];
            echo '<td><strong class="price">' . $price . ' Coins</strong>';
            $cond = $item['condition_status'] ?? '';
            $condText = $cond ? ucfirst(str_replace('_', ' ', $cond)) : 'N/A';
            echo '<br><small>Condition: ' . htmlspecialchars($condText) . '</small></td>';

            echo '<td><span class="category-badge category-' . htmlspecialchars($item['category']) . '">' . ucfirst(htmlspecialchars($item['category'])) . '</span></td>';

            echo '<td><span class="status-badge status-' . htmlspecialchars($item['status']) . '">' . ucfirst(htmlspecialchars($item['status'])) . '</span></td>';

            echo '<td><div class="action-buttons">';
            echo '<button class="btn btn-primary btn-sm" onclick="viewItemDetails(\'' . htmlspecialchars($item['id']) . '\')" title="View Details"><i class="fas fa-eye"></i></button> ';
            echo '<button class="btn btn-secondary btn-sm" onclick="editItem(\'' . htmlspecialchars($item['id']) . '\')" title="Edit Item"><i class="fas fa-edit"></i></button> ';
            echo '<button class="btn btn-danger btn-sm" onclick="adminFunctions.deleteItem(\'' . htmlspecialchars($item['id']) . '\')" title="Delete Item"><i class="fas fa-trash"></i></button>';
            echo '</div></td>';

            echo '</tr>';
        }
    }
    $html = ob_get_clean();

    echo json_encode(['success' => true, 'html' => $html, 'note' => 'Showing up to 20 results']);
} catch (Exception $e) {
    error_log('admin_search_items error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
?>

