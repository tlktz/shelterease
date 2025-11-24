<?php
session_start();
include 'connection.php';


if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 1) {
    header('Location: ../a_user/user_login.php');
    exit;
}

// Ensure user is logged in 
  $countStmt = $conn->query("SELECT COUNT(*) FROM evacuation_info");
  $totalEvacCenters = (int)$countStmt->fetchColumn();

  $countStmt2 = $conn->query("SELECT COUNT(*) FROM users WHERE user_type = 3");
  $totalUsers = (int)$countStmt2->fetchColumn();

  $countStmt3 = $conn->query("SELECT COUNT(*) FROM users WHERE user_type = 2");
  $totalStaff = (int)$countStmt3->fetchColumn();

  $countStmt4 = $conn->query("SELECT COUNT(*) FROM users WHERE user_type = 1");
  $totalAdmin = (int)$countStmt4->fetchColumn();

  // Fetch admin first and last name
  $userId = (int)$_SESSION['user_id'];
  $stmt = $conn->prepare(
      'SELECT up.user_first_name, up.user_last_name
      FROM users u
      JOIN user_profile up ON u.user_id = up.user_id
      WHERE u.user_id = ? AND u.user_type = 1
      LIMIT 1'
  );
  $stmt->execute([$userId]);
  $admin = $stmt->fetch(PDO::FETCH_ASSOC);

  $firstName = htmlspecialchars($admin['user_first_name'] ?? 'Admin', ENT_QUOTES);
  $lastName  = htmlspecialchars($admin['user_last_name']  ?? '', ENT_QUOTES);

  if (!empty($_SESSION['show_welcome'])) {
    unset($_SESSION['show_welcome']);
    ?>
    <div id="welcome-alert" class="alert alert-info" style="position: fixed; top:80px; right:1rem; z-index:1050;">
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
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- <link rel="stylesheet" href="./styles/style_admin_dashb.css"> -->
    <title>Document</title>

    <script>
    history.pushState(null, null, location.href);
    window.addEventListener('popstate', function () {
        history.pushState(null, null, location.href);
    });
</script>
</head>
<style>
  body {
  overflow: hidden;
  font-family: 'Inter';
  height: 100vh;
  width: 100%;
  margin: 0;
  padding: 0;
  background: rgb(242, 242, 242);
  box-sizing: border-box;
}

aside {
  display: flex;
  flex-direction: column;
  position: fixed;
  width: 280px;
  height: 100vh;
  background: rgb(14, 31, 56);
  color: white;
  padding: 20px 5px 20px 8px;
  /* margin: 10px; */
  border-radius: 0 5px 5px 0;
  box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
  transition: all 0.3s ease-in-out;
}

aside.collapsed {
  width: 80px;
  align-items: center;
}

aside.collapsed .shelter_p,
aside.collapsed a span {
  display: none;
}

aside.collapsed .logout_btn {
  width: 40px;
  align-self: center;
}

aside.collapsed .logout_btn span {
  display: none;
}

aside.collapsed .logout_btn img {
  margin: 0;
}

.logo_img {
  width: 35px;
  height: 35px;
  border-radius: 50%;
}

img {
  width: 35px;
  height: 35px;
  border-radius: 2px;
}

.sidebar_top {
  display: flex;
  align-items: center;
  margin: 20px 25px 0 25px;
}

.shelter_p {
  font-size: 20px;
  font-weight: 700;
  margin: 0 0 0 10px;
}

.line {
  width: 90%;
  height: 1px;
  background-color: white;
  margin: 20px 10px 0 10px;
}

a {
  text-decoration: none;
  width: 98%;
  height: 50px;
  align-content: center;
  box-sizing: border-box;
  padding-left: 13px;
  font-weight: 600;
  color: white;
  font-size: 15px;
  display: flex;
  align-items: center;
  margin-bottom: 3px;
}

a:hover {
  background-color: rgb(117, 126, 195);
  transition: all 0.3s ease-in-out;
  font-weight: 600;
  border-radius: 20px;
}

.dashboard {
  background-color: rgb(95, 102, 156);
  transition: all 0.3s ease-in-out;
  font-weight: 600;
  border-radius: 20px;
}

main {
    margin-left: 280px;
    height: 100vh;
    transition: all 0.3s ease-in-out;
}
main.collapsed {
  margin-left: 80px;
}

header {
  width: 100%;
  height: 60px;
  background-color: white;
  padding-right: 20px;
  display: flex;
  align-items: center;
  justify-content: end;
  box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.1);
}

.logout_btn {
  width: 150px;
  height: 40px;
  background-color: rgb(18, 29, 77);
  border: none;
  align-self: center;
  color: white;
  font-weight: 600;
  font-size: 17px;
  border-radius: 50px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-top: 80px;
  transition: all 0.2s;
}

.logout_btn:hover {
  background-color: rgb(101, 69, 207);
  box-shadow: 0 6px 8px rgba(0, 0, 0, 0.2); 
  transform: translateY(-4px); 
  font-weight: 600;
}

.logout_btn:active {
  background-color: rgb(145, 126, 205);
  font-weight: 600;
  transform: translateY(7px);
}

.image_icon {
  margin-right: 10px;
}

.hamburger_icon {
  margin-left: auto;
  margin-right: 20px;
  width: 30px;
  cursor: pointer;
  transition: background 0.3s;
}

.hamburger_icon:hover {
  background-color: rgb(215, 215, 215);
  border-radius: 8px;
}
.hamburger_icon.collapsed {
  margin: 0;
}

.sidebar_down {
  display: flex;
  flex-direction: column;
  margin-top: 20px;
}

.aside_logout {
  width: 20px;
  height: 20px;
  margin-right: 5px;
}

.main_header {
  display: flex;
  justify-content: end;
  align-items: center;
  margin-bottom: 10px;
  margin-right: 10px;
  box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.1);
}

.header_user_img {
  width: 45px;
  height: 45px;
  border-radius: 100%;
  margin: 10px;
}

.main_header_info {
  display: flex;
  flex-direction: column;
  padding: 0 20px 0 0;
}

.main_main_container {
  /* display: flex;
  flex-direction: column; */
  background-color: white; 
  height: 100vh; 
  width: 100%; 
  border-radius: 5px; 
  box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.1);
  padding: 10px 30px 0 30px; 
  box-sizing: border-box;
}
/* .main_main_container {
  background-color: white;
    margin-left: 280px;
    height: 96vh;
    padding: 10px 20px 0 20px;
    transition: all 0.3s ease-in-out;
}
.main_main_container.collapsed {
  margin-left: 100px;
} */


.main_main_paragraph {
  color: black;
  font-size: 40px;
  font-weight: 700;
  margin: 10px 0 0 0px;
}
p {
  margin: 0;
}

.dashb_container {
  display: flex;
  justify-content: center;
  align-items: center;
  height: 110px;
  width: 260px;
  font-family: 'Inter', sans-serif;
  border-radius: 10px;
  /* background: linear-gradient(to right, rgb(58, 89, 135), rgb(147, 185, 234)); */
  box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.53);
  color: white;
  margin-top: 20px;
  gap: 25px;
}

main.collapsed .dashb_container {
  width: 300px;
  gap: 25px;
}
.dashb_container_two {
  display: flex;
  justify-content: center;
  align-items: center;
  width: 80px;
  height: 80px;
  background-color: rgba(255, 255, 255, 0.24);
  border-radius: 10px;
}

.number_dashb {
  font-size: 35px;
  font-weight: 700;
}

.dashb_icons {
  width: 60px;
  height: 60px;
}

.total_dashb {
  font-size: 15px;
  font-weight: 650;
  line-height: 1.5;
}
.dashb_in_left_container {
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
}

.grid_main {
  display: grid;
  grid-template-columns: repeat(4, minmax(300px, 1fr)); 
  gap: 1px;
  margin-top: 10px;
  justify-items: center;
  align-items: center;
  transition: all 0.3s ease-in-out;
}

main.collapsed .grid_main {
  display: grid;
  grid-template-columns: repeat(4, minmax(300px, 1fr)); 
  gap: 10px; 
  padding: 10px;
  justify-items: center;
  align-items: center;
  overflow-x: auto;
  transform: scale(0.95);
  opacity: 0.9;
}
.user-dropdown-container {
  position: relative;
  display: inline-block;
  margin-right: 20px; /* adjust to taste */
}

.user-dropdown {
  position: absolute;
  right: 0;
  top: 50px; /* Increase this value to move dropdown lower */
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

.modal-body {
  padding: 0;
}
.my-4 {
  margin: 10px 0;
}
.modal {
  overflow: hidden;
  left: 0;
  top: -15px;
}
</style>

<body>

<aside id="sidebar">
            <img src="./images/menu.svg" class="hamburger_icon" id="hamburgerBtn">
    <div class="sidebar_top">
      <img class="logo_img" src="./images/shelter_final.png">
      <p class="shelter_p">SHELTEREASE</p>
    </div>
    <div class="line"></div>

    <div style="display: flex; flex-direction: column; margin-top: 20px;">
      <a href="admin_manage_dashboard.php" class="dashboard">
        <img src="./images/dashboard.svg" class="image_icon">
        <span>Dashboard</span>
      </a>
      <a href="admin_manage_evac.php" class="manage_evac">
        <img src="./images/evacuation_final.svg" class="image_icon">
        <span>Manage Evacuation Center</span>
      </a>
      <a href="admin_manage_admin.php" class="manage_admin"> 
        <img src="./images/admin_white.svg" class="image_icon">
        <span>Manage Admin</span>
      </a>
      <a href="admin_manage_staff.php" class="manage_staff">
        <img src="./images/staff.svg" class="image_icon">
        <span>Manage Staff</span>
      </a>
      <a href="admin_manage_users.php" class="manage_users">
        <img src="./images/residents_white.svg" class="image_icon">
        <span>Manage Users</span>
      </a>
      <!-- <a href="admin_manage_occupancy.php" class="occupancy">
        <img src="./images/occupancy.svg" class="image_icon">
        <span>Occupancy</span>
      </a> -->
      <!-- <button class="logout_btn" onclick="logout()">
        <img src="./images/logout.svg" style="width: 20px; height: 20px; margin-right: 5px;">
        <span>LOGOUT</span>
      </button> -->
    </div>
  </aside>


    <main id="mainContent">

        <header class="main_header">
  <div style="display: flex; align-items: center; justify-content: center;">
    <div class="user-dropdown-container" id="userDropdownContainer">
      <div class="user_info" onclick="toggleUserDropdown()" style="cursor: pointer; ">
        <img src="./images/user_person.jpg" alt="User Image" style="width: 45px; height: 45px; border-radius: 100%;">
      </div>
      <div class="user-dropdown" id="userDropdown">
        <a href="a_admin_edit_info.php?user_id=<?= urlencode($userId) ?>" 
        class="edit-admin-btn"
        style="border-radius: 15px 15px 0 0;">
        Edit Info</a>
        <a href="admin_logout.php" style="border-radius: 0 0 15px 15px;">Logout</a>
      </div>
    </div>
    <div class="user_text" style="display: flex; flex-direction: column; padding: 0 20px 0 0;">
      <span style="font-weight: 600;"><?= "$firstName $lastName" ?></span>
      <span style="font-size: 13px">Admin</span>
    </div>
  </div>
</header>

<!-- Edit Admin Modal -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <!-- We'll replace the header/body/footer via AJAX -->
      <div class="modal-header">
        <h5 class="modal-title" id="editModalLabel">Edit Admin</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <!-- content loaded here -->
        <div class="text-center py-4">Loading…</div>
      </div>
    </div>
  </div>
</div>
          
        <div class="main_main_container">
            <div>
              <p class="main_main_paragraph">Dashboard</p>
            </div>  
            <div class="grid_main">

      <div class="dashb_container" style="background-color: rgb(244, 204, 91);">
        <div class="dashb_container_two">
          <input class="dashb_icons" type="image" src="./images/evacuation1.svg">
        </div>
        <div class="dashb_in_left_container">
        <span class="total_dashb" style="color: black; justify-self: center; text-align: justify;">Total Evacuation</span>
          <span class="number_dashb" style="color: black; justify-self: center; font-size: 40px;" >
            <?= htmlspecialchars($totalEvacCenters) ?>
          </span>
        </div>
      </div>

      <div class="dashb_container" style="background-color: rgb(146, 129, 223);">
        <div class="dashb_container_two">
        <input class="dashb_icons" type="image" src="./images/admin1.svg">
        </div>
        <div class="dashb_in_left_container">
          <span class="total_dashb" style="color: black; justify-self: center">Total Users</span>
        <p class="number_dashb" style="color: black; justify-self: center;">
            <?= htmlspecialchars($totalUsers) ?>
          </p>
        </div>
      </div>

      <div class="dashb_container" style="background-color: rgb(237, 103, 103);">
        <div class="dashb_container_two">
        <input class="dashb_icons" type="image" src="./images/staff1.svg">
        </div>
        <div class="dashb_in_left_container">
          <span class="total_dashb" style="color: black; justify-self: center">Total Staff</span>
          <p class="number_dashb" style="color: black; justify-self: center;">
            <?= htmlspecialchars($totalStaff) ?>
          </p>
        </div>
      </div>

      <div class="dashb_container" style="background-color: rgb(146, 204, 252);">
        <div class="dashb_container_two">
        <input class="dashb_icons" type="image" src="./images/admin2.svg">
        </div>
        <div class="dashb_in_left_container">
          <span class="total_dashb" style="color: black; justify-self: center">Total Admin</span>
          <p class="number_dashb" style="color: black; justify-self: center;">
            <?= htmlspecialchars($totalAdmin) ?>
          </p>
        </div>
      </div>

      
      </div>

      <div>
        <?php 
      include "reports.php";
      ?>
      </div>
      
      

        </div>
    </main>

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

</script>

</body>

<script>  
    const hamburgerBtn = document.getElementById('hamburgerBtn');
    const sidebar = document.getElementById('sidebar');
    const main = document.getElementById('mainContent');

    hamburgerBtn.addEventListener('click', () => {
      sidebar.classList.toggle('collapsed');
      main.classList.toggle('collapsed');
    });

    function logout() {
        window.location.href = "../a_user/user_login.php";
    }

    history.pushState(null, null, location.href);
    window.onpopstate = function() {
      location.reload();
    };

</script>

<script>
  // Using jQuery
$(document).on('click', '.edit-admin-btn', function(e) {
  e.preventDefault();
  const url = $(this).attr('href');
  const $modal = $('#editModal');
  $modal.modal('show');
  // Load the form HTML from your PHP into the modal-body
  $modal.find('.modal-body').load(url + ' #editForm', function() {
    // Attach submit handler after form is loaded
    $('#editForm').on('submit', function(e) {
      e.preventDefault();
      const $form = $(this);
      $.post('admin_update_admin.php', $form.serialize(), function(resp) {
        if (resp.success) {
          // Hide modal using Bootstrap 5 API
          const modalEl = document.getElementById('editModal');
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
