<?php
session_start();
include "connection.php";

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Update the SQL query to include fields from the user_address table
if ($search !== '') {
    $stmt = $conn->prepare("
        SELECT 
            user_profile.user_id,
            user_profile.user_first_name,
            user_profile.user_middle_name,
            user_profile.user_last_name,
            user_profile.user_gender,
            user_profile.user_age,
            user_profile.user_birthdate,
            user_address.user_barangay,
            user_address.user_city,
            user_address.user_province
        FROM user_profile
        INNER JOIN user_address ON user_profile.user_id = user_address.user_id
        INNER JOIN users ON user_profile.user_id = users.user_id
        WHERE users.user_type = 1
        AND (user_profile.user_first_name LIKE :q
        OR user_profile.user_last_name LIKE :q)
        ORDER BY user_profile.user_last_name, user_profile.user_first_name
    ");
    $stmt->bindValue(':q', "%{$search}%");
} else {
    $stmt = $conn->prepare("
        SELECT 
            user_profile.user_id,
            user_profile.user_first_name,
            user_profile.user_middle_name,
            user_profile.user_last_name,
            user_profile.user_gender,
            user_profile.user_age,
            user_profile.user_birthdate,
            user_address.user_barangay,
            user_address.user_city,
            user_address.user_province
        FROM user_profile
        INNER JOIN user_address ON user_profile.user_id = user_address.user_id
        INNER JOIN users ON user_profile.user_id = users.user_id
        WHERE users.user_type = 1
        ORDER BY user_profile.user_last_name, user_profile.user_first_name
    ");
}
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($results) {
    foreach ($results as $admin) {
        echo '<tr>'
           . '<td style= "display: none;" >' . htmlspecialchars($admin['user_id']) . '</td>'
           . '<td>' . htmlspecialchars($admin['user_last_name'] . ', ' . $admin['user_first_name'] . ' ' . $admin['user_middle_name']) . '</td>'
           . '<td>' . htmlspecialchars($admin['user_city'] . ', ' . $admin['user_province']) . '</td>'
           . '<td style= "display: none;">' . htmlspecialchars($admin['user_age']) . '</td>'
           . '<td>' . htmlspecialchars($admin['user_gender']) . '</td>'
           . '<td>' . htmlspecialchars($admin['user_birthdate']) . '</td>'
           . '<td class="action">'
             . '<div class="action_div">'
               . '<button class="btn btn-sm btn-primary edit_btn" data-id="' . $admin['user_id'] . '">'
               . '<img class="edit_img" src="./images/edit.svg" alt="Edit"></button>'
               . '<button class="btn btn-sm btn-danger delete_btn" onclick="deletes(' . $admin['user_id'] . ')">'
               . '<img class="delete_img" src="./images/delete.svg" alt="Delete"></button>'
             . '</div>'
           . '</td>'
           . '</tr>';
    }
} else {
    echo '<tr><td colspan="8">No admin found.</td></tr>';
}
