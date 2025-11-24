<?php
include "connection.php";
if ($_SERVER['REQUEST_METHOD'] == "GET") {
    $stmt = $conn->prepare("DELETE FROM evacuation_info WHERE evac_id=:evac_id");
    $stmt->bindParam(":evac_id", $_GET['evac_id']);
    try {
        $stmt->execute();
        header("Location: admin_manage_evac.php");
    } catch (\Throwable $th) {
        echo "Something went wrong.";
    }
}
