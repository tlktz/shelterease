<?php
session_start();
include "connection.php";

$search = isset($_GET['search']) ? trim($_GET['search']) : '';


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
        WHERE users.user_type = 2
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
        WHERE users.user_type = 2
        ORDER BY user_profile.user_last_name, user_profile.user_first_name
    ");
}

$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($results) {
    foreach ($results as $staff) {
        echo '<tr>'
           . '<td>' . htmlspecialchars($staff['user_id']) .        '</td>'
           . '<td>' . htmlspecialchars($staff['user_last_name'] . ', ' . $staff['user_first_name'] . ' ' . $staff['user_middle_name']) . '</td>'
           . '<td>' . htmlspecialchars($staff['user_city'] . ', ' . $staff['user_province']) . '</td>'
           . '<td style="display: none;">' . htmlspecialchars($staff['user_age']) .       '</td>'
           . '<td style="display: none;">' . htmlspecialchars($staff['user_gender']) .    '</td>'
           . '<td style="display: none;">' . htmlspecialchars($staff['user_birthdate']) . '</td>'
           . '<td>' . htmlspecialchars($staff['evac_name'] ?? 'Not Assigned') . '</td>'
           . '<td class="action">'
             . '<div class="action_div">'
               . '<button class="btn btn-sm btn-primary edit_btn" data-id="' . $staff['user_id'] . '">'
               . '<img class="edit_img" src="./images/edit.svg" alt="Edit"> Edit</button>'
               . '<button class="btn btn-sm btn-danger delete_btn" onclick="deletes(' . $staff['user_id'] . ')">'
               . '<img class="delete_img" src="./images/delete.svg" alt="Delete"> Delete</button>'
             . '</div>'
           . '</td>'
           . '</tr>';
    }
} else {
    echo '<tr><td colspan="8">No staff found.</td></tr>';
}
