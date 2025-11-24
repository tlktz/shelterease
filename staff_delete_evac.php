<?php
session_start();
include "connection.php";

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 2) {
    header('Location: ../a_user/user_login.php');
    exit;
}

if (!isset($_GET['room_id'])) {
    header("Location: staff_manage_evac.php");
    exit;
}

$roomId = (int)$_GET['room_id'];

try {
    $conn->beginTransaction();

    $stmt = $conn->prepare("DELETE FROM evacuee_info WHERE room_id = ?");
    $stmt->execute([$roomId]);

    $stmt = $conn->prepare("DELETE FROM room_capacity WHERE room_id = ?");
    $stmt->execute([$roomId]);

    $stmt = $conn->prepare("DELETE FROM room_info WHERE room_id = ?");
    $stmt->execute([$roomId]);

    $conn->commit();

    header("Location: staff_manage_evac.php?msg=Room deleted successfully");
    exit;
} catch (Exception $e) {
    $conn->rollBack();
    echo "Error deleting room: " . $e->getMessage();
    exit;
}
?>
