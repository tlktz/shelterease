<?php
include 'connection.php'; // Add your DB connection

$city = isset($_GET['city']) ? trim($_GET['city']) : '';
$staff = isset($_GET['staff']) ? trim($_GET['staff']) : '';
$sortOrder = isset($_GET['sort']) && strtolower($_GET['sort']) === 'desc' ? 'DESC' : 'ASC';

$sql = "
  SELECT ei.evac_id, ei.evac_name,
         ea.evac_barangay, ea.evac_city, ea.evac_province, ea.evac_latitude, ea.evac_longitude,
         cap.evac_capacity,
         COALESCE(CONCAT(up.user_last_name, ', ', up.user_first_name), 'Not Assigned') AS staff_name
  FROM evacuation_info ei
  INNER JOIN evacuation_address ea ON ei.evac_id = ea.evac_id
  INNER JOIN evacuation_capacity cap ON ei.evac_id = cap.evac_id
  LEFT JOIN users u ON u.user_id = ei.staff
  LEFT JOIN user_profile up ON u.user_id = up.user_id
  WHERE 1=1
";

if ($city !== '') {
  $sql .= " AND ea.evac_city = :city";
}
if ($staff !== '') {
  $sql .= " AND u.user_id = :staff";
}

$sql .= " ORDER BY ei.evac_name $sortOrder";

$stmt = $conn->prepare($sql);

if ($city !== '') {
  $stmt->bindValue(':city', $city);
}
if ($staff !== '') {
  $stmt->bindValue(':staff', $staff);
}

$stmt->execute();
$evacs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Filter Form -->
<form method="GET" style="margin-bottom: 16px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
  <label for="city">City:</label>
  <select name="city" id="city">
    <option value="">All</option>
    <option value="City A" <?= $city === 'City A' ? 'selected' : '' ?>>City A</option>
    <option value="City B" <?= $city === 'City B' ? 'selected' : '' ?>>City B</option>
  </select>

  <label for="staff">Staff:</label>
  <select name="staff" id="staff">
    <option value="">All</option>
    <option value="1" <?= $staff === '1' ? 'selected' : '' ?>>John Doe</option>
    <option value="2" <?= $staff === '2' ? 'selected' : '' ?>>Jane Smith</option>
  </select>

  <label for="sort">Sort by Name:</label>
  <select name="sort" id="sort">
    <option value="asc" <?= isset($_GET['sort']) && $_GET['sort'] === 'asc' ? 'selected' : '' ?>>A-Z</option>
    <option value="desc" <?= isset($_GET['sort']) && $_GET['sort'] === 'desc' ? 'selected' : '' ?>>Z-A</option>
  </select>

  <button type="submit" class="btn btn-primary">Apply Filter</button>
</form>

<!-- Table Wrapper -->
<div class="table-wrapper">
  <table id="evac_table">
    <thead>
      <tr>
        <th>Evacuation Name</th>
        <th>Address</th>
        <th style="display: none;">Latitude</th>
        <th style="display: none;">Longitude</th>
        <th>Managed By</th>
        <th>Maximum Capacity</th>
        <th class="action">Action</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($evacs as $evac): ?>
      <tr>
        <td><?php echo htmlspecialchars($evac['evac_name']); ?></td>
        <td><?= htmlspecialchars($evac['evac_barangay'] . ', ' . $evac['evac_city'] . ', ' . $evac['evac_province']) ?></td>
        <td style="display: none;"><?php echo htmlspecialchars($evac['evac_latitude']); ?></td>
        <td style="display: none;"><?php echo htmlspecialchars($evac['evac_longitude']); ?></td>
        <td><?php echo htmlspecialchars($evac['staff_name']); ?></td>
        <td><?php echo htmlspecialchars($evac['evac_capacity']); ?></td>
        <td>
          <div class="action_div">
            <button class="btn btn-sm btn-primary edit_btn" data-id="<?= $evac['evac_id'] ?>">
              <img class="edit_img" src="./images/edit.svg">
            </button>
            <button class="delete_btn" type="button" onclick="deletes(<?= htmlspecialchars($evac['evac_id']) ?>)">
              <img class="delete_img" src="./images/delete.svg">
            </button>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <div id="pagination" class="pagination"></div>
</div>
