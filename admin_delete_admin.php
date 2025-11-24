<?php
include "connection.php";

if ($_SERVER['REQUEST_METHOD'] == "GET") {
    $user_id = $_GET['user_id']; // Assuming 'user_id' is passed in the URL

    try {
        // Begin a transaction
        $conn->beginTransaction();

        // Delete from user_address table
        $stmt1 = $conn->prepare("DELETE FROM user_address WHERE user_id = :user_id");
        $stmt1->bindParam(":user_id", $user_id);
        $stmt1->execute();

        // Delete from user_profile table
        $stmt2 = $conn->prepare("DELETE FROM user_profile WHERE user_id = :user_id");
        $stmt2->bindParam(":user_id", $user_id);
        $stmt2->execute();

        // Delete from users table
        $stmt3 = $conn->prepare("DELETE FROM users WHERE user_id = :user_id AND user_type = 1"); // Ensure only admins are deleted
        $stmt3->bindParam(":user_id", $user_id);
        $stmt3->execute();

        // Commit the transaction
        $conn->commit();

        // Redirect to the admin management page
        header("Location: admin_manage_admin.php");
        exit;
    } catch (Exception $e) {
        // Rollback the transaction if something goes wrong
        $conn->rollBack();
        error_log($e->getMessage()); // Log the error for debugging
        echo "Something went wrong. Please try again.";
    }
}

