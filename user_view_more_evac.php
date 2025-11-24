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

  $firstName = htmlspecialchars($resident['user_first_name'] ?? 'User', ENT_QUOTES);
  $lastName  = htmlspecialchars($resident['user_last_name']  ?? '', ENT_QUOTES);


  $search = trim($_GET['search'] ?? '');
  // fetch all evac points
$sql = "
  SELECT 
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
";

$params = [];
if ($search !== '') {
    $sql .= " WHERE ei.evac_name LIKE :search OR ea.evac_barangay LIKE :search OR ea.evac_city LIKE :search OR ea.evac_province LIKE :search";
    $params[':search'] = '%' . $search . '%';
}

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$locations = $stmt->fetchAll(PDO::FETCH_ASSOC);
shuffle($locations);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Pangasinan Evacuation Centers</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
    <link
    href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap"
    rel="stylesheet"
  />
  <style>
    body {
      font-family: 'Inter', sans-serif;
box-sizing: border-box;
    }
  .pagination {
  width: 200px;
  display: flex;
  justify-content: center;
  margin: 16px 0;
  flex-wrap: wrap;
  gap: 4px;
  display: flex;
  align-items: center;
  justify-self: center;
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
 .grid_container {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 20px;
      padding: 20px;
      box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
      background-color: #f9f9f9;
      overflow-y: auto;
      height: auto;
      width: 1177px;
      border-radius: 10px;
      align-items: center;
      justify-self: center;
      align-self: center;
      overflow: hidden;
    }
    .grid_item {
      display: flex;
      flex-direction: column; /* Stack children vertically */
      justify-content: space-between; /* Push content to top and bottom */
      background-color: #eee;
      padding: 20px;
      width: 239px;
      height: 324px;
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
        cursor: pointer;
        text-align: center;
        margin-right: 20px;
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
    .search_bar {
      padding: 8px;
      width: 500px;
      border: 1px solid #ccc;
      border-radius: 5px;
      height: 30px;
    }
    /* Modal Styles */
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
.close-btn {
  position: absolute;
  top: 18px; right: 30px;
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

<a href="user_dashboard.php" 
   style="position: absolute; top: 20px; left: 20px; background-color: #007bff; color: white; padding: 12px 20px; text-decoration: none; border-radius: 10px; font-weight: 600; font-size: 16px; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 10px rgba(0, 123, 255, 0.3); transition: background-color 0.3s;">
   <span style="font-size: 18px;">←</span> Back to Dashboard
</a>

  <h1 style="text-align: center;">Pangasinan Evacuation Centers</h1>

  <!-- Filter Bar -->
    <div style="margin-bottom:3rem; display: flex; width: 100%; justify-content: center;">
        <div style="position: relative; width: 500px; max-width: 100%;">
            <input
                class="search_bar"
                type="text"
                id="searchInput"
                placeholder="Search by evacuation name or address..."
                value="<?= htmlspecialchars($search ?? '') ?>"
                style="padding-left: 35px; width: 100%;"
            />
            <img src="../a_admin/images/search.svg" style="width: 20px; height: 20px; position: absolute; top: 50%; left: 10px; transform: translateY(-50%);">
        </div>
    </div>

  <!-- Grid of All Items -->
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

  <!-- Pagination Controls -->
  <div id="pagination" class="pagination"></div>

  <div id="evacModal" class="modal" style="display:none;">
  <div class="modal-content">
    <span class="close-btn" id="closeModal">&times;</span>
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

<script>
document.addEventListener('DOMContentLoaded', () => {
  const gridItems = Array.from(document.querySelectorAll('.grid_container .grid_item'));
  const perPage = 8; // Number of grid items per page
  const pagination = document.getElementById('pagination');
  let currentPage = 1;
  let filteredItems = gridItems.slice();

  function renderGridPage(page) {
    const totalPages = Math.ceil(filteredItems.length / perPage) || 1;
    if (page < 1) page = 1;
    if (page > totalPages) page = totalPages;
    currentPage = page;

    // Hide all items, then show only the filtered slice for this page
    gridItems.forEach(item => item.style.display = 'none');
    filteredItems.slice((page - 1) * perPage, page * perPage)
      .forEach(item => item.style.display = '');

    renderPaginationControls(totalPages);
  }

  function renderPaginationControls(totalPages) {
    pagination.innerHTML = '';

    // Previous button
    const prev = document.createElement('button');
    prev.textContent = '« Prev';
    prev.disabled = currentPage === 1;
    prev.onclick = () => renderGridPage(currentPage - 1);
    pagination.appendChild(prev);

    // Page number buttons
    for (let i = 1; i <= totalPages; i++) {
      const btn = document.createElement('button');
      btn.textContent = i;
      if (i === currentPage) btn.classList.add('active');
      btn.onclick = () => renderGridPage(i);
      pagination.appendChild(btn);
    }

    // Next button
    const next = document.createElement('button');
    next.textContent = 'Next »';
    next.disabled = currentPage === totalPages;
    next.onclick = () => renderGridPage(currentPage + 1);
    pagination.appendChild(next);
  }

  // Live search for grid items
  const input = document.getElementById('searchInput');
  input.addEventListener('input', () => {
    const q = input.value.trim().toLowerCase();
    filteredItems = gridItems.filter(item => {
      return item.textContent.toLowerCase().includes(q);
    });
    currentPage = 1;
    renderGridPage(currentPage);
  });

  // Initial render
  renderGridPage(1);
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function() {
  // Modal elements
  const modal = document.getElementById('evacModal');
  const closeModal = document.getElementById('closeModal');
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
</html>
