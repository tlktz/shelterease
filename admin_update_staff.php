<?php
header('Content-Type: application/json');
include 'connection.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  echo json_encode(['success'=>false,'error'=>'Invalid request']);
  exit;
}

$id        = (int)$_POST['staff_id'];
$lastname  = $_POST['staff_last_name']   ?? '';
$firstname = $_POST['staff_first_name']  ?? '';
$middlename= $_POST['staff_middle_name'] ?? '';
$barangay  = $_POST['staff_barangay']    ?? '';
$city      = $_POST['staff_city']        ?? '';
$province  = $_POST['staff_province']    ?? '';
$gender    = $_POST['staff_gender']      ?? '';
$age       = (int)$_POST['staff_age'];
$email     = $_POST['staff_email']      ?? '';
$birthdate = $_POST['staff_birthdate']   ?? '';
$contact   = $_POST['staff_contact']     ?? '';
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