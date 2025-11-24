<?php
  include 'connection.php';
  session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 3) {
    header('Location: user_login.php');
    exit;
}

// Fetch user info (adjust user_type as needed)
  $userId = (int)$_SESSION['user_id'];
  $stmt = $conn->prepare(
      'SELECT up.user_first_name, up.user_last_name
      FROM users u
      JOIN user_profile up ON u.user_id = up.user_id
      WHERE u.user_id = ? AND u.user_type = 3
      LIMIT 1'
  );
  $stmt->execute([$userId]);
  $resident = $stmt->fetch(PDO::FETCH_ASSOC);

  $firstName = htmlspecialchars($stafft['user_first_name'] ?? 'Staff', ENT_QUOTES);
  $lastName  = htmlspecialchars($stafft['user_last_name']  ?? '', ENT_QUOTES);

  // fetch all evac points
$stmt = $conn->prepare("
  SELECT 
    ei.evac_id,
    ei.evac_name,
    ei.evac_photo,
    ea.evac_latitude AS latitude,
    ea.evac_longitude AS longitude,
    CONCAT(ea.evac_barangay, ', ', ea.evac_city, ', ', ea.evac_province) AS address,
    ec.evac_capacity AS capacity,
    COALESCE(u.user_id, 'Not Assigned') AS staff_id, 
    COALESCE(CONCAT(up.user_last_name, ', ', up.user_first_name, ' ', up.user_middle_name), 'Not Assigned') AS staff_name 
  FROM 
    evacuation_info ei
  INNER JOIN 
    evacuation_address ea ON ei.evac_id = ea.evac_id
  LEFT JOIN 
    evacuation_capacity ec ON ei.evac_id = ec.evac_id
  LEFT JOIN 
    users u ON u.user_id = ei.staff AND u.user_type = 2
  LEFT JOIN 
    user_profile up ON u.user_id = up.user_id
");
$stmt->execute();
$locations = $stmt->fetchAll(PDO::FETCH_ASSOC);
shuffle($locations);

if (!empty($_SESSION['show_welcome'])) {
    unset($_SESSION['show_welcome']);
    ?>
    <div id="welcome-alert" class="alert alert-info" style="position: fixed; top:1rem; right:1rem; z-index:1050;">
      <strong>Welcome, <?= htmlspecialchars($firstName) ?> <?= htmlspecialchars($lastName) ?>!</strong><br>
    </div>
    <script>
      document.addEventListener('DOMContentLoaded', () => {
        setTimeout(() => {
          const a = document.getElementById('welcome-alert');
          if (a) {
            a.style.transition = 'opacity 0.5s';
            a.style.opacity = '0';
            setTimeout(() => a.remove(), 1000);
          }
        }, 7000);
      });
    </script>
    <?php
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap"
    rel="stylesheet"
  />
  <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
  <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
  <script src="https://unpkg.com/leaflet@1.9.3/dist/leaflet.js"></script>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  
  <title>Document</title>

  <style>
    /* Global reset */
    *,
    *::before,
    *::after {
      box-sizing: border-box;
    }
    html,
    body {
      overflow-x: hidden;
      margin: 0;
      padding: 0;
      width: 100%;
    }

    body {
      font-family: 'Inter', sans-serif;
      height: 100%;
      width: 100%;
    }

    header {
      position: fixed;
      top: 0;
      width: 100%;
      height: 13vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background-color: transparent; /* transparent initially */
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
      z-index: 990;
      transition: background-color 0.3s ease-in-out;
    }

      header.scrolled {
        background-color: rgb(23, 9, 67); /* solid background when scrolling */
      }

    .inner_container {
      display: flex;
      align-items: center;
      justify-content: space-between;
      width: 98%;
      height: 100%;
      padding: 0 2%;
    }
    
    .logo {
      width: 200px;
      height: auto;
    }

    .middle_inner_container {
        display: flex;
        justify-content: center;
        align-items: center;
        flex-grow: 1; /* Allow this div to grow and take available space */
        margin-right: 7%; /* Responsive margin */
        width: 40%; /* Responsive width */
        height: 100%;
        align-items: center;
    }
    .middle_inner_container a {
      display: flex; /* Use flexbox for alignment */
      align-items: center; /* Center vertically */
      justify-content: center; /* Center horizontally */
      width: auto; /* Adjust width dynamically */
      height: 50%;
      margin-right: 0.5rem; /* Responsive margin */
      text-align: center;
      font-size: 1.25rem; /* Responsive font size */
      font-weight: 600;
      color: white;
      text-decoration: none;
      padding: 5px 10px; /* Responsive padding */
    }
    .middle_inner_container a:hover {
      background-color: rgb(219, 219, 219);
      color: black;
      border-radius: 1rem;
      transition: background-color 0.3s;
    }

    .logout_btn {
      background-color: transparent;
      border: 0.2rem solid rgb(179, 35, 35);
      color: white;
      border-radius: 2rem;
      width: 7rem;
      height: 3rem;
      cursor: pointer;
      font-weight: 700;
      font-size: 1rem;
    }
    button:hover {
      background-color: rgb(51, 42, 82);
      transition: background-color 0.3s;
    }
    
    .image_main {
      width: 100%;
      height: 88vh;
      background: url("./images/evac_main2.jpg") center/cover no-repeat;
    }
    
    .page_main {
      position: absolute;
      top: 45%;
      left: 50%;
      transform: translate(-50%, -50%);
      color: white;
      font-size: 100px;
      font-weight: 700;
      width: 80%;
      text-align: center;
    }
    .page_main .head_p {
      margin: 0;
      font-size: 20px;
      font-weight: 500;
    }
    .page_main .shelter_p {
      margin: 3px 0 15px;
      font-size: 7rem;
      font-weight: 700;
    }
    .page_main .sub_p {
      font-size: 22px;
      font-weight: 400;
      margin: 0;
      text-align: justify;
      text-indent: 50px;
    }

    .one_page {
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px 0 20px 20px;
      margin-top: 70px;
    }
    .one_page_p {
      display: flex;
      flex-direction: column;
      margin: 0 5%; /* fluid margins */
      max-width: 500px;
    }
    .one_page_p .sub_left_1 {
      font-size: 45px;
      font-weight: 600;
      color: rgb(23, 9, 67);
      margin-top: 0;
    }
    .one_page_p .sub_left_2 {
      font-size: 16px;
      font-weight: 400;
      margin: 0;
      text-align: justify;
      color: rgb(95, 95, 95);
      line-height: 27px;
    }
    .one_page_pic {
      width: 100%;
      height: auto;
      display: flex;
      align-items: center;
      margin-left: 20px;
    }
    .one_page_pic .pips {
      max-width: 100%;
      height: auto;
      border-radius: 50px;
    }
    .one_page_pic .svg {
      max-width: 55%;
      height: auto;
      margin-left: 5%;
    }

    .two_page {
      display: flex;
      align-items: center;
      padding: 20px 20px 20px 0;
      margin-top: 70px;
    }
    .two_page_p {
      display: flex;
      flex-direction: column;
      margin: 0 5%; 
      max-width: 500px;
    }
    .two_page_p .sub_right_1 {
      font-size: 45px;
      font-weight: 600;
      color: rgb(23, 9, 67);
      margin-top: 0;
    }
    .two_page_p .sub_right_2 {
      font-size: 16px;
      font-weight: 400;
      margin: 0;
      text-align: justify;
      color: rgb(95, 95, 95);
      line-height: 27px;
    }
    .two_page_pic {
      width: 100%;
      height: auto;
      display: flex;
      align-items: center;
      margin-left: -100px;
    }
    .pips2 {
      max-width: 100%;
      height: auto;
      border-radius: 50px;
    }
    .svg2 {
      max-width: 100%;
      width: 48%;
      height: auto;
      margin-right: 5%;
    }

    /* .two_page {
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px 20px 20px 0;
      margin-top: 70px;
    }
    .two_page_p {
      display: flex;
      flex-direction: column;
      margin: 0 5% 0 0; 
      max-width: 500px;
    }
    .two_page_p .sub_right_1 {
      font-size: 45px;
      font-weight: 600;
      color: rgb(23, 9, 67);
      margin-top: 0;
    }
    .two_page_p .sub_right_2 {
      font-size: 16px;
      font-weight: 400;
      margin: 0;
      text-align: justify;
      color: rgb(95, 95, 95);
      line-height: 27px;
    }
    .two_page_pic {
      width: 60%;
      height: auto;
      display: flex;
      align-items: center;
      margin-right: 20px;
    }
    .two_page_pic .svg2 {
      margin-left: -100px; 
      margin-right: 5%;
    }
    .two_page_pic .pips2 {
      border-radius: 50px;
    }
    .two_page_pic .pips2,
    .two_page_pic .svg2 {
      width: 100%; 
      height: auto; 
      max-width: 450px;
      object-fit: cover; 
    } */

    .three_page {
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px 0 20px 20px;
      margin-top: 70px;
    }
    .three_page_p {
      display: flex;
      flex-direction: column;
      margin: 0 5%; /* fluid margins */
      max-width: 500px;
    }
    .three_page_p .sub_left_1 {
      font-size: 45px;
      font-weight: 600;
      color: rgb(23, 9, 67);
      margin-top: 0;
    }
    .three_page_p .sub_left_2 {
      font-size: 16px;
      font-weight: 400;
      margin: 0;
      text-align: justify;
      color: rgb(95, 95, 95);
      line-height: 27px;
    }
    .three_page_pic {
      width: 100%;
      height: auto;
      display: flex;
      align-items: center;
      margin-left: 20px;
    }
    .three_page_pic .pips3 {
      max-width: 100%;
      height: auto;
      border-radius: 50px;
    }
    .three_page_pic .svg3 {
      max-width: 55%;
      height: auto;
      margin-left: 5%;
    }

    .hamburger {
      display: none;
      cursor: pointer;
      z-index: 1002;
    }
    .hamburger img {
      width: 30px;
      height: auto;
    }

    #sidebarOverlay {
      position: fixed;
      top: 0;
      left: 0;
      height: 100vh;
      width: 100vw;
      background-color: rgba(0, 0, 0, 0.4);
      display: none;
      z-index: 1000;
    }

    #sidebarOverlay.show {
      display: block;
    }

    .mobile_menu {
      position: fixed;
      top: 0;
      right: -250px;
      width: 250px;
      height: 100vh;
      background-color: rgb(23, 9, 67);
      padding: 60px 20px 20px;
      display: flex;
      flex-direction: column;
      align-items: flex-start;
      z-index: 1001;
      transition: right 0.3s ease-in-out;
    }

    .mobile_menu.show {
      right: 0;
    }

    .mobile_menu a,
    .mobile_menu button {
      display: block;
      width: 100%;
      padding: 10px 15px;
      color: white;
      text-decoration: none;
      font-size: 1.2rem;
      background: none;
      border: none;
      cursor: pointer;
      text-align: left;
    }

    .mobile_menu a:hover,
    .mobile_menu button:hover {
      background-color: rgba(255, 255, 255, 0.89);
      color: black;
      border-radius: 5px;
      font-weight: 600;
      padding-left: 25px;
      transition: all 0.2s;
    }
    
    .evac_pang {
      display: flex;
      justify-content: center;
      align-items: center;
      font-size: 2rem;
      font-weight: 600;
      color: rgb(23, 9, 67);
      margin-top: 100px;
      margin-bottom: 50px;
    }
    .evac_pang p {
      margin: 0;
    }
    
    #map {
      display: flex;
      align-self: center;
      justify-self: center;
      width: 80%;
      height: 80vh;
    }
    #citySelect {
        display: flex;
        margin: 20px;
        font-size: 16px;
        border-radius: 5px;
        border: 1px solid #ccc;
        width: 200px;
        height: 40px;
        padding: 0 20px 0 20px;
        justify-self: center;
    }

    footer {
      width: 100%;
      height: 15vh;
      background-color: rgb(23, 9, 67);
      display: flex;
      justify-content: center;
      align-items: center;
      margin-top: 20%;
    }
    .footer_1 {
      color: white;
      font-size: 1.5rem;
      font-weight: 600;
    }
    .grid_container {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 20px;
      padding: 20px;
      margin: 0 10%;
      box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
      background-color: #f9f9f9;
      height: 55vh;
    }
    .grid_container > *:nth-child(n+5) {
      display: none;
    }
    .grid_item {
      display: flex;
      flex-direction: column; /* Stack children vertically */
      justify-content: space-between; /* Push content to top and bottom */
      background-color: #eee;
      padding: 20px;
      width: 100%;
      height: 100%; /* Ensure grid items have consistent height */
      text-align: center;
      border-radius: 10px;
      transition: all 0.3s;
      position: relative; /* Enable absolute positioning for children */
      box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
    }

    .grid_item:hover {
      background-color: #ddd;
      cursor: pointer;
      transition: background-color 0.3s;
    }

    .grid_btn {
      width: 4.5rem;
      height: 2.5rem;
      background-color: rgb(23, 9, 67);
      border-radius: 10px;
      font-size: 0.9rem; 
      /* padding: 6px 24px; */
      border: none;
      justify-content: center;
      align-items: center;
      color: white;
      font-weight: 600;
    }
    .grid_btn:hover {
      color: white;
      font-weight: 600;
      transform: translateY(-3px);
      transition: all 0.3s;
    }
    .grid_btn:active {
      transform: translateY(2px);
    }
 
    .grid_bottom {
      display: flex;
      justify-content: flex-end;  /* push to the right */
      align-items: center;
      width: 100%;
      height: 4rem;
      position: absolute;
      bottom: 0;
      left: 0;
      padding: 0 10px;
      background-color: white;
      border-radius: 0 0 10px 10px;
      gap: 10px;

    }
    .grid_bottom p {
      margin: 0;
    }
    .close_btn {
      position: absolute;
      top: 15px;
      right: 20px;
      font-size: 2rem;
      color: white;
      cursor: pointer;
    }
    .close_btn img {
      width: 30px;
      height: auto;
    }
    .user-dropdown-container {
  position: relative;
  display: inline-block;
  margin-right: 20px; /* adjust to taste */
}

.user-dropdown {
  position: absolute;
  right: 0;
  top: 70px; /* Increase this value to move dropdown lower */
  background: rgb(255, 255, 255);
  border-radius: 15px;
  box-shadow: 0 0px 10px rgba(0,0,0,0.15);
  min-width: 140px;
  display: none;
  flex-direction: column;
  z-index: 1000;
  justify-content: center;
}
.user-dropdown-container {
  margin-right: 10px;
}

.user-dropdown a {
  padding: 10px 14px;
  color: #333;
  text-decoration: none;
  font-size: 14px;
  border-radius: 0;
  display: flex;
  align-self: center;
  justify-content: center;
  width: 100%;
}
.user-dropdown a:hover {
  background:rgb(232, 232, 232);
}

.user-dropdown-container.open .user-dropdown {
  display: flex;
}
.user_info {
  justify-content: center; 
  align-items: center
}
.form-label, .form-check-label  {
  font-size: 16px;
  font-weight: 500;
}
#editModalBody {
  padding: 0;
}
.my-4 {
  margin: 10px 0;
}
#editModalinfo {
  overflow: hidden;
  left: 0;
  top: -15px;
}
.line {
  width: 80%;
  height: 1px;
  background-color: #ccc;
  align-self: center;
}
body.modal-open {
  overflow: hidden;      /* keep the page from scrolling under the modal */
  padding-right: 0 !important;
}
.hover-popup {
  position: fixed;
  top: 100px;
  right: 20px;
  width: 300px;
  background: white;
  border: 1px solid #ccc;
  border-radius: 10px;
  padding: 15px;
  box-shadow: 0 0 15px rgba(0, 0, 0, 0.2);
  z-index: 2000;
  display: none;
  height: auto;
}
.hover-popup h5 {
  margin: 0 0 10px;
  font-size: 18px;
}
.hover-popup p {
  margin: 0;
  font-size: 14px;
  line-height: 1.4;
}
.view_more {
  display: block;
  margin: 20px auto 10px auto;
  font-size: 14px;
  color: rgb(255, 255, 255);
  background-color: rgb(13, 110, 253);
  border: none;
  border-radius: 20px;
  width: 8rem;
  height: 3rem;
  cursor: pointer;
  text-align: center;
  font-weight: 600;
}
.view_more:hover {
  background-color: rgb(15, 91, 203);
  transform: translateY(-3px);
  transition: all 0.3s;
}
.view_more:active {
  transform: translateY(2px);
}
.evac-name {
  font-weight: 500;
  text-align: center;
  margin-bottom: 10px;
  font-size: clamp(0.8rem, 2vw, 1.1rem); /* Responsive font size */
  max-height: 2.4em; /* Limit to 2 lines */
  overflow: hidden;
  text-overflow: ellipsis;
  display: -webkit-box;
  /* -webkit-line-clamp: 2; */
  -webkit-box-orient: vertical;
  word-break: break-word;
}
    @media screen and (max-width: 768px) {
      body, html {
        overflow-x: hidden;
      }
      header {
        padding: 0 2%;
        height: 12vh;
      }
      .inner_container {
        padding: 0 1%;
      }
      .logo {
        width: 50px;
      }
      .middle_inner_container,
      button {
        display: none;
      }
      .hamburger {
        display: block;
      }
      .middle_inner_container, button {
        display: none;
      }
      .mobile_menu.show {
        display: flex;
      }
      .middle_inner_container a {
        font-size: 1rem;
        margin: 0;
      }
      .middle_inner_container {
        width: 50%;
      }
      .page_main {
        width: 90%;
        top: 43%;
      }
      .page_main .shelter_p {
        font-size: 3.5rem;
      }
      .page_main .sub_p {
        font-size: 1rem;
        margin-bottom: 50px;
        line-height: 1.3;
      }
      .page_main .head_p {
        font-size: 1rem;
      }
      .image_main {
        height: 68vh;
      }
      .one_page {
        flex-direction: column;
        margin-top: 100px;
        padding: 0;
      }
      .one_page_p {
        margin: 0 5%;
      }
      .one_page_p .sub_left_1 {
        font-size: 2.5rem;
        margin-bottom: 10px;
      }
      .one_page_p .sub_left_2 {
        font-size: 1rem;
        line-height: 20px;
        font-weight: 500;
      }
      .one_page_pic {
        margin: 30px 0;
        display: flex;
        flex-direction: row;
        width: 100%;
        height: auto;
        justify-content: center;
        align-items: center;
      }
      .pips {
        width: 56%;
        height: auto;
        margin: 0 0 0 110px;
      }
      .svg {
        width: 280px;
        height: auto;
      }

      .two_page {
        flex-direction: column-reverse;
        margin-top: 100px;
        padding: 0;
      }
      .two_page_p {
        margin: 0 5%;
      }
      .two_page_p .sub_right_1 {
        font-size: 2.5rem;
        margin-bottom: 10px;
      }
      .two_page_p .sub_right_2 {
        font-size: 1rem;
        line-height: 20px;
        font-weight: 500;
      }
      .two_page_pic {
        margin: 30px 0;
        display: flex;
        flex-direction: row;
        width: 100%;
        height: auto;
        justify-content: center;
        align-items: center;
        margin-left: -110px;
      }
      .two_page_pic .pips2,
      .two_page_pic .svg2 {
        width: 56%; /* Match the width of both elements */
        height: auto; /* Maintain aspect ratio */
        object-fit: cover; /* Ensure the content fits properly */
      }
      
      /* .two_page {
        flex-direction: column-reverse;
        margin-top: 100px;
        padding: 0;
      }
      .two_page_p {
        margin: 0 5%;
      }
      .two_page_p .sub_right_1 {
        font-size: 2.5rem;
        margin-bottom: 10px;
      }
      .two_page_p .sub_right_2 {
        font-size: 1rem;
        line-height: 20px;
        font-weight: 500;
      }
      .two_page_pic {
        margin: 30px 0;
        display: flex;
        flex-direction: row;
        width: 100%;
        justify-content: center;
        align-items: center;
      }
      .two_page_pic .pips2 {
        width: 56%;
        height: auto;
        margin: 0 20px 0 0;
      }
      .two_page_pic .svg2 {
        width: 252px;
        height: auto;
      } */

      .three_page {
        flex-direction: column;
        margin-top: 100px;
        padding: 0;
      }
      .three_page_p {
        margin: 0 5%;
      }
      .three_page_p .sub_left_1 {
        font-size: 2.5rem;
        margin-bottom: 10px;
      }
      .three_page_p .sub_left_2 {
        font-size: 1rem;
        line-height: 20px;
        font-weight: 500;
      }
      .three_page_pic {
        margin: 30px 0;
        display: flex;
        flex-direction: row;
        width: 100%;
        height: auto;
        justify-content: center;
        align-items: center;
      }
      .pips3 {
        width: 56%;
        height: auto;
        margin: 0 0 0 110px;
      }
      .svg3 {
        width: 280px;
        height: auto;
      }

      .grid_container {
        margin: 0 3%;
        width: auto;
        grid-template-columns: repeat(2, 1fr); /* 2 columns for mobile devices */
        height: auto; /* Adjusted height */
      }

      .grid_item {
        position: relative; /* Make the grid_item the reference for absolute positioning */
      }
      .grid_item p {
        font-size: 0.8rem; /* Further reduce font size */
        margin: 0; /* Remove margin */
        position: relative;
      }
      .grid_item:hover {
        background-color: #ddd;
        cursor: pointer;
        transition: background-color 0.3s;
      }
      
      .grid_btn {
        width: 4rem;
        height: 2rem;
        border: 1px solid rgb(0, 0, 0);
        border-radius: 5px;
        display: inline-block;
      }
      .grid_bottom {
        display: flex;
        justify-content: flex-end;  /* push to the right */
        align-items: center;
        width: 100%;
        height: 3rem;
        position: absolute;
        bottom: 0;
        left: 0;
        padding: 0 10px;
        background-color: white;
        border-radius: 0 0 10px 10px;
        gap: 10px;
      }

      .evac_pang p {
        font-size: 1.5rem;
        margin-top: 50px;
        text-align: center;
      }
      .map_container {
        width: 90%;
        height: 50vh;
        margin: 0 auto;
      }
      footer {
        height: 10vh;
      }
      .footer_1 {
        font-size: 1rem;
      }
      .user_person {
        display: none;
      }
      
    }
    .modal {
  display: none;
  position: fixed;
  z-index: 9999;
  left: 0; top: 0; width: 100vw; height: 100vh;
  background: rgba(0,0,0,0.3);
  justify-content: center;
  align-items: center;
}
.modal-content {
  background: #fff;
  border-radius: 30px;
  width: 500px;
  max-width: 95vw;
  padding: 0 0 30px 0;
  box-shadow: 0 0 40px #0002;
  margin: auto;
  position: relative;
  animation: modalIn .2s;
}
@keyframes modalIn { from { transform: scale(0.95); opacity: 0; } to { transform: scale(1); opacity: 1; } }
#closingcloseModal {
  position: absolute;
  top: 10px; 
  right: 30px;
  font-size: 2rem;
  font-weight: bold;
  color: #222;
  cursor: pointer;
  background: none;
  border: none;
}
.modal-body {
  display: flex;
  gap: 24px;
  padding: 40px 30px 0 30px;
}
.modal-img {
  min-width: 150px;
  min-height: 150px;
  width: 150px;
  height: 150px;
  background: #ddd;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 2rem;
  font-weight: 700;
  color: #222;
  border-radius: 10px;
  overflow: hidden;
}
.modal-img img {
  width: 100%; height: 100%; object-fit: cover;
}
.modal-info {
  flex: 1;
  font-size: 1rem;
}
.modal-info p {
  margin: 0 0 10px 0;
}
  </style>
</head>
<body>
  <header>
    <div class="inner_container">
      <img class="logo" src="./images/logo4.png" alt="Logo" />
      <div class="middle_inner_container">
        <a class="home" href="#">Home</a>
        <a class="update" href="#">Update</a>
        <a class="about" href="#">About</a>
        <a class="contact" href="#">Contact</a>
      </div>



    <div class="user-dropdown-container" id="userDropdownContainer">
      <div class="user_info" onclick="toggleUserDropdown()" style="cursor: pointer; ">
        <img class="user_person" src="./images/user_person.jpg" alt="User Image" style="width: 65px; border-radius: 100%;">
      </div>
      <div class="user-dropdown" id="userDropdown">
        <span style="font-weight: 600; text-align: center; margin: 20px 10px 10px 10px;"><?= "$firstName $lastName" ?></span>
        <div class="line"></div>
        <a href="a_user_edit_info.php?user_id=<?= urlencode($userId) ?>" 
        class="edit-admin-btn"
        style="border-radius: 0;">
        Edit Info</a>
        <a href="user_logout.php"
        style="border-radius: 0 0 15px 15px;">
        Logout</a>
      </div>
    </div>

          <div class="hamburger" onclick="openSidebar()">
        <img src="images/hamburger.svg">
      </div>

    </div>

  </header>

  <div class="modal fade" id="editModalinfo" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
  <div class="modal-dialog" style="width: 500px;">
    <div class="modal-content">
      <!-- We'll replace the header/body/footer via AJAX -->
      <div class="modal-header">
        <h5 class="modal-title" id="editModalLabel">Edit User</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="editModalBody">
        <!-- content loaded here -->
        <div class="text-center py-4">Loading…</div>
      </div>
    </div>
  </div>
</div>
    
    <div id="sidebarOverlay" onclick="openSidebar()"></div>

    <div class="mobile_menu" id="mobileMenu">
      <div class="close_btn" onclick="closeSidebar()">
        <img src="images/close.svg">
      </div>
      <a href="#">Home</a>
      <a href="#">Update</a>
      <a href="#">About</a>
      <a href="#">Contact</a>
      <button class="logout_btn" onclick="logout()">Log Out</button>
    </div>

  <main>
    <div class="page_main">
      <p class="head_p">EVACUATION MANAGEMENT SYSTEM</p>
      <p class="shelter_p">ShelterEase</p>
      <p class="sub_p">
        Effective shelter management hinges on efficient organization, consistent
        protocols, and seamless communication. Prioritize occupant safety by
        implementing a comprehensive shelter management system that enables
        real-time updates and clear evacuation routes. Foster a proactive
        environment with readily accessible shelter information and effective
        coordination during emergencies.
      </p>
    </div>

    <div class="image_main"></div>

    <div class="one_page">
      <div class="one_page_p">
        <p class="sub_left_1">Digitizing the<br />Mustering Process</p>
        <p class="sub_left_2">
          Lorem ipsum dolor sit amet consectetur, adipisicing elit. Ut nisi eum
          doloremque facilis sed modi beatae similique ducimus animi, neque hic
          quae unde quibusdam quas? Ad labore natus reiciendis optio!
        </p>
      </div>
      <div class="one_page_pic">
        <img class="pips" src="./images/sample1.jpg" alt="Sample" />
        <img class="svg" src="./images/square.png" alt="Graphic" />
      </div>
    </div>

    <div class="two_page">
      <div class="two_page_pic">
        <img class="svg2"  src="./images/square.png">    
        <img class="pips2" src="./images/second_pic.jpg">  
      </div>
        <div class="two_page_p">
              <p class="sub_right_1">Stronger Communication <br> Channels</p>
              <p class="sub_right_2">Lorem ipsum dolor sit amet consectetur adipisicing elit.
                  Aspernatur sequi nesciunt dolores ipsam, odio ullam!
                  Hic dolores fugit amet id quia velit minus cum.
                  Maxime cupiditate a veniam eos deleniti.</p>
          </div>
      </div>

      <div class="three_page">
        <div class="three_page_p">
                <p class="sub_left_1">Improved Efficiency and <br> Speed of Evacuations</p>
                <p class="sub_left_2">Lorem, ipsum dolor sit amet consectetur adipisicing elit.
                    Excepturi non at, praesentium id sunt magnam possimus cum
                    fugiat numquam maiores voluptatum nisi officia eligendi
                    quaerat, perspiciatis quia voluptatibus porro. Consequuntur.</p>
            </div>
            <div class="three_page_pic">
              <img class="pips3" src="./images/third_pic.jpg">
              <img class="svg3"  src="./images/square.png">
            </div>
        </div>

        <!-- EVACUATIONS IN PANGASINAN -->
         <div class="evac_pang"><p>
          EVACUATION CENTER IN PANGASINAN
         </p></div>

        <div class="grid_container">
              <?php foreach ($locations as $evac): ?>
                <div class="grid_item">
                  <div class="evac_name" style="font-weight: 600; margin-bottom: 5%;">
                    <?= htmlspecialchars($evac['evac_name']) ?>
                  </div>
                  <div style="flex: 1; display: flex; align-items: center; justify-content: center; background: #fff; border-radius: 10px; margin-bottom: 10px; min-height: 120px;">
                    <?php if (!empty($evac['evac_photo'])): ?>
                      <img src="../a_admin/uploads/<?= htmlspecialchars($evac['evac_photo']) ?>" alt="Evacuation Photo" style="width: 100%; height: 100%; object-fit: cover; border-radius: 10px;">
                    <?php else: ?>
                      <span style="font-size: 2rem; font-weight: 700; color: #222;">IMAGE</span>
                    <?php endif; ?>
                  </div>
                  <div class="grid_bottom">
                    <button class="grid_btn view-btn"
                        data-evac='<?= htmlspecialchars(json_encode([
                        'name' => $evac['evac_name'],
                        'address' => $evac['address'],
                        'photo' => $evac['evac_photo'],
                        'staff' => $evac['staff_name'],
                        'capacity' => $evac['capacity'],
                        'details' => $evac['details'] ?? 'No details available.'
                        ]), ENT_QUOTES) ?>'
                    >View</button>
                    </div>
                </div>
              <?php endforeach; ?>
        </div>

        <button class="view_more" onclick="view_more()">View More</button>


        <!-- MODAL FOR VIEWING ITO -->

                  <div id="evacModal" class="modal" style="display:none;">
          <div class="modal-content">
            <span class="closing-btn" id="closingcloseModal">&times;</span>
            <div class="modal-body">
              <div class="modal-img" id="modalImg"></div>
              <div class="modal-info">
                <p><strong>NAME OF THE EVACUATION:</strong> <span id="modalName"></span></p>
                <p><strong>ADDRESS:</strong> <span id="modalAddress"></span></p>
                <p><strong>MANAGED BY:</strong> <span id="modalStaff"></span></p>
                <p><strong>CAPACITY:</strong> <span id="modalCapacity"></span></p>
                <p><strong>DETAILS:</strong><br><span id="modalDetails"></span></p>
              </div>
            </div>
          </div>
        </div>

        <!-- MAPPINGGGGG -->
        <div class="evac_pang"><p>
          EVACUATIONS MAPPING
         </p></div>

         <select id="citySelect">
          <option value="" disabled selected>Select a city</option>
          <option value="bayambang">Bayambang</option>
          <option value="sancarlos">San Carlos City</option>
          <option value="urdaneta">Urdaneta</option>
        </select>
        <div id="map"></div>
        <div id="hoverPopup" class="hover-popup"></div>
  </main>

  <footer>
      <p class="footer_1">© 2025 ShelterEase. All rights reserved.</p>
      <p></p>
      <p></p>
  </footer>

  <script>
    const map = L.map('map', {
  minZoom: 10,
  maxZoom: 15,
}).setView([15.8949, 120.2863], 5);  // Pangasinan province center

// Load OSM tiles
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

// Add saved markers

// after you’ve done: const map = L.map('map')…
const locations = <?= json_encode($locations) ?>;
const popupDiv = document.getElementById("hoverPopup");

locations.forEach(loc => {
  const marker = L.marker([loc.latitude, loc.longitude]).addTo(map);

marker.on("mouseover", () => {
    popupDiv.innerHTML = `
      <div style="display: flex; flex-direction: column; align-items: center; text-align: center;">
        <div style="width: 130px; height: 130px; margin-bottom: 10px; border-radius: 10px; overflow: hidden; background: #eee;">
          ${
            loc.evac_photo
              ? `<img src="../a_admin/uploads/${loc.evac_photo}" alt="Evacuation Photo" style="width: 100%; height: 100%; object-fit: cover;">`
              : `<span style="display: flex; align-items: center; justify-content: center; width: 100%; height: 100%; color: #aaa;">No Image</span>`
          }
        </div>
        <h5 style="margin: 0 0 5px 0; font-size: 18px;">${loc.evac_name}</h5>
        <div style="width: 100%; text-align: left;">
          <strong style="margin-bottom: 10px;";>Address:</strong> ${loc.address ?? 'N/A'}<br>
          <strong style="margin-bottom: 10px;>Managed by:</strong> ${loc.staff_name && loc.staff_name.trim() !== '' ? loc.staff_name : 'No assigned yet'}<br>
          <strong style="margin-bottom: 10px;>Total Capacity:</strong> ${loc.capacity ?? 'N/A'}
        </div>
      </div>
    `;
    popupDiv.style.display = "block";
  });

  marker.on("mouseout", () => {
    popupDiv.style.display = "none";
  });
});

const cities = {
  bayambang: {
    coords: [15.8075, 120.4575],
    message: 
    `<strong>Welcome to Bayambang!</strong><br>
    <button onclick="alert('You clicked Bayambang!')">View</button>`
  },
  sancarlos: {
    coords: [15.92609, 120.34862],
    message:
     `<strong>Welcome to San Carlos City!</strong><br>
    <button onclick="alert('You clicked San Carlos City!')">View</button>`
  },
  urdaneta: {
    coords: [15.9759, 120.5653],
    message: 
     `<strong>Welcome to Urdaneta!</strong><br>
    <button onclick="alert('You clicked Urdaneta!')">View</button>`
  },
};

// disable the default
map.zoomControl.remove();

// add it elsewhere
L.control.zoom({
  position: 'bottomright'  // or 'topleft', 'topright', 'bottomleft'
}).addTo(map);

let currentMarker = null;

document.getElementById('citySelect').addEventListener('change', function() {
  const selected = this.value;

  if (cities[selected]) {
    const { coords, message } = cities[selected];

    map.setView(coords, 13);
  }
});

function view_more() {
        window.location.href = "user_view_more_evac.php";
    }
  </script>

  <script>
document.addEventListener('DOMContentLoaded', function() {
  // Modal elements
  const modal = document.getElementById('evacModal');
  const closeModal = document.getElementById('closingcloseModal');
  const modalImg = document.getElementById('modalImg');
  const modalName = document.getElementById('modalName');
  const modalAddress = document.getElementById('modalAddress');
  const modalStaff = document.getElementById('modalStaff');
  const modalCapacity = document.getElementById('modalCapacity');
  const modalDetails = document.getElementById('modalDetails');

  // Open modal on button click
  document.querySelectorAll('.view-btn').forEach(btn => {
    btn.addEventListener('click', function(e) {
      const evac = JSON.parse(this.getAttribute('data-evac'));
      modalName.textContent = evac.name || '';
      modalAddress.textContent = evac.address || '';
      modalStaff.textContent = evac.staff || '';
      modalCapacity.textContent = evac.capacity || '';
      modalDetails.textContent = evac.details || '';

      // Show image or placeholder
      if (evac.photo) {
        modalImg.innerHTML = `<img src="../a_admin/uploads/${evac.photo}" alt="Evacuation Photo">`;
      } else {
        modalImg.innerHTML = `<span>IMAGE</span>`;
      }

      modal.style.display = 'flex';
    });
  });

  // Close modal
  closeModal.onclick = () => modal.style.display = 'none';
  window.onclick = e => { if (e.target === modal) modal.style.display = 'none'; };
});
</script>
</body>

<script>
document.addEventListener("DOMContentLoaded", function () {
  const header = document.querySelector("header");
  // Always add the scrolled class on load
  header.classList.add("scrolled");

  window.addEventListener("scroll", function () {
    if (window.scrollY > 0) {
      header.classList.add("scrolled");
    } else {
      header.classList.add("scrolled"); // Keep it always
    }
  });
});

    function openSidebar() {
      document.getElementById("mobileMenu").classList.add("show");
    }

    function closeSidebar() {
      document.getElementById("mobileMenu").classList.remove("show");
    }

    function logout() {
        window.location.href = "user_login.php";
    }
</script>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    const container = document.querySelector('.user-dropdown-container');
    const avatar   = document.getElementById('userAvatar');

    avatar.addEventListener('click', e => {
      e.stopPropagation();
      container.classList.toggle('open');
    });

    // close when clicking outside
    document.addEventListener('click', () => {
      container.classList.remove('open');
    });
  });

    function toggleUserDropdown() {
  document.getElementById("userDropdownContainer").classList.toggle("open");
}

// Close dropdown when clicking outside
document.addEventListener('click', function(event) {
  const container = document.getElementById("userDropdownContainer");
  if (!container.contains(event.target)) {
    container.classList.remove("open");
  }
});


$(document).on('click', '.edit-admin-btn', function(e) {
  e.preventDefault();
  const url = $(this).attr('href');
  const $modal = $('#editModalinfo');
  $modal.modal('show');
  // Load the form HTML from your PHP into the modal-body
  $modal.find('.modal-body').load(url + ' #editForm', function() {
    // Attach submit handler after form is loaded
    $('#editForm').on('submit', function(e) {
      e.preventDefault();
      const $form = $(this);
      $.post('user_update_users.php', $form.serialize(), function(resp) {
        if (resp.success) {
          // Hide modal using Bootstrap 5 API
          const modalEl = document.getElementById('editModalinfo');
          const modalInstance = bootstrap.Modal.getInstance(modalEl);
          if (modalInstance) modalInstance.hide();
          location.reload();
        } else {
          alert('Error: ' + resp.error);
        }
      }, 'json');
    });
  });
});

</script>
</html>
