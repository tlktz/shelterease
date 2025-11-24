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
        WHERE users.user_type = 3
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
        WHERE users.user_type = 3
        ORDER BY user_profile.user_last_name, user_profile.user_first_name
    ");
}

$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($results) {
    foreach ($results as $user) {
        echo '<tr>'
           . '<td style="display: none;">' . htmlspecialchars($user['user_id']) .        '</td>'
           . '<td>' . htmlspecialchars($user['user_last_name'] . ', ' . $user['user_first_name'] . ' ' . $user['user_middle_name']) . '</td>'
           . '<td>' . htmlspecialchars($user['user_barangay'] . ', ' . $user['user_city'] . ', ' . $user['user_province']) . '</td>'
           . '<td>' . htmlspecialchars($user['user_age']) .       '</td>'
           . '<td>' . htmlspecialchars($user['user_gender']) .    '</td>'
           . '<td>' . htmlspecialchars($user['user_birthdate']) . '</td>'
           . '<td class="action">'
             . '<div class="action_div">'
               . '<button class="btn btn-sm btn-primary edit_btn" data-id="' . $user['user_id'] . '">'
               . '<img class="edit_img" src="./images/edit.svg" alt="Edit"> Edit</button>'
               . '<button class="btn btn-sm btn-danger delete_btn" onclick="deletes(' . $user['user_id'] . ')">'
               . '<img class="delete_img" src="./images/delete.svg" alt="Delete"> Delete</button>'
             . '</div>'
           . '</td>'
           . '</tr>';
    }
} else {
    echo '<tr><td colspan="8">No user found.</td></tr>';
}
