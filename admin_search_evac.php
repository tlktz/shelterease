<?php
session_start();
include "connection.php";

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

if ($search !== '') {
    $stmt = $conn->prepare("
        SELECT ei.evac_id, ei.evac_name, 
               ea.evac_barangay, ea.evac_city, ea.evac_province, ea.evac_latitude, ea.evac_longitude, 
               cap.evac_capacity,
               COALESCE(u.user_id, 'Not Assigned') AS staff_id, 
               COALESCE(CONCAT(up.user_last_name, ', ', up.user_first_name, ' ', up.user_middle_name), 'Not Assigned') AS staff_name 
        FROM evacuation_info ei
        INNER JOIN evacuation_address ea ON ei.evac_id = ea.evac_id
        INNER JOIN evacuation_capacity cap ON ei.evac_id = cap.evac_id
        LEFT JOIN users u ON u.user_id = ei.staff AND u.user_type = 2
        LEFT JOIN user_profile up ON u.user_id = up.user_id
        WHERE ei.evac_name LIKE :q
        OR ea.evac_barangay LIKE :q
        OR ea.evac_city LIKE :q
        OR ea.evac_province LIKE :q
        OR up.user_last_name LIKE :q
        OR up.user_first_name LIKE :q
        ORDER BY ei.evac_name, ea.evac_barangay, ea.evac_city, ea.evac_province, up.user_last_name, up.user_first_name
    ");
    $stmt->bindValue(':q', "%{$search}%");
} else {
    $stmt = $conn->prepare("
        SELECT ei.evac_id, ei.evac_name, 
               ea.evac_barangay, ea.evac_city, ea.evac_province, ea.evac_latitude, ea.evac_longitude, 
               cap.evac_capacity,
               COALESCE(u.user_id, 'Not Assigned') AS staff_id, 
               COALESCE(CONCAT(up.user_last_name, ', ', up.user_first_name, ' ', up.user_middle_name), 'Not Assigned') AS staff_name 
        FROM evacuation_info ei
        INNER JOIN evacuation_address ea ON ei.evac_id = ea.evac_id
        INNER JOIN evacuation_capacity cap ON ei.evac_id = cap.evac_id
        LEFT JOIN users u ON u.user_id = ei.staff AND u.user_type = 2
        LEFT JOIN user_profile up ON u.user_id = up.user_id
        ORDER BY ei.evac_id DESC
    ");
}
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($results) {
    foreach ($results as $evac) {
        echo '<tr>';
        // Photo cell
        if (!empty($evac['evac_photo'])) {
            $photo = '<img src="uploads/' . htmlspecialchars($evac['evac_photo']) . '" alt="Evacuation Photo" style="width: 40px; height: 40px; object-fit: cover; border-radius: 10px;">';
        } else {
            $photo = '<img src="./images/shelter_final.png" alt="Default Photo" style="width: 40px; height: 40px; object-fit: cover; border-radius: 10px;">';
        }
        echo '<td>' . $photo . '</td>'
            . '<td style= "display: none;">' . htmlspecialchars($evac['evac_id']) . '</td>'
            . '<td>' . htmlspecialchars($evac['evac_name']) . '</td>'
            . '<td>' . htmlspecialchars($evac['evac_barangay'] . ', ' . $evac['evac_city'] . ', ' . $evac['evac_province']) . '</td>'
            . '<td style= "display: none;">' . htmlspecialchars($evac['evac_latitude']) . '</td>'
            . '<td style= "display: none;">' . htmlspecialchars($evac['evac_longitude']) . '</td>'
            . '<td>' . htmlspecialchars($evac['staff_name']) . '</td>'
            . '<td style= "display: none;">' . htmlspecialchars($evac['staff_id']) . '</td>'
            . '<td>' . htmlspecialchars($evac['evac_capacity']) . '</td>'
            . '<td class="action">'
                . '<div class="action_div">'
                    . '<button class="btn btn-sm btn-primary edit_btn" data-id="' . htmlspecialchars($evac['evac_id']) . '">'
                    . '<img class="edit_img" src="./images/edit.svg" alt="Edit"> </button>'
                    . '<button class="btn btn-sm btn-danger delete_btn" onclick="deletes(' . htmlspecialchars($evac['evac_id']) . ')">'
                    . '<img class="delete_img" src="./images/delete.svg" alt="Delete"></button>'
                . '</div>'
            . '</td>'
            . '</tr>';
    }
} else {
    echo '<tr><td colspan="8">No Evacuation found.</td></tr>';
}



