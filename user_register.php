<?php
session_start();
include "connection.php";

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $lastname = $_POST['resident_last_name'];
    $firstname = $_POST['resident_first_name'];
    $email = $_POST['resident_email'];
    $contact = $_POST['resident_contact'];
    $username = $_POST['resident_username'];
    $password = $_POST['resident_password'];
    $gender = $_POST['resident_gender'];

    try {
        // Begin a transaction
        $conn->beginTransaction();

        // 1. Insert into users table with user_type = 3 (resident)
        $query1 = $conn->prepare("INSERT INTO users (username, password, user_type, user_status) VALUES (:username, :password, 3, 1)");
        $query1->bindParam(":username", $username);
        $query1->bindParam(":password", $password);
        $query1->execute();
        $user_id = $conn->lastInsertId();

        // 2. Insert into user_profile table
        $query2 = $conn->prepare("INSERT INTO user_profile (user_id, user_first_name, user_last_name, user_email, user_contact, user_gender) 
                                        VALUES (:user_id, :first_name, :last_name, :email, :contact, :gender)");
        $query2->bindParam(":user_id", $user_id);
        $query2->bindParam(":first_name", $firstname);
        $query2->bindParam(":last_name", $lastname);
        $query2->bindParam(":email", $email);
        $query2->bindParam(":contact", $contact);
        $query2->bindParam(":gender", $gender);
        $query2->execute();

        // Commit the transaction
        $conn->commit();

        // Redirect to the login page
        header("Location: user_login.php");
        exit;
    } catch (Exception $e) {
        // Rollback the transaction if something goes wrong
        $conn->rollBack();
        error_log($e->getMessage());
        echo "<p style='color: red; text-align: center;'>Error: " . $e->getMessage() . "</p>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Create Account UI</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <!-- <link rel="stylesheet" href="./styles/style_user_register.css"> -->
</head>
<style>
      * {
      box-sizing: border-box;
      font-family: 'Inter', sans-serif;
      margin: 0;
      padding: 0;
    }

    body {
      background-image: url('./images/final_login.svg');
      background-color: rgba(0, 0, 0, 0.51); /* Add a semi-transparent overlay */
      background-blend-mode: darken;      /* Blend the overlay with the image */
      color: white;
      display: flex;
      align-items: center;
      justify-content: center;
      height: 100vh;
      width: 100%;
    }

    .container {
      border-radius: 20px;
      padding: 40px 50px;
      width: 550px;
      height: 650px;
      max-width: 100%;
      max-height: 100%;
      display: flex;
      flex-direction: column;
      gap: 25px;
      box-shadow: 0 0px 1000px rgb(0, 0, 0);
      background: rgba(30, 30, 40, 0.91);
    }

    .container h1 {
      font-size: 2rem;
      font-weight: 700;
    }

    .container h1 span {
      color: #3b82f6; /* Blue dot */
    }

    .subtext {
      font-size: 0.9rem;
      color: #a5a5a5;
      text-align: center;
    }

    .subtext a {
      color: #3b82f6;
      text-decoration: none;
    }

    .form-row {
      display: flex;
      gap: 15px;
    }

    .form-group {
      flex: 1;
      display: flex;
      flex-direction: column;
      gap: 6px;
    }

    .form-group input {
      height: 40px;
      padding: 12px 15px;
      background: #2e3345;
      border: 1px solid #3c3f50;
      border-radius: 8px;
      color: #fff;
      outline: none;
    }

    .btn {
      width: 100%;
      padding: 12px 24px;
      border: none;
      border-radius: 25px;
      cursor: pointer;
      font-weight: 600;
      font-size: 0.9rem;
    }

    .btn-light {
      background-color: #4e505f;
      color: #fff;
    }

    .btn-primary {
      background: linear-gradient(135deg, #3b82f6, #60a5fa);
      color: white;
    }

    .input-wrapper {
      position: relative;
      width: 100%; 
    }

    .input-wrapper input {
      width: 100%;
      height: 50px;
      padding-right: 40px; 
      box-sizing: border-box;
    }

    .eye-icon {
      position: absolute;
      right: 10px;
      top: 50%;
      transform: translateY(-50%);
      cursor: pointer;
    }

    .eye-icon img {
      width: 20px;
      height: 20px;
    }
    label {
      font-size: 0.9rem;
      color:rgb(255, 255, 255);
    }
        .logo {
      width: 300px;
      height: auto;
      /* border-radius: 50px; */
      align-self: center;
      /* margin-bottom: 20px; */
    }

    @media (max-width: 768px) {
    body {
    flex-direction: column;
    justify-content: center;
    padding: 50px 20px;
    height: auto;
  }

    .container {
      width: 100%;
      padding: 20px;
      margin: auto;
      height: 100%;
    }

    .form-row {
      flex-direction: column;
      gap: 10px;
    }

    .buttons {
      flex-direction: row;
      justify-content: center;
      align-items: center;
      margin-top: 20px;
    }

    .btn {
      width: 100%;
      text-align: center;
    }
}


</style>
<body>
<?php
    if (!isset($_SESSION['user_username'])) {
    ?>
  <form id="registerForm" action="user_register.php" method="post">
    <div class="container">
      <img src="./images/logo4.png" class="logo">

      <div class="form-row">
        <div class="form-group">
          <label for="firstName">First name</label>
          <input type="text" name="resident_first_name" id="firstName" placeholder="Enter first name" required>
        </div>
        <div class="form-group">
          <label for="lastName">Last name</label>
          <input type="text" name="resident_last_name" id="lastName" placeholder="Enter last name" required>
        </div>
      </div>

        <div class="form-group">
          <label for="email">Email</label>
          <input type="email" name="resident_email" id="email" placeholder="you@example.com" required>
        </div>

        <div class="form-group">
          <label for="contact">Contact Number</label>
          <input type="number" name="resident_contact" id="contact" placeholder="Enter phone number" required>
        </div>

        <div class="form-row">
                  <div class="form-group">
        <label for="username">Username</label>
        <input type="text" name="resident_username" id="username" placeholder="Enter username" required>
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <div class="input-wrapper">
          <input type="password" id="password" name="resident_password" placeholder="Enter password" required style="height: 40px;">
          <span class="eye-icon" onclick="togglePassword()">
            <img class="eye_img" src="./images/eye.svg">
          </span>
        </div>
      </div>

        </div>


      <div class="buttons">
        <button type="submit" class="btn btn-primary" id="register_btn">Create account</button>
      </div>

      <p class="subtext">Already have an account? <a href="user_login.php">Log in</a></p>
    </div>
  </form>
<?php } ?>

<script>
  function togglePassword() {
    const passwordField = document.getElementById("password");
    const type = passwordField.getAttribute("type") === "password" ? "text" : "password";
    passwordField.setAttribute("type", type);
  }
</script>
</body>
</html>