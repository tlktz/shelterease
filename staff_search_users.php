<?php
session_start();
include "connection.php";

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : '';
$room_id = isset($_GET['room_id']) ? trim($_GET['room_id']) : '';

$whereParts = [];
$params = [];

// Search filter
if ($search !== '') {
    $whereParts[] = "(evacuee_info.evacuee_first_name LIKE :q OR evacuee_info.evacuee_last_name LIKE :q)";
    $params[':q'] = "%{$search}%";
}

// Room ID filter
if ($room_id !== '') {
    $whereParts[] = "evacuee_info.room_id = :room_id";
    $params[':room_id'] = $room_id;
}

$whereClause = '';
if (!empty($whereParts)) {
    $whereClause = 'WHERE ' . implode(' AND ', $whereParts);
}

// Sorting
$orderClause = 'ORDER BY evacuee_info.evacuee_last_name, evacuee_info.evacuee_first_name';

switch ($sort) {
    case 'age_asc':
        $orderClause = 'ORDER BY evacuee_info.evacuee_age ASC';
        break;
    case 'age_desc':
        $orderClause = 'ORDER BY evacuee_info.evacuee_age DESC';
        break;
    case 'gender_asc':
        $orderClause = 'ORDER BY evacuee_info.evacuee_gender ASC';
        break;
    case 'gender_desc':
        $orderClause = 'ORDER BY evacuee_info.evacuee_gender DESC';
        break;
}

$sql = "
    SELECT 
        evacuee_info.evacuee_id,
        evacuee_info.evacuee_first_name,
        evacuee_info.evacuee_middle_name,
        evacuee_info.evacuee_last_name,
        evacuee_info.evacuee_gender,
        evacuee_info.evacuee_age,
        evacuee_info.evacuee_birthdate,
        evacuee_info.room_id,
        evacuee_address.evacuee_barangay,
        evacuee_address.evacuee_city,
        evacuee_address.evacuee_province
    FROM evacuee_info
    INNER JOIN evacuee_address ON evacuee_info.evacuee_id = evacuee_address.evacuee_id
    $whereClause
    $orderClause
";

$stmt = $conn->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}

$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($results) {
    foreach ($results as $evacuee) {
        echo '<tr>'
           . '<td style="display: none;">' . htmlspecialchars($evacuee['evacuee_id']) . '</td>'
           . '<td>' . htmlspecialchars($evacuee['evacuee_last_name'] . ', ' . $evacuee['evacuee_first_name'] . ' ' . $evacuee['evacuee_middle_name']) . '</td>'
           . '<td>' . htmlspecialchars($evacuee['evacuee_barangay'] . ', ' . $evacuee['evacuee_city'] . ', ' . $evacuee['evacuee_province']) . '</td>'
           . '<td>' . htmlspecialchars($evacuee['evacuee_age']) . '</td>'
           . '<td>' . htmlspecialchars($evacuee['evacuee_gender']) . '</td>'
           . '<td>' . htmlspecialchars($evacuee['evacuee_birthdate']) . '</td>'
           . '<td>' . 'at Room ' . htmlspecialchars($evacuee['room_id']) . '</td>'  // 👈 Added Room ID display
           . '<td class="action">'
             . '<div class="action_div">'
               . '<button class="btn btn-sm btn-primary edit_btn" data-id="' . $evacuee['evacuee_id'] . '">'
               . '<img class="edit_img" src="../a_admin/images/edit.svg" alt="Edit"> </button>'
               . '<button class="btn btn-sm btn-danger delete_btn" onclick="deletes(' . $evacuee['evacuee_id'] . ')">'
               . '<img class="delete_img" src="../a_admin/images/delete.svg" alt="Delete"></button>'
             . '</div>'
           . '</td>'
           . '</tr>';
    }
} else {
    echo '<tr><td colspan="8">No evacuees found.</td></tr>';
}
?>
