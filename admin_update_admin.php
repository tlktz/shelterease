<?php
header('Content-Type: application/json');
include 'connection.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit;
}

$id        = (int)$_POST['admin_id'];
$lastname  = $_POST['admin_last_name']   ?? '';
$firstname = $_POST['admin_first_name']  ?? '';
$middlename= $_POST['admin_middle_name'] ?? '';
$barangay  = $_POST['admin_barangay']    ?? '';
$city      = $_POST['admin_city']        ?? '';
$province  = $_POST['admin_province']    ?? '';
$gender    = $_POST['admin_gender']      ?? '';
$age       = (int)$_POST['admin_age'];
$email     = $_POST['admin_email']      ?? '';
$birthdate = $_POST['admin_birthdate']   ?? '';
$contact   = $_POST['admin_contact']     ?? '';
$user_status = isset($_POST['user_status']) ? (int)$_POST['user_status'] : null;

if ($user_status === null) {
    $error = "User status is required.";
    // You can optionally stop execution here
    // or redirect back to the form with an error message
    echo $error;
    exit;
}

try {
    // Begin a transaction
    $conn->beginTransaction();

    // Update the admiin_profile table
    $sql1 = "UPDATE user_profile
             SET user_last_name   = :lastname,
                 user_first_name  = :firstname,
                 user_middle_name = :middlename,
                 user_gender      = :gender,
                 user_age         = :age,
                 user_email       = :email,
                 user_birthdate   = :birthdate,
                 user_contact     = :contact
             WHERE user_id = :id";
    $stmt1 = $conn->prepare($sql1);
    $stmt1->execute([
        ':lastname'   => $lastname,
        ':firstname'  => $firstname,
        ':middlename' => $middlename,
        ':gender'     => $gender,
        ':age'        => $age,
        ':email'      => $email,
        ':birthdate'  => $birthdate,
        ':contact'    => $contact,
        ':id'         => $id,
    ]);

    // Update the user_address table
    $sql2 = "UPDATE user_address
             SET user_barangay = :barangay,
                 user_city     = :city,
                 user_province = :province
             WHERE user_id = :id";
    $stmt2 = $conn->prepare($sql2);
    $stmt2->execute([
        ':barangay' => $barangay,
        ':city'     => $city,
        ':province' => $province,
        ':id'       => $id,
    ]);

    $sql3 = "UPDATE users
         SET user_status = :user_status
         WHERE user_id = :id";
    $stmt3 = $conn->prepare($sql3);
    $stmt3->execute([
        ':user_status' => $user_status,
        ':id'     => $id,
    ]);

    // Commit the transaction
    $conn->commit();

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    // Rollback the transaction if something goes wrong
    $conn->rollBack();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}