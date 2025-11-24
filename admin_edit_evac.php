<?php
include 'connection.php';

if (!isset($_GET['evac_id']) || !is_numeric($_GET['evac_id'])) {
    exit('Invalid request.');
}
$id = (int)$_GET['evac_id'];

$stmt = $conn->prepare("
    SELECT
        ei.evac_id,
        ei.evac_name,
        ei.evac_photo,
        ea.evac_barangay,
        ea.evac_city,
        ea.evac_province,
        ea.evac_latitude,
        ea.evac_longitude,
        cap.evac_capacity,
        COALESCE(u.user_id, 'Not Assigned') AS staff_id,
        COALESCE(
            CONCAT(up.user_last_name, ', ', up.user_first_name, ' ', up.user_middle_name),
            'Not Assigned'
        ) AS staff_name
    FROM evacuation_info ei
    INNER JOIN evacuation_address ea ON ei.evac_id = ea.evac_id
    INNER JOIN evacuation_capacity cap ON ei.evac_id = cap.evac_id
    LEFT JOIN users u ON u.user_id = ei.staff AND u.user_type = 2
    LEFT JOIN user_profile up ON u.user_id = up.user_id
    WHERE ei.evac_id = ?
    LIMIT 1
");
$stmt->execute([$id]);
$evac = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$evac) {
    exit('Evacuation center not found.');
}

?>

<div class="modal-header" style="background-color:rgb(18, 28, 77); color: white;">
  <h5 class="modal-title">Edit Evacuation Center</h5>
  <button type="button" class="btn-close" data-bs-dismiss="modal" style="background-color: white;"></button>
</div>

<!-- Body -->
 <form id="editForm" action="admin_update_evac.php" method="post" enctype="multipart/form-data">
<div class="modal-body">
    <input type="hidden" name="evac_id" value="<?php echo htmlspecialchars($evac['evac_id']); ?>">

    <!-- Name Fields -->
    <div class="row form-section">
      <label>Evacuation Center Details</label>
      <div class="col-md-6">
        <label for="evac_name" style="font-size: 15px; font-weight: 500; color:rgb(74, 74, 74);">Evacuation Name</label>
        <input type="text" class="form-control" id="evac_name" name="evac_name" placeholder="Enter evacuation name" required value="<?php echo htmlspecialchars($evac['evac_name']); ?>">
      </div>
      <div class="col-md-6">
        <label for="staff_id" style="font-size: 15px; font-weight: 500; color:rgb(74, 74, 74);">Managed by</label>
        <input type="number" class="form-control" id="staff_id" name="staff_id" placeholder="Enter managing staff ID" value="<?php echo ($evac['staff_id'] !== 'Not Assigned') ? htmlspecialchars($evac['staff_id']) : ''; ?>">
        <small><?php echo ($evac['staff_name'] !== 'Not Assigned') ? htmlspecialchars($evac['staff_name']) : 'Not Assigned'; ?></small>
      </div>
    </div>

    <div class="row form-section">
      <div class="col-md-12">
        <label for="evac_capacity" style="font-size: 15px; font-weight: 500; color:rgb(74, 74, 74);">Evacuation Capacity</label>
        <input type="number" class="form-control" name="evac_capacity" id="evac_capacity" placeholder="Enter maximum capacity" required 
        value="<?php echo htmlspecialchars($evac['evac_capacity']); ?>">
      </div>
    </div>

    <div class="row form-section">
      <label>Geographic Coordinates</label>
      <div class="col-md-6">
        <label for="latitude" style="font-size: 15px; font-weight: 500; color:rgb(74, 74, 74);">Evacuation Latitude</label>
        <input type="number" step="any" class="form-control" id="latitude" name="evac_latitude" placeholder="Enter latitude" required value="<?php echo htmlspecialchars($evac['evac_latitude']); ?>">
      </div>
      <div class="col-md-6">
        <label for="longitude" style="font-size: 15px; font-weight: 500; color:rgb(74, 74, 74);">Evacuation Longitude</label>
        <input type="number" step="any" class="form-control" id="longitude" name="evac_longitude" placeholder="Enter longitude" required value="<?php echo htmlspecialchars($evac['evac_longitude']); ?>">
      </div>
    </div>

    <div class="row form-section">
      <label>Evacuation Address</label>
      <div class="col-md-4">
        <label for="barangay" style="font-size: 15px; font-weight: 500; color:rgb(74, 74, 74);">Barangay</label>
        <input type="text" class="form-control" id="barangay" name="evac_barangay" placeholder="Enter barangay" required value="<?php echo htmlspecialchars($evac['evac_barangay']); ?>">
      </div>
      <div class="col-md-4">
        <label for="city" style="font-size: 15px; font-weight: 500; color:rgb(74, 74, 74);">City</label>
        <input type="text" class="form-control" id="city" name="evac_city" placeholder="Enter city" required value="<?php echo htmlspecialchars($evac['evac_city']); ?>">
      </div>
      <div class="col-md-4">
        <label for="province" style="font-size: 15px; font-weight: 500; color:rgb(74, 74, 74);">Province</label>
        <input type="text" class="form-control" id="province" name="evac_province" placeholder="Enter province" required value="<?php echo htmlspecialchars($evac['evac_province']); ?>">
      </div>
    </div>
</div>

<div class="modal-footer">
  <button type="submit" class="btn btn-primary">Save Changes</button>
  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
</div>
</form>
