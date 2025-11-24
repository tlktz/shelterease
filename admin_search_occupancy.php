<?php
session_start();
include "connection.php";

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

if ($search !== '') {
    $stmt = $conn->prepare("
        SELECT ei.evac_id, ei.evac_name, 
               ea.evac_barangay, ea.evac_city, ea.evac_province, 
               cap.evac_capacity
        FROM evacuation_info ei
        INNER JOIN evacuation_address ea ON ei.evac_id = ea.evac_id
        INNER JOIN evacuation_capacity cap ON ei.evac_id = cap.evac_id
        WHERE ei.evac_name LIKE :q
        OR ea.evac_barangay LIKE :q
        OR ea.evac_city LIKE :q
        OR ea.evac_province LIKE :q
        ORDER BY ei.evac_name ASC
    ");
    $stmt->bindValue(':q', "%{$search}%");
} else {
    $stmt = $conn->prepare("
        SELECT ei.evac_id, ei.evac_name, 
               ea.evac_barangay, ea.evac_city, ea.evac_province, 
               cap.evac_capacity
        FROM evacuation_info ei
        INNER JOIN evacuation_address ea ON ei.evac_id = ea.evac_id
        INNER JOIN evacuation_capacity cap ON ei.evac_id = cap.evac_id
        ORDER BY ei.evac_name ASC
    ");
}
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($results) {
    foreach ($results as $evac) {
        echo '<tr>'
            . '<td>' . htmlspecialchars($evac['evac_name']) . '</td>'
            . '<td>' . htmlspecialchars($evac['evac_barangay'] . ', ' . $evac['evac_city'] . ', ' . $evac['evac_province']) . '</td>'
            . '<td>None</td>' // Placeholder for current evacuees
            . '<td>' . htmlspecialchars($evac['evac_capacity']) . '</td>'
            . '</tr>';
    }
} else {
    echo '<tr><td colspan="4">No evacuation center found.</td></tr>';
}