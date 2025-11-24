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
?>

<!DOCTYPE html>
<html lang="en">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.25/jspdf.plugin.autotable.min.js"></script>
    
    <!-- <link rel="stylesheet" href="./styles/style_admin_occupancy.css"> -->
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
      background: rgb(18, 29, 77);
      box-sizing: border-box;
  }
  aside {
    display: flex;
    flex-direction: column;
      position: fixed;
      width: 280px;
      height: 97vh;      
      background: linear-gradient(to bottom,  rgb(58, 89, 135),  rgb(2, 17, 36));
      color: white;
      padding: 20px 5px 20px 8px;
      box-sizing: border-box;
      margin: 10px;
      border-radius: 15px;
      /* box-shadow: 0px 0px 20px rgba(49, 49, 49, 0.84); */
      box-shadow: 0 8px 20px rgba(0,0,0,0.3);
      box-sizing: border-box;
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
  .reports {
      background-color: rgb(95, 102, 156);
      transition: all 0.3s ease-in-out;
      font-weight: 600;
      border-radius: 20px;
  }

  main {
      margin-left: 300px;
      height: 96vh;
      padding: 10px 20px 0 10px;
      transition: all 0.3s ease-in-out;
  }
  main.collapsed {
    margin-left: 100px;
  }
  header {
      width: 100%;
      height: 60px;
      background-color: white;
      border-radius: 50px;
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
    margin-right: auto;
    margin-left: 20px;
    width: 30px;
    cursor: pointer;
    transition: background 0.3s;
  }

  .hamburger_icon:hover {
    background-color: rgb(215, 215, 215);
    border-radius: 8px;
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
    height: 87vh; 
    width: 100%; 
    border-radius: 20px; 
    box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.1);
    padding: 10px 30px 10px 30px; 
    box-sizing: border-box;
  }

  .main_main_paragraph {
    color: black;
    font-size: 40px;
    font-weight: 700;
    margin: 10px 0 50px 0;
  }

  .grid_container {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 20px;
      padding: 20px;
      /* margin: 0 5%; */
      box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
      background-color: #f9f9f9;
      align-items: center;
      justify-items: center;
      justify-content: center;
    }
    .grid_item_1,
    .grid_item_2,
    .grid_item_3,
    .grid_item_4 {
      background-color: rgb(56, 87, 133);
      padding: 20px;
      width: 100%;
      height: 150px;
      text-align: center;
      border-radius: 10px;
      transition: all 0.9s;
    }

    /* .grid_item_1:hover,
    .grid_item_2:hover,
    .grid_item_3:hover,
    .grid_item_4:hover {
      background-color: #ddd;
      cursor: pointer;
      transition: background-color 0.3s;
    } */

    .pdf_btn {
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

    .pdf_btn:hover {
      color: rgb(0, 0, 0);
      background-color: rgb(142, 214, 159); 
      box-shadow: 0 6px 8px rgba(0, 0, 0, 0.2); 
      transform: translateY(-2px); 
    }

    .pdf_btn img {
      width: 20px; 
      height: 20px; 
    }
    .pdf_btn:active {
      background-color: rgb(123, 201, 162);
      box-shadow: none;
      transform: translateY(7px);
    }  

    .download_btn {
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
    .download_btn:hover {
      background-color: rgb(214, 142, 142); 
      box-shadow: 0 6px 8px rgba(0, 0, 0, 0.2); 
      transform: translateY(-2px); 
    }
    .download_btn img {
      width: 20px; 
      height: 20px; 
    }
    .download_btn:active {
      background-color: rgb(123, 201, 162);
      box-shadow: none;
      transform: translateY(7px);
    }  
    .action_div_reports {
      display: flex;
      align-items: center;
      justify-content: center;
      margin-top: 20px;
      gap: 10px;
    }
    .grid_container {
    max-height: 450px; /* Scrolls vertically if content exceeds height */
    overflow-y: auto;
    overflow-x: hidden; /* Disable horizontal scroll */
    border-radius: 10px;
  }
  .grid_container p {
    font-size: 20px;
    font-weight: 600;
    color: white;
    margin-bottom: 48px;
  }

  </style>

<body>
<aside id="sidebar">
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
        <img src="./images/admin.svg" class="image_icon">
        <span>Manage Admin</span>
      </a>
      <a href="admin_manage_staff.php" class="manage_staff">
        <img src="./images/staff.svg" class="image_icon">
        <span>Manage Staff</span>
      </a>
      <a href="admin_manage_users.php" class="manage_users">
        <img src="./images/residents.svg" class="image_icon">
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
      <a href="admin_manage_reports.php" class="reports">
        <img src="./images/reports.svg" class="image_icon">
        <span>Reports</span>
      </a>
      <button class="logout_btn" onclick="logout()">
        <img src="./images/logout.svg" style="width: 20px; height: 20px; margin-right: 5px;">
        <span>LOGOUT</span>
      </button>
    </div>
  </aside>


    <main id="mainContent">
        <header class="main_header">
          <img src="./images/hamburger1.svg" class="hamburger_icon" id="hamburgerBtn">
          <img src="./images/user1.png" style="width: 45px; height: 45px; border-radius: 100%; margin: 10px;">
          <div style="display: flex; flex-direction: column; padding: 0 20px 0 0;">
            <span style="font-weight: 600;" ><?= "$firstName $lastName" ?></span>
            <span style="font-size: 13px">Admin</span>
          </div>
        </header>

        
        <div class="main_main_container">
            <div>
              <p class="main_main_paragraph">Reports</p>
            </div>

            <div class="grid_container">
              <div class="grid_item_1">
              <p>Evacuations</p>
              <div class="action_div_reports">
                                    <button class="btn btn-sm btn-primary pdf_btn">
                                      <img class="pdf_img" src="./images/pdf.svg">
                                      View PDF
                                    </button>
                                    <button type="button"
                                              class="download_btn"
                                              data-url="admin_manage_evac.php"
                                              data-table="#evac_table">
                                        <img class="download_img" src="./images/download.svg">
                                        Download PDF
                                    </button>
                                </div>
                          </div>

              <div class="grid_item_2">
                <p>Admins</p>
                <div class="action_div_reports">
                                    <button class="btn btn-sm btn-primary pdf_btn">
                                      <img class="pdf_img" src="./images/pdf.svg">
                                      View PDF
                                    </button>
                                    <button type="button"
                                              class="download_btn"
                                              data-url="admin_manage_admin.php"
                                              data-table="#admin_table">
                                        <img class="download_img" src="./images/download.svg">
                                        Download PDF
                                    </button>
                                </div>
                              </div>

              <div class="grid_item_3">
                <p>Staffs</p>
                <div class="action_div_reports">
                                    <button class="btn btn-sm btn-primary pdf_btn">
                                      <img class="pdf_img" src="./images/pdf.svg">
                                      View PDF
                                    </button>
                                       <button type="button"
                                              class="download_btn"
                                              data-url="admin_manage_staff.php"
                                              data-table="#staff_table">
                                        <img class="download_img" src="./images/download.svg">
                                        Download PDF
                                    </button>
                                </div>
                              </div>
              <div class="grid_item_4">
              <p>Users</p>
                <div class="action_div_reports">
                                    <button class="btn btn-sm btn-primary pdf_btn">
                                      <img class="pdf_img" src="./images/pdf.svg">
                                      View PDF
                                    </button>
                                    <button type="button"
                                              class="download_btn"
                                              data-url="admin_manage_users.php"
                                              data-table="#staff_table">
                                        <img class="download_img" src="./images/download.svg">
                                        Download PDF
                                    </button>
                                </div>
                              </div>
              <div class="grid_item_4">
                <p>Occupancy</p>
                <div class="action_div_reports">
                                    <button class="btn btn-sm btn-primary pdf_btn">
                                      <img class="pdf_img" src="./images/pdf.svg">
                                      View PDF
                                    </button>
                                    <button type="button"
                                              class="download_btn"
                                              data-url="admin_manage_occupancyphp"
                                              data-table="#staff_table">
                                        <img class="download_img" src="./images/download.svg">
                                        Download PDF
                                    </button>
                                </div>
                              </div>
            </div>

        </div>

    </main>
</body>
<script>    
    const hamburgerBtn = document.getElementById('hamburgerBtn');
    const sidebar = document.getElementById('sidebar');
    const main = document.getElementById('mainContent');

    hamburgerBtn.addEventListener('click', () => {
      sidebar.classList.toggle('collapsed');
      main.classList.toggle('collapsed');
    });


    // DOWNLOAD PDFFFFFFFF
    document.addEventListener('DOMContentLoaded', () => {
    const downloadButtons = document.querySelectorAll('.download_btn');

    downloadButtons.forEach(button => {
        button.addEventListener('click', async () => {
            const url = button.getAttribute('data-url'); // Get the URL from the button
            const tableSelector = button.getAttribute('data-table'); // Get the table selector

            if (!url || !tableSelector) {
                alert('Invalid configuration for download button.');
                return;
            }

            try {
                // Fetch the table content from the specified URL
                const response = await fetch(url);
                const html = await response.text();

                // Parse the HTML and extract the table
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const table = doc.querySelector(tableSelector);

                if (!table) {
                    alert('Table not found in the specified URL.');
                    return;
                }

                // Remove the "Action" column from the table
                const actionHeader = table.querySelector('th.action');
                const actionCells = table.querySelectorAll('td.action');

                if (actionHeader) actionHeader.remove(); // Remove the "Action" header
                actionCells.forEach(cell => cell.remove()); // Remove all "Action" cells

                // Generate the PDF
                const { jsPDF } = window.jspdf;
                const docPDF = new jsPDF();

                docPDF.setFontSize(16);
                docPDF.setFont('helvetica', 'bold');
                docPDF.text('ShelterEase Staff Report', 14, 20);

                docPDF.autoTable({
                    html: table,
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
                        halign: 'center',
                    },
                    alternateRowStyles: {
                        fillColor: [245, 245, 245],
                    },
                    margin: { top: 20, left: 14, right: 14, bottom: 20 },
                });

                // Save the PDF
                docPDF.save('staff_report.pdf');
            } catch (error) {
                console.error('Error fetching table or generating PDF:', error);
                alert('An error occurred while generating the PDF.');
            }
        });
    });
});

    function logout() {
        window.location.href = "../a_user/user_login.php";
    }
</script>
</html>
