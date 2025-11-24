<?php
session_start();
include 'connection.php'; // siguraduhing tama path

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Kunin user info mula sa DB
    $stmt = $conn->prepare("SELECT user_id, user_type, password FROM users WHERE username = ? LIMIT 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // Plain text password comparison
        if ($password === $user['password']) {

            // Set session
            $_SESSION['user_id'] = (int)$user['user_id'];
            $_SESSION['user_type'] = (int)$user['user_type'];
            session_regenerate_id(true);

            // Redirect depende sa user type
            if ($_SESSION['user_type'] === 2) { // Staff
                header("Location: ../a_staff/staff_manage_dashboard.php");
                exit;
            } elseif ($_SESSION['user_type'] === 1) { // Admin
                header("Location: ../a_admin/admin_dashboard.php");
                exit;
            } else { // Resident
                header("Location: ../a_user/user_dashboard.php");
                exit;
            }

        } else {
            $error = "Invalid password.";
        }
    } else {
        $error = "User not found.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Login</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <!-- <link rel="stylesheet" href="./styles/style_user_login.css"> -->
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
      padding: 40px 30px;
      width: 400px;
      display: flex;
      flex-direction: column;
      gap: 25px;
      box-shadow: 5px 5px 500px rgb(0, 0, 0);
      background: rgb(30, 30, 40);
    }

    .container h1 {
      font-size: 2rem;
      font-weight: 700;
      align-self: center;
    }

    .container h1 span {
      color: #3b82f6;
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

    .form-group {
      display: flex;
      flex-direction: column;
      gap: 6px;
    }

    .form-group input {
      padding: 12px 20px;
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
    .logo {
      width: 300px;
      height: auto;
      /* border-radius: 50px; */
      align-self: center;
      /* margin-bottom: 20px; */
    }
    .shelterease {
      font-size: 2rem;
      font-weight: 700;
      color: #3b82f6;
      text-align: center;
      margin-bottom: 20px;
        }

    
@media (max-width: 768px) {
    body {
    flex-direction: column;
    justify-content: center;
    padding: 50px 20px;
    height: 100vh;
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
    <?php if (!isset($_SESSION['username'])): ?>

      <form action="user_login.php" method="post">
        <div class="container">
          <img src="./images/logo4.png" class="logo">

          <div class="form-group">
            <label for="username">Username</label>
            <input type="text" name="username" id="username" placeholder="Enter your username" required>
          </div>

          <div class="form-group">
            <label for="password">Password</label>
            <div class="input-wrapper">
              <input type="password" name="password" id="password" placeholder="Enter password" required>
              <span class="eye-icon" onclick="togglePassword()">
                <img class="eye_img" src="./images/eye.svg">
              </span>
            </div>
          </div>

          <div class="buttons">
            <button class="btn btn-primary">Log in</button>
          </div>
          
                              <p class="subtext">Don’t have an account? <a href="user_register.php">Sign up</a></p>
        </div>
      </form>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
      <script>
        window.onload = function() {
          alert("<?= $error ?>");
        }
      </script>
    <?php endif; ?>
</body>

<script>
  function togglePassword() {
    const passwordField = document.getElementById("password");
    const type = passwordField.getAttribute("type") === "password" ? "text" : "password";
    passwordField.setAttribute("type", type);
  }
</script>
</html>

