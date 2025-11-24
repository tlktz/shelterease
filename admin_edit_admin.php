
<?php
include 'connection.php';

// Validate and fetch the admin ID
if (!isset($_GET['user_id']) || !is_numeric($_GET['user_id'])) {
    exit('Invalid request');
}

$id = (int)$_GET['user_id'];
$stmt = $conn->prepare("
    SELECT 
        user_profile.user_id,
        user_profile.user_first_name,
        user_profile.user_middle_name,
        user_profile.user_last_name,
        user_profile.user_gender,
        TIMESTAMPDIFF(YEAR, user_profile.user_birthdate, CURDATE()) AS user_age,
        user_profile.user_birthdate,
        user_profile.user_contact,
        user_address.user_barangay,
        user_profile.user_email,
        user_address.user_city,
        user_address.user_province,
        users.user_status
    FROM user_profile
    INNER JOIN user_address ON user_profile.user_id = user_address.user_id
    INNER JOIN users ON user_profile.user_id = users.user_id
    WHERE users.user_id = ? AND users.user_type = 1
");
$stmt->execute([$id]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$admin) {
    exit('Staff not found');
}

?>


<div class="modal-header" style="background-color:rgb(18, 28, 77); color: white;">
  <h5 class="modal-title">Edit Admin #<?= htmlspecialchars($admin['user_id'] ?? '') ?></h5>
  <button type="button" class="btn-close" data-bs-dismiss="modal" style="background-color: white;"></button>
</div>

<form id="editForm" action="admin_update_admin.php" method="post">
  <div class="modal-body">
    <input type="hidden" name="admin_id" value="<?= htmlspecialchars($admin['user_id'] ?? '') ?>">

    <div class="row form-section">
            <label>Personal Information</label>
    <div class="col-md-4">
      <label class="form-label" style="font-size: 15px; font-weight: 500; color:rgb(74, 74, 74);">Last Name</label>
      <input type="text" name="admin_last_name" class="form-control"
        value="<?= htmlspecialchars($admin['user_last_name'] ?? '') ?>" required>
    </div>

    <div class="col-md-4">
      <label class="form-label" style="font-size: 15px; font-weight: 500; color:rgb(74, 74, 74);">First Name</label>
      <input type="text" name="admin_first_name" class="form-control"
        value="<?= htmlspecialchars($admin['user_first_name'] ?? '') ?>" required>
    </div>

    <div class="col-md-4">
      <label class="form-label" style="font-size: 15px; font-weight: 500; color:rgb(74, 74, 74);">Middle Name</label>
      <input type="text" name="admin_middle_name" class="form-control"
        value="<?= htmlspecialchars($admin['user_middle_name'] ?? '') ?>">
    </div>
    </div>

        <div class="row form-section">
    <div class="col-md-4">
        <label class="form-label d-block" style="font-size: 15px; font-weight: 500; color:rgb(74, 74, 74);">Gender</label>
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="admin_gender" id="genderMale" value="Male" 
            <?= (isset($admin['user_gender']) && $admin['user_gender'] === 'Male') ? 'checked' : '' ?>>
            <label class="form-check-label" for="genderMale" style="font-size: 15px; font-weight: 500; color:rgb(74, 74, 74);">Male</label>
          </div>

          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="admin_gender" id="genderFemale" value="Female" 
            <?= (isset($admin['user_gender']) && $admin['user_gender'] === 'Female') ? 'checked' : '' ?>>
            <label class="form-check-label" for="genderFemale" style="font-size: 15px; font-weight: 500; color:rgb(74, 74, 74);">Female</label>
          </div>
          </div>

          <div class="col-md-4">
        <label class="form-label" style="font-size: 15px; font-weight: 500; color:rgb(74, 74, 74);">Age</label>
        <input type="number" name="admin_age" class="form-control"
          value="<?= htmlspecialchars($admin['user_age'] ?? '') ?>" readonly>
      </div>

          <div class="col-md-4">
      <label class="form-label" style="font-size: 15px; font-weight: 500; color:rgb(74, 74, 74);">Birthdate</label>
      <input type="date" name="admin_birthdate" class="form-control"
        value="<?= htmlspecialchars($admin['user_birthdate'] ?? '') ?>">
    </div>
    </div>

    <div class="row form-section">
      <label>Address</label>
    <div class="col-md-4">
      <label class="form-label" style="font-size: 15px; font-weight: 500; color:rgb(74, 74, 74);">Barangay</label>
      <input type="text" name="admin_barangay" class="form-control"
        value="<?= htmlspecialchars($admin['user_barangay'] ?? '') ?>">
    </div>

      <div class="col-md-4">
        <label class="form-label" style="font-size: 15px; font-weight: 500; color:rgb(74, 74, 74);">City</label>
        <input type="text" name="admin_city" class="form-control"
          value="<?= htmlspecialchars($admin['user_city'] ?? '') ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label" style="font-size: 15px; font-weight: 500; color:rgb(74, 74, 74);">Province</label>
        <input type="text" name="admin_province" class="form-control"
          value="<?= htmlspecialchars($admin['user_province'] ?? '') ?>">
      </div>
    </div>

    


    <div class="row form-section">
      <label>Contact Details</label>
    <div class="col-md-6">
      <label class="form-label" style="font-size: 15px; font-weight: 500; color:rgb(74, 74, 74);">Contact Number</label>
      <input type="text" name="admin_contact" class="form-control"
        value="<?= htmlspecialchars($admin['user_contact'] ?? '') ?>">
    </div>

    <div class="col-md-6">
      <label class="form-label" style="font-size: 15px; font-weight: 500; color:rgb(74, 74, 74);">Email</label>
      <input type="text" name="admin_email" class="form-control"
        value="<?= htmlspecialchars($admin['user_email'] ?? '') ?>">
    </div>

    </div>

    <div class="row mb-3">
    <div class="col-md-6">
        <label for="user_status" class="form-label">Account Status:</label>
        <select name="user_status" id="user_status" class="form-select" required>
            <option value="1" <?= ($admin['user_status'] == 1) ? 'selected' : '' ?>>Active</option>
            <option value="2" <?= ($admin['user_status'] == 2) ? 'selected' : '' ?>>Deactivated</option>
        </select>
    </div>
</div>

  </div>

  <div class="modal-footer">
    <button type="submit" class="btn btn-primary">Save Changes</button>
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
  </div>