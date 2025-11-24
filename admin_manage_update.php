<?php
session_start();
include "connection.php";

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
    $lastName  = htmlspecialchars($admin['user_last_name'] ?? '', ENT_QUOTES);  

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 1) {
    header('Location: ../a_user/user_login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === "POST") {
    // Retrieve POST data
    $users       = $_POST['select_user']   ?? null;
    $title       = $_POST['title']         ?? '';
    $description = $_POST['description']   ?? '';

    try {
        // Prepare & bind
        $stmt = $conn->prepare(
            "INSERT INTO updates (type_of_user, update_title, update_description)
             VALUES (:type_of_user, :title, :description)"
        );
        $stmt->bindParam(':type_of_user',  $users);
        $stmt->bindParam(':title',         $title);
        $stmt->bindParam(':description',   $description);

        // Execute and check
        if ($stmt->execute()) {
            echo "<script>
                    alert('Update successfully added!');
                    window.location.href = 'admin_manage_update.php';
                  </script>";
            exit;
        } else {
            echo "<script>
                    alert('Failed to add update. Please try again.');
                    window.location.href = 'admin_manage_update.php';
                  </script>";
            exit;
        }
        
    } catch (PDOException $e) {
        // On error, show the exception message
        $msg = addslashes($e->getMessage());
        echo "<script>
                alert('Error: {$msg}');
                window.location.href = 'admin_manage_update.php';
              </script>";
        exit;
    }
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
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- <link rel="stylesheet" href="./styles/style_admin_manage_staff.css"> -->
    <title>Manage Staff</title>
</head>
<style>
  
  body {
      overflow: hidden;
      font-family: 'Inter';
      height: 100vh;
      width: 100%;
      margin: 0;
      padding: 0;
      font-family: Inter;
      /* background-color: rgb(219, 219, 219); */
      /* background-color: rgb(60, 137, 100);  */
      /* background: linear-gradient(to bottom, rgb(25, 27, 40),  rgb(9, 15, 41)); */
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
    display: flex;
    flex-direction: column;
    align-items: center;
    transition: all 0.3s ease-in-out;
}

  aside.collapsed .shelter_p,
  aside.collapsed a span {
      display: none; /* Hide text in the sidebar */
  }

  aside.collapsed .logout_btn {
      width: 40px;
      align-self: center;
  }
  aside.collapsed .logout_btn span {
    display: none; /* Hide text in the logout button */
  }

  aside.collapsed .logout_btn img {
    margin: 0;
  }
  img {
      width: 35px;
      height: 35px;
      border-radius: 1px;
  }
  .logo_img {
      border-radius: 100%;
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
      /* border: solid 1px white; */
      align-content: center;
      box-sizing: border-box;
      padding-left: 13px;
      /* margin-left: 10px; */
      font-weight: 600;
      color: white;
      font-size: 15px;;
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
  .update {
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
      /* border-radius: 50px; */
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
  @media (max-width: 768px) {
    .modal-dialog {
      max-width: 95%;
    }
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
    box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.1);
    margin: 0 0 10px 0;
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

  .main_main_paragraph {
    color: black;
    font-size: 40px;
    font-weight: 700;
    margin: 10px 0 0 0px;
  }
  #add_button {
  width: 160px; 
  height: 40px; 
  background-color: rgb(72, 56, 222); 
  border: none; 
  color: white; 
  font-weight: 700; 
  font-size: 15px; 
  border-radius: 10px; 
  cursor: pointer; 
  display: flex; 
  align-items: center; 
  justify-content: center; 
  padding: 0 15px; 
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); 
  transition: all 0.2s;
  gap: 1px;
}

  #add_button:hover {
  background-color: rgb(108, 96, 217); 
  box-shadow: 0 6px 8px rgba(0, 0, 0, 0.2); 
  transform: translateY(-4px); 
  color: white;
}
#add_button:active {
        background-color: rgb(137, 123, 201);
        box-shadow: none;
        transform: translateY(7px);
    }  
  #add_button img {
  width: 25px; 
  height: 25px; 
  }
  #add_button:active {
        background-color: rgb(137, 123, 201);
        box-shadow: none;
        transform: translateY(7px);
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
        <a href="admin_manage_admin.php">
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
        <a href="admin_manage_occupancy.php" class="occupancy">
            <img src="./images/occupancy.svg" class="image_icon">
            <span>Occupancy</span>
        </a>
        <a href="admin_manage_update.php" class="update">
        <img src="./images/update.svg" class="image_icon">
        <span>Updates</span>
      </a>
        <!-- <a href="admin_manage_reports.php" class="reports">
            <img src="./images/reports.svg" class="image_icon">
            <span>Reports</span>
        </a>
        <button class="logout_btn" onclick="logout()">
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
            <p class="main_main_paragraph">Updates</p>

            <div>
              <button id="add_button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#myModal">
              <img class="edit_img" src="./images/add.svg">  
              Add Updates</button>
            </div>
            
        </div>


        <div class="modal fade" id="myModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1">
        <div class="modal-dialog">
        <div class="modal-content">
          
        <div class="modal-header">
            <h5 class="modal-title">Add Updates</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body">
                <form action="admin_manage_update.php" method="post">

                    <div class="row form-section">
                        <div class="col-md-12">
                            <label for="select_user">Select User</label>
                            <select class="form-select" id="select_user" name="select_user" required>
                                <option value="" disabled selected>Select user</option>
                                <option value="all">All</option>
                                <option value="staff">Staff</option>
                                <option value="resident">Resident</option>
                            </select>
                        </div>
                    </div>
                    <div class="row form-section">
                        <div class="col-md-12">
                            <label for="title">Title</label>
                            <input type="text" class="form-control" id="title" name="title" placeholder="Enter title" required>
                        </div>
                    </div>
                    <div class="row form-section">
                        <div class="col-md-12">
                            <label for="description">Description</label>
                            <textarea class="form-control" id="description" name="description" placeholder="Write a message" style="height: 200px;" required></textarea>
                        </div>  
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Send</button>
              </div>
            </div>
          </div>


        </div>
    </div>
</main>

<script>
    function togglePassword() {
        const passwordField = document.getElementById("password");
        const type = passwordField.getAttribute("type") === "password" ? "text" : "password";
        passwordField.setAttribute("type", type);
    }

    function deletes(staff_id) {
        const c = confirm("Are you sure you want to delete this staff account?");
        if (c) {
            window.location = "admin_delete_staff.php?staff_id=" + staff_id;
        }
    }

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

</body>
</html>