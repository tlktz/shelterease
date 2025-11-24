<?php
header('Content-Type: application/json');
include 'connection.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit;
}

$evac_id       = (int)$_POST['evac_id'];
$evac_name     = trim($_POST['evac_name'] ?? '');
$staff_id      = isset($_POST['staff_id']) && $_POST['staff_id'] !== '' ? (int)$_POST['staff_id'] : null;
$evac_capacity = (int)($_POST['evac_capacity'] ?? 0);
$evac_barangay = trim($_POST['evac_barangay'] ?? '');
$evac_city     = trim($_POST['evac_city'] ?? '');
$evac_province = trim($_POST['evac_province'] ?? '');
$evac_latitude = trim($_POST['evac_latitude'] ?? '');
$evac_longitude= trim($_POST['evac_longitude'] ?? '');

try {
    $conn->beginTransaction();

    // ✅ Validate staff_id if provided
    if (!empty($staff_id)) {
        // Check if staff exists and is of correct user_type
        $staffCheck = $conn->prepare("
            SELECT u.user_id 
            FROM users u
            INNER JOIN user_profile up ON u.user_id = up.user_id
            WHERE u.user_id = :staff_id AND u.user_type = 2
        ");
        $staffCheck->bindParam(":staff_id", $staff_id, PDO::PARAM_INT);
        $staffCheck->execute();

        if ($staffCheck->rowCount() === 0) {
            throw new Exception("Invalid staff ID or user is not a staff member.");
        }

        // 🔒 Prevent assigning one staff to multiple evacuation centers
        $staffDupCheck = $conn->prepare("
            SELECT evac_id FROM evacuation_info
            WHERE staff = :staff_id AND evac_id != :evac_id
        ");
        $staffDupCheck->execute([
            ':staff_id' => $staff_id,
            ':evac_id' => $evac_id
        ]);

        if ($staffDupCheck->rowCount() > 0) {
            throw new Exception("Staff member is already assigned to another evacuation center.");
        }
    }

    // Update evacuation_address (address and coordinates)
    $stmtAddr = $conn->prepare(
        'UPDATE evacuation_address
         SET evac_barangay = :b, evac_city = :c, evac_province = :p,
             evac_latitude = :lat, evac_longitude = :lng
         WHERE evac_id = :id'
    );
    $stmtAddr->execute([
        ':b'   => $evac_barangay,
        ':c'   => $evac_city,
        ':p'   => $evac_province,
        ':lat' => $evac_latitude,
        ':lng' => $evac_longitude,
        ':id'  => $evac_id
    ]);

    // Update evacuation_capacity
    $stmtCap = $conn->prepare(
        'UPDATE evacuation_capacity
         SET evac_capacity = :cap
         WHERE evac_id = :id'
    );
    $stmtCap->execute([
        ':cap' => $evac_capacity,
        ':id'  => $evac_id
    ]);

    $conn->commit();
    echo json_encode(['success' => true]);
    exit;

} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    exit;
}
?>