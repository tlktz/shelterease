<?php
include "connection.php";

if ($_SERVER['REQUEST_METHOD'] == "GET") {
    $evacuee_id = $_GET['evacuee_id']; // Assuming 'evacuee_id' is passed in the URL

    try {
        // Begin a transaction
        $conn->beginTransaction();

        // Delete from evacuee_address table
        $stmt1 = $conn->prepare("DELETE FROM evacuee_address WHERE evacuee_id = :evacuee_id");
        $stmt1->bindParam(":evacuee_id", $evacuee_id);
        $stmt1->execute();

        // Delete from evacuee_info table
        $stmt2 = $conn->prepare("DELETE FROM evacuee_info WHERE evacuee_id = :evacuee_id");
        $stmt2->bindParam(":evacuee_id", $evacuee_id);
        $stmt2->execute();

        // Commit the transaction
        $conn->commit();

        // Redirect to the evacuee management page
        header("Location: staff_manage_users.php?msg=Evacuee deleted successfully");
        exit;
    } catch (Exception $e) {
        // Rollback the transaction if something goes wrong
        $conn->rollBack();
        error_log($e->getMessage()); // Log the error for debugging
        echo "Something went wrong. Please try again.";
    }
}
?>
