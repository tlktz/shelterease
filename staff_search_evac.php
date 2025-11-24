<?php
session_start();
include "connection.php";

// Check if staff is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 2) {
    http_response_code(403);
    exit("Unauthorized");
}

$staffId = $_SESSION['user_id'];

// Get the evacuation center assigned to the staff
$stmt = $conn->prepare("SELECT evac_id FROM evacuation_info WHERE staff = ? LIMIT 1");
$stmt->execute([$staffId]);
$center = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$center) {
    echo '<tr><td colspan="5">No evacuation center assigned.</td></tr>';
    exit;
}

$evacId = (int)$center['evac_id'];
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

if ($search !== '') {
    $stmt = $conn->prepare("
        SELECT 
            ri.room_id,
            ri.room_name,
            COALESCE(rc.room_capacity, 0) AS maximum_capacity,
            rs.room_status_label,
            (SELECT COUNT(*) FROM evacuee_info ei WHERE ei.room_id = ri.room_id) AS current_evacuees
        FROM room_info ri
        LEFT JOIN room_capacity rc ON ri.room_id = rc.room_id
        LEFT JOIN room_status rs ON ri.room_status = rs.room_status_id
        WHERE ri.evac_id = :evac_id
          AND (
              ri.room_id LIKE :q
              OR rc.room_capacity LIKE :q
          )
        ORDER BY ri.room_id ASC
    ");
    $stmt->bindValue(':evac_id', $evacId);
    $stmt->bindValue(':q', "%{$search}%");
} else {
    $stmt = $conn->prepare("
        SELECT 
            ri.room_id,
            ri.room_name,
            COALESCE(rc.room_capacity, 0) AS maximum_capacity,
            rs.room_status_label,
            (SELECT COUNT(*) FROM evacuee_info ei WHERE ei.room_id = ri.room_id) AS current_evacuees
        FROM room_info ri
        LEFT JOIN room_capacity rc ON ri.room_id = rc.room_id
        LEFT JOIN room_status rs ON ri.room_status = rs.room_status_id
        WHERE ri.evac_id = :evac_id
        ORDER BY ri.room_id ASC
    ");
    $stmt->bindValue(':evac_id', $evacId);
}

$stmt->execute();
$rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Output table rows
if ($rooms) {
    foreach ($rooms as $room) {
        echo '<tr>'
           . '<td>' . htmlspecialchars($room['room_id']) . '</td>'
           . '<td>' . htmlspecialchars($room['current_evacuees']) . '</td>'
           . '<td>' . htmlspecialchars($room['maximum_capacity']) . '</td>'
           . '<td class="action">'
             . '<div class="action_div">'
               . '<button class="btn btn-sm btn-primary edit_btn" data-id="' . $room['room_id'] . '">'
               . '<img class="edit_img" src="../a_admin/images/edit.svg" alt="Edit"> </button>'
               . '<button class="btn btn-sm btn-danger delete_btn" onclick="deletes(' . $room['room_id'] . ')">'
               . '<img class="delete_img" src="../a_admin/images/delete.svg" alt="Delete"> </button>'
             . '</div>'
           . '</td>'
           . '</tr>';
    }
} else {
    echo '<tr><td colspan="5">No rooms found.</td></tr>';
}
?>
