<?php
session_start();
include "connection.php";

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 2) {
    header('Location: ../a_user/user_login.php');
    exit;
}

$staffId = $_SESSION['user_id'];

// Fetch the evacuation center assigned to this staff
$stmt = $conn->prepare("
    SELECT ei.evac_id, ei.evac_name
    FROM evacuation_info ei
    WHERE ei.staff = ?
    LIMIT 1
");
$stmt->execute([$staffId]);
$myCenter = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$myCenter) {
    echo '<div class="alert alert-warning">
            You have not been assigned to any evacuation center yet.<br>
            Please contact your administrator.
          </div>';
    exit;
}

$evacId   = (int)$myCenter['evac_id'];
$evacName = $myCenter['evac_name'];

// Get admin info for header
$userId = (int)$_SESSION['user_id'];
$stmt = $conn->prepare(
    'SELECT up.user_first_name, up.user_last_name
    FROM users u
    JOIN user_profile up ON u.user_id = up.user_id
    WHERE u.user_id = ? AND u.user_type = 2
    LIMIT 1'
);
$stmt->execute([$userId]);
$staff = $stmt->fetch(PDO::FETCH_ASSOC);

$firstName = htmlspecialchars($staff['user_first_name'] ?? 'Staff', ENT_QUOTES);
$lastName  = htmlspecialchars($staff['user_last_name'] ?? '', ENT_QUOTES);

$sort = isset($_GET['sort']) ? $_GET['sort'] : 'name_asc';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

switch ($sort) {
    case 'id_desc':
        $order = 'ri.room_id DESC';
        break;
    case 'name_asc':
        $order = 'ri.room_name ASC';
        break;
    case 'name_desc':
        $order = 'ri.room_name DESC';
        break;
    case 'capacity_asc':
        $order = 'rc.room_capacity ASC';
        break;
    case 'capacity_desc':
        $order = 'rc.room_capacity DESC';
        break;
    case 'status_asc':
        $order = 'rs.room_status_label ASC';
        break;
    case 'status_desc':
        $order = 'rs.room_status_label DESC';
        break;
    default: // id_asc
        $order = 'ri.room_id ASC';
        break;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $roomName     = trim($_POST['room_name']);
    $roomCapacity = (int) $_POST['room_capacity'];
    $roomStatus   = 1; // Default to 'available', based on room_status table

    // Check current total room capacity for this evacuation center
    $stmt = $conn->prepare("SELECT SUM(rc.room_capacity) AS total_capacity
                            FROM room_info ri
                            LEFT JOIN room_capacity rc ON ri.room_id = rc.room_id
                            WHERE ri.evac_id = ?");
    $stmt->execute([$evacId]);
    $currentTotal = (int)$stmt->fetchColumn();

    // ✅ Corrected: Get max allowed capacity from evacuation_capacity
    $stmt = $conn->prepare("SELECT evac_capacity FROM evacuation_capacity WHERE evac_id = ?");
    $stmt->execute([$evacId]);
    $maxCapacity = (int)$stmt->fetchColumn();

    if (($currentTotal + $roomCapacity) > $maxCapacity) {
      echo "<script>
        alert('Cannot add room. Adding this room would exceed evacuation center\\'s max capacity of $maxCapacity.');
        window.location.href = 'staff_manage_evac.php';
      </script>";
    } else {
        try {
            $conn->beginTransaction();

            // Insert into room_info
            $query1 = $conn->prepare(
                "INSERT INTO room_info (evac_id, room_name, room_status, created_at) 
                 VALUES (:evac_id, :room_name, :room_status, NOW())"
            );
            $query1->bindParam(':evac_id',     $evacId);
            $query1->bindParam(':room_name',   $roomName);
            $query1->bindParam(':room_status', $roomStatus);
            $query1->execute();

            $room_id = $conn->lastInsertId();

            // Insert into room_capacity
            $query2 = $conn->prepare(
                "INSERT INTO room_capacity (room_id, room_capacity) 
                 VALUES (:room_id, :room_capacity)"
            );
            $query2->bindParam(':room_id',       $room_id);
            $query2->bindParam(':room_capacity', $roomCapacity);
            $query2->execute();

            $conn->commit();
            header("Location: staff_manage_evac.php");
            exit;
        } catch (Exception $e) {
            $conn->rollBack();
            echo "Error: " . $e->getMessage();
        }
    }
}

// Build WHERE
$params = [ ':evac_id' => $evacId ];
$where  = 'WHERE ri.evac_id = :evac_id';

if (!empty($_GET['search'])) {
    $where .= ' AND ri.room_name LIKE :q';
    $params[':q'] = '%'.$_GET['search'].'%';
}

$sql = "
  SELECT
    ri.room_id,
    ri.room_name,
    COALESCE(rc.room_capacity,0) AS maximum_capacity,
    rs.room_status_label,
    (SELECT COUNT(*) FROM evacuee_info ei WHERE ei.room_id = ri.room_id) AS current_evacuees
  FROM room_info ri
  LEFT JOIN room_capacity rc ON ri.room_id = rc.room_id
  LEFT JOIN room_status rs    ON ri.room_status = rs.room_status_id
  $where
  ORDER BY $order
";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.25/jspdf.plugin.autotable.min.js"></script>
    <!-- <link rel="stylesheet" href="./styles/style_admin_manage_users.css"> -->
    <title>Document</title>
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
  .manage_evac {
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

  table {
    width: 100%;
    border-collapse: collapse;
    overflow: hidden;
    border-radius: 12px;
    box-shadow: 0 0 15px rgba(47, 0, 255, 0.2);
  }

  thead {
    background-color: rgb(18, 29, 77); /* Gold */
    color: #fafafa;
  }

  th, td {
    padding: 10px 10px;
    text-align: left;
  }

  tbody tr:nth-child(even) {
    background-color:  rgb(255, 255, 255);
    color: #2E2E2E;
  }

  tbody tr:nth-child(odd) {
    background-color:  rgb(244, 244, 244); 
    color: #2E2E2E;
  }

  th {
    font-size: 16px;
    letter-spacing: 1px;
  }

  td {
    font-size: 15px;
  }

  #add_button {
      margin: 0 0 20px 0;
  }

  .table-wrapper {
    max-height: 550px; /* Scrolls vertically if content exceeds height */
    overflow: hidden;
    border-radius: 10px;
  }
  .action_div {
      display: flex;
      gap: 10px;
      justify-content: center;
      align-items: center;
  }
  .action {
      width: 150px;
  }
  .edit_img, .delete_img {
      width: 20px;
      height: 25px;
      margin: 0 6px;
  }
  
  label {
    font-size: 13px;
    font-weight: 500;
  }
  .modal-dialog {
    max-width: 600px;
  }
  .form-section {
    margin-bottom: 15px;
  }
  @media (max-width: 768px) {
    .modal-dialog {
      max-width: 95%;
    }
  }
  .input-wrapper {
    position: relative;
    width: 300px; 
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
    justify-content: space-between;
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
  width: auto; 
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
  width: 100px;
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); 
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); 
  transition: all 0.2s;
  gap: 1px; 
  }


  #add_button:hover {
  background-color: rgb(108, 96, 217); 
  box-shadow: 0 6px 8px rgba(0, 0, 0, 0.2); 
  transform: translateY(-4px); 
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

  .edit_btn {
  width: auto; 
  height: 40px; 
  background-color: rgb(94, 201, 119); 
  border: none; 
  color: black; 
  font-weight: 600; 
  font-size: 15px; 
  border-radius: 20px; 
  cursor: pointer; 
  display: flex; 
  align-items: center; 
  justify-content: center; 
  padding: 0 15px; 
  gap: 5px; 
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); 
  transition: all 0.3s ease-in-out; 
}

.edit_btn:hover {
  color: rgb(0, 0, 0);
  background-color: rgb(142, 214, 159); 
  box-shadow: 0 6px 8px rgba(0, 0, 0, 0.2); 
  transform: translateY(-2px); 
}

.edit_btn img {
  width: 20px; 
  height: 20px; 
}
.edit_btn:active {
        background-color: rgb(123, 201, 162);
        box-shadow: none;
        transform: translateY(7px);
    }  

  .delete_btn {
  width: auto; 
  height: 40px; 
  background-color: rgb(201, 94, 94); 
  border: none; 
  color: black; 
  font-weight: 600; 
  font-size: 15px; 
  border-radius: 20px; 
  cursor: pointer; 
  display: flex; 
  align-items: center; 
  justify-content: center; 
  padding: 0 15px; 
  gap: 5px; 
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); 
  transition: all 0.3s ease-in-out; 
  }
  .delete_btn:hover {
  background-color: rgb(214, 142, 142); 
  box-shadow: 0 6px 8px rgba(0, 0, 0, 0.2); 
  transform: translateY(-2px); 
  }
  .delete_btn img {
  width: 20px; 
  height: 20px; 
  }
  .search_bar {
    padding:8px; 
    width:300px; 
    border:1px solid #ccc; 
    border-radius:5px;
  }

  .add_search_div {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
  }
     .pagination {
  display: flex;
  justify-content: center;
  margin: 16px 0;
  flex-wrap: wrap;
  gap: 4px;
}

.pagination button {
  border: 1px solid #ccc;
  background: #fff;
  padding: 6px 10px;
  cursor: pointer;
  border-radius: 4px;
}

.pagination button.active {
  background: #007bff;
  color: #fff;
  border-color: #007bff;
}

.pagination button:disabled {
  opacity: 0.5;
  cursor: default;
}
#users_table td:not(:last-child),
#users_table th:not(:last-child) {
  border-right: 1px solid #e0e0e0;
}
#users_table th, #users_table td {
  border-bottom: 1px solid #e0e0e0;
}
#users_table th,
#users_table td {
  text-align: center;
  vertical-align: middle;
}
label {
  font-size: 18px;
  font-weight: 600;
}
 .download_btn {
  width: 100px; 
  height: 40px; 
  background-color: rgb(21, 102, 107); 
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
      .download_btn:hover {
  background-color: rgb(96, 207, 217); 
  box-shadow: 0 6px 8px rgba(235, 175, 175, 0.2); 
  transform: translateY(-4px); 
  color: white;
}
.download_btn:active {
        background-color: rgb(137, 123, 201);
        box-shadow: none;
        transform: translateY(7px);
    }  
  .download_btn img {
  width: 25px; 
  height: 25px; 
  margin-right: 5px;
  }
  .download_btn:active {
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
.filter-wrapper {
  position: relative;
  display: inline-block;
}

.filter-btn {
  padding: 8px 14px;
  background-color: #2d3748;
  color: white;
  border: none;
  border-radius: 6px;
  font-weight: bold;
  cursor: pointer;
}

.filter-panel {
  position: absolute;
  right: 0;
  top: 45px;
  width: 240px;
  background-color: #fff;
  box-shadow: 0 4px 16px rgba(0,0,0,0.2);
  border-radius: 10px;
  padding: 16px;
  display: none;
  z-index: 999;
}

.filter-title {
  font-size: 18px;
  font-weight: 600;
  margin-bottom: 12px;
  color: #2d3748;
}

.filter-section {
  margin-bottom: 14px;
}

.filter-toggle {
  background: none;
  border: none;
  font-size: 15px;
  font-weight: 600;
  color: #1a202c;
  cursor: pointer;
  display: flex;
  justify-content: space-between;
  width: 100%;
  padding: 5px 0;
}

.filter-options {
  margin-left: 10px;
  margin-top: 6px;
  display: none;
}

.filter-options label {
  display: block;
  font-size: 14px;
  margin-top: 4px;
  color: #4a5568;
}
.form-label, .form-check-label {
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
  </style>

<body>
<aside id="sidebar">
            <img src="../a_admin/images/menu.svg" class="hamburger_icon" id="hamburgerBtn">
    <div class="sidebar_top">
      <img class="logo_img" src="../a_admin/images/shelter_final.png">
      <p class="shelter_p">SHELTEREASE</p>
    </div>
    <div class="line"></div>

    <div style="display: flex; flex-direction: column; margin-top: 20px;">
      <a href="staff_manage_dashboard.php" class="dashboard">
        <img src="../a_admin/images/dashboard.svg" class="image_icon">
        <span>Dashboard</span>
      </a>
      <a href="staff_manage_evac.php" class="manage_evac">
        <img src="../a_admin/images/evacuation_final.svg" class="image_icon">
        <span>Manage Rooms</span>
      </a>
      <a href="staff_manage_users.php" class="manage_users">
        <img src="../a_admin/images/residents_white.svg" class="image_icon">
        <span>Manage Evacuees</span>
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
          <div style="font-size: 25px; margin-left: 30px; font-weight: 800;">
          <img src="./images/evacuation.svg">
            <?= htmlspecialchars($evacName) ?>
        </div>
  <div style="display: flex; align-items: center; justify-content: center;">
    <div class="user-dropdown-container" id="userDropdownContainer">
      <div class="user_info" onclick="toggleUserDropdown()" style="cursor: pointer; ">
        <img src="../a_admin/images/user_person.jpg" alt="User Image" style="width: 45px; height: 45px; border-radius: 100%;">
      </div>
      <div class="user-dropdown" id="userDropdown">
        <a href="a_admin_edit_info.php?user_id=<?= urlencode($userId) ?>" 
        class="edit-admin-btn"
        style="border-radius: 15px 15px 0 0;">
        Edit Info</a>
        <a href="staff_logout.php">Logout</a>
      </div>
    </div>
    <div class="user_text" style="display: flex; flex-direction: column; padding: 0 20px 0 0;">
      <span style="font-weight: 600;"><?= "$firstName $lastName" ?></span>
      <span style="font-size: 13px">Staff</span>
    </div>
  </div>
</header>

<div class="modal fade" id="editModalinfo" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
  <div class="modal-dialog" style="width: 500px;">
    <div class="modal-content">
      <!-- We'll replace the header/body/footer via AJAX -->
      <div class="modal-header">
        <h5 class="modal-title" id="editModalLabel">Edit Admin</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="editModalBody">
        <!-- content loaded here -->
        <div class="text-center py-4">Loading…</div>
      </div>
    </div>
  </div>
</div>

        
        <div class="main_main_container">
            <div>
              <p class="main_main_paragraph">Manage Rooms</p>
              </div>
              <div class="add_search_div">
              <div style="display: flex; gap: 10px;">
                <div>
                <button id="add_button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#myModal">
                <img class="edit_img" src="../a_admin/images/add.svg">  
                Add</button>
              </div>

              <button type="button"
                            class="download_btn"
                            data-table="#users_table">
                      <img class="download_img" src="../a_admin/images/download1.svg">
                      PDF
                  </button>
                </div>
            
              <!-- <div>
              <button class="btn btn-sm btn-primary edit_btn" onclick="exportToPDF()">
                Download
              </button>
              </div> -->

                <div>
                <!-- Filter Button -->
                <div class="filter-wrapper">
                  <img src="../a_admin/images/filter.svg" onclick="toggleFilter()" style="cursor: pointer;">

                  <form id="sortForm" method="get">
                    <div class="filter-panel" id="filterPanel">
                      <h3 class="filter-title">Filter By</h3>
<!-- 
                                        <div class="filter-section">
                    <button class="filter-toggle" type="button" onclick="toggleSub('currentEvacuees')">
                      Current Evacuees <span>▼</span>
                    </button>
                    <div class="filter-options" id="currentEvacuees">
                      <label>
                        <input type="radio" name="sort" value="evacuees_asc" onchange="submitForm()" <?= $sort === 'evacuees_asc' ? 'checked' : '' ?>> Low to High
                      </label>
                      <label>
                        <input type="radio" name="sort" value="evacuees_desc" onchange="submitForm()" <?= $sort === 'evacuees_desc' ? 'checked' : '' ?>> High to Low
                      </label>
                    </div>
                  </div> -->

                  <!-- Maximum Capacity Filter -->
                  <div class="filter-section">
                    <button class="filter-toggle" type="button" onclick="toggleSub('maxCapacity')">
                      Maximum Capacity <span>▼</span>
                    </button>
                    <div class="filter-options" id="maxCapacity">
                      <label>
                        <input type="radio" name="sort" value="capacity_asc" onchange="submitForm()" <?= $sort === 'capacity_asc' ? 'checked' : '' ?>> Low to High
                      </label>
                      <label>
                        <input type="radio" name="sort" value="capacity_desc" onchange="submitForm()" <?= $sort === 'capacity_desc' ? 'checked' : '' ?>> High to Low
                      </label>
                    </div>
                  </div>

                    </div>
                  </form>
                </div>


                <div style="margin-bottom:1rem; position: relative; display: inline-block; width: 300px;">
                  <input
                      class="search_bar"
                      type="text"
                      id="searchInput"
                      placeholder="Search by evacuation name"
                      value="<?= htmlspecialchars($search) ?>"
                      style="padding-left: 35px;"
                  />
                  <img src="../a_admin/images/search.svg" style="width: 20px; height: 20px; position: absolute; top: 50%; left: 10px; transform: translateY(-50%);">
                </div>
              </div>
            </div>



            <div class="table-wrapper">
                <table id="users_table">
                    <thead>
                        <tr>
                            <th>Room ID</th>
                            <th>Current Evacuees</th>
                            <th>Maximum Capacity</th>
                            <th class="action">Action</th>
                        </tr>
                    </thead>
                        <tbody>
                    <?php foreach ($rooms as $room): ?>
                      <tr>
                        <td><?= htmlspecialchars($room['room_id']) ?></td>
                        <td><?= htmlspecialchars($room['current_evacuees']) ?></td>
                        <td><?= htmlspecialchars($room['maximum_capacity']) ?></td>
                        <td>
                          <div class="action_div">
                            <button 
                              class="btn btn-sm btn-primary edit_btn" 
                              data-id="<?= htmlspecialchars($room['room_id']) ?>">
                              <img class="edit_img" src="../a_admin/images/edit.svg" alt="Edit">
                            </button>
                            <button 
                              class="btn btn-sm btn-danger delete_btn" 
                              type="button" 
                              onclick="deletes(<?= htmlspecialchars($room['room_id']) ?>)">
                              <img class="delete_img" src="../a_admin/images/delete.svg" alt="Delete">
                            </button>
                          </div>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
                <div id="pagination" class="pagination"></div>
            </div>
        </div>
    </main>

    <!-- MODALLLLLLLLL -->

<div class="modal fade" id="myModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">

        <!-- Header -->
        <div class="modal-header" style="background-color:rgb(18, 28, 77); color: white;">
          <h5 class="modal-title" style="font-weight: 600;" >Add Rooms</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" style="background-color: white;"></button>
        </div>

        <!-- Body -->
        <div class="modal-body">
          <form action="staff_manage_evac.php" method="post">

            <div class="row form-section">
              <label>Room Details</label>
              <div class="col-md-6">
                <label for="room_capacity" style="font-size: 15px; font-weight: 500; color:rgb(74, 74, 74);">Room Maximum Capacity</label>
                <input style="width: 350px;" type="number" class="form-control" id="room_capacity" name="room_capacity" placeholder="Enter the Maximum Room capacity" required>
              </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="modal-footer">
          <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-primary">Add</button>
        </div>
      </form>
      </div>
    </div>
  </div>

  <!-- Edit Staff Modal -->
<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <!-- AJAX content injected here -->
        </div>
    </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    const table     = document.getElementById('users_table').getElementsByTagName('tbody')[0];
    const rows      = Array.from(table.rows);
    const perPage   = 6;                // rows per page
    const pagination = document.getElementById('pagination');
    let currentPage = 1;
    const totalPages = Math.ceil(rows.length / perPage);

    function renderTablePage(page) {
      // clamp
      if (page < 1) page = 1;
      if (page > totalPages) page = totalPages;
      currentPage = page;

      // hide all rows, then show only the slice for this page
      rows.forEach((r, i) => {
        r.style.display = (i >= (page-1)*perPage && i < page*perPage)
                        ? '' 
                        : 'none';
      });

      renderPaginationControls();
    }

    function renderPaginationControls() {
      pagination.innerHTML = '';

      // Previous button
      const prev = document.createElement('button');
      prev.textContent = '« Prev';
      prev.disabled = currentPage === 1;
      prev.onclick = () => renderTablePage(currentPage - 1);
      pagination.appendChild(prev);

      // Page number buttons
      for (let i = 1; i <= totalPages; i++) {
        const btn = document.createElement('button');
        btn.textContent = i;
        if (i === currentPage) btn.classList.add('active');
        btn.onclick = () => renderTablePage(i);
        pagination.appendChild(btn);
      }

      // Next button
      const next = document.createElement('button');
      next.textContent = 'Next »';
      next.disabled = currentPage === totalPages;
      next.onclick = () => renderTablePage(currentPage + 1);
      pagination.appendChild(next);
    }

    // kick it off
    renderTablePage(1);
  });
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

function toggleFilter() {
  const panel = document.getElementById('filterPanel');
  panel.style.display = panel.style.display === 'block' ? 'none' : 'block';
}

function toggleSub(id) {
  const el = document.getElementById(id);
  el.style.display = el.style.display === 'block' ? 'none' : 'block';
}

function submitForm() {
  document.getElementById('sortForm').submit();
}

</script>

</body>

<script>
  function togglePassword() {
    const passwordField = document.getElementById("password");
    const type = passwordField.getAttribute("type") === "password" ? "text" : "password";
    passwordField.setAttribute("type", type);
  }


  function deletes(room_id) {
        const c = confirm("Are you sure you want to delete this room?");
        if (c) {
            window.location = "staff_delete_evac.php?room_id=" + room_id;
        }
    }

    
    $(function () {
        // Load edit form into modal
        $(document).on('click', '.edit_btn', function () {
            var userId = $(this).data('id');
            $.get('admin_edit_users.php', { user_id: userId }, function (html) {
                $('#editModal .modal-content').html(html);
                var modal = new bootstrap.Modal(document.getElementById('editModal'));
                modal.show();
            });
        });

        // Handle form submission
        $(document).on('submit', '#editForm', function (e) {
            e.preventDefault();
            var $form = $(this);
            $.post('admin_update_users.php', $form.serialize(), function (resp) {
                if (resp.success) {
                    $('#editModal').modal('hide');
                    location.reload();
                } else {
                    alert('Error: ' + resp.error);
                }
            }, 'json');
        });
    });
    
    const hamburgerBtn = document.getElementById('hamburgerBtn');
    const sidebar = document.getElementById('sidebar');
    const main = document.getElementById('mainContent');

    hamburgerBtn.addEventListener('click', () => {
      sidebar.classList.toggle('collapsed');
      main.classList.toggle('collapsed');
    });

    const input = document.getElementById('searchInput');
    const tbody = document.querySelector('#users_table tbody');

    let timeout = null;
    input.addEventListener('input', () => {
      clearTimeout(timeout);
      timeout = setTimeout(() => {
        const q = encodeURIComponent(input.value.trim());
        fetch('staff_search_evac.php?search=' + q)
          .then(res => res.text())
          .then(html => { tbody.innerHTML = html })
          .catch(err => console.error('Search error:', err));
      }, 300);
    });

    function logout() {
        window.location.href = "../a_user/user_login.php";
    }

    //DOWNLOAD PDFFFFFF
    document.addEventListener('DOMContentLoaded', () => {
    const downloadButtons = document.querySelectorAll('.download_btn');

    downloadButtons.forEach(button => {
        button.addEventListener('click', () => {
            const tableSelector = button.getAttribute('data-table');
            if (!tableSelector) {
                alert('Invalid configuration for download button.');
                return;
            }

            // Clone the table so we can safely modify it
            const table = document.querySelector(tableSelector);
            if (!table) {
                alert('Table not found.');
                return;
            }
            const tableClone = table.cloneNode(true);

            // Remove the "Action" column (header and cells)
            const actionIndex = Array.from(tableClone.querySelectorAll('th')).findIndex(th => th.classList.contains('action'));
            if (actionIndex !== -1) {
                // Remove header
                tableClone.querySelectorAll('th')[actionIndex].remove();
                // Remove cells in each row
                tableClone.querySelectorAll('tr').forEach(row => {
                    const cells = row.querySelectorAll('td, th');
                    if (cells[actionIndex]) cells[actionIndex].remove();
                });
            }

            // Generate the PDF
            const { jsPDF } = window.jspdf;
            const docPDF = new jsPDF();

            docPDF.setFontSize(16);
            docPDF.setFont('helvetica', 'bold');
            docPDF.text('ShelterEase Evacuation Centers Report', 14, 20);

            docPDF.autoTable({
                html: tableClone,
                startY: 30,
                theme: 'striped',
                styles: {
                    font: 'helvetica',
                    fontSize: 7,
                    cellPadding: 2,
                    textColor: [33, 33, 33],
                    lineColor: [200, 200, 200],
                    lineWidth: 0.3,
                },
                headStyles: {
                    fillColor: [63, 81, 181],
                    textColor: 255,
                    fontStyle: 'bold',
                    halign: 'center', // Center header text
                },
                bodyStyles: {
                    halign: 'center', // Center body text
                },
                alternateRowStyles: {
                    fillColor: [245, 245, 245],
                },
                margin: { top: 20, left: 14, right: 14, bottom: 20 },
            });

            docPDF.save('users_report.pdf');
        });
    });
});

 // Using jQuery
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
      $.post('admin_update_admin.php', $form.serialize(), function(resp) {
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
