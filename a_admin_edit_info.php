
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
        user_address.user_province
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
<div class="modal-header" style="background: #151e4b; color: #fff; border-top-left-radius: 1rem; border-top-right-radius: 1rem;">
  <h5 class="modal-title">Edit Admin #<?= htmlspecialchars($admin['user_id'] ?? '') ?></h5>
  <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<form id="editForm" action="admin_update_admin.php" method="post">
  <div class="modal-body px-4 py-4" style="background: #fff; border-bottom-left-radius: 1rem; border-bottom-right-radius: 1rem;">
    <input type="hidden" name="admin_id" value="<?= htmlspecialchars($admin['user_id'] ?? '') ?>">

    <!-- Personal Information -->
    <div class="mb-4">
      <h6 class="fw-bold mb-3 text-primary">Personal Information</h6>
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Last Name</label>
          <input type="text" name="admin_last_name" class="form-control" value="<?= htmlspecialchars($admin['user_last_name'] ?? '') ?>" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">First Name</label>
          <input type="text" name="admin_first_name" class="form-control" value="<?= htmlspecialchars($admin['user_first_name'] ?? '') ?>" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Middle Name</label>
          <input type="text" name="admin_middle_name" class="form-control" value="<?= htmlspecialchars($admin['user_middle_name'] ?? '') ?>">
        </div>
      </div>
      <div class="row g-3 mt-2 align-items-end">
        <div class="col-md-4">
          <label class="form-label d-block">Gender</label>
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="admin_gender" id="genderMale" value="Male" <?= (isset($admin['user_gender']) && $admin['user_gender'] === 'Male') ? 'checked' : '' ?> required>
            <label class="form-check-label" for="genderMale">Male</label>
          </div>
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="admin_gender" id="genderFemale" value="Female" <?= (isset($admin['user_gender']) && $admin['user_gender'] === 'Female') ? 'checked' : '' ?> required>
            <label class="form-check-label" for="genderFemale">Female</label>
          </div>
        </div>
        <div class="col-md-4">
          <label class="form-label">Age</label>
          <input type="number" name="admin_age" class="form-control" value="<?= htmlspecialchars($admin['user_age'] ?? '') ?>" readonly>
        </div>
        <div class="col-md-4">
          <label class="form-label">Birthdate</label>
          <input type="date" name="admin_birthdate" class="form-control" value="<?= htmlspecialchars($admin['user_birthdate'] ?? '') ?>" required>
        </div>
      </div>
    </div>

    <hr class="my-4">

    <!-- Address -->
    <div class="mb-4">
      <h6 class="fw-bold mb-3 text-primary">Address</h6>
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Barangay</label>
          <input type="text" name="admin_barangay" class="form-control" value="<?= htmlspecialchars($admin['user_barangay'] ?? '') ?>" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">City</label>
          <input type="text" name="admin_city" class="form-control" value="<?= htmlspecialchars($admin['user_city'] ?? '') ?>" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Province</label>
          <input type="text" name="admin_province" class="form-control" value="<?= htmlspecialchars($admin['user_province'] ?? '') ?>" required>
        </div>
      </div>
    </div>

    <hr class="my-4">

    <!-- Contact Details -->
    <div>
      <h6 class="fw-bold mb-3 text-primary">Contact Details</h6>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Contact Number</label>
          <input type="text" name="admin_contact" class="form-control" value="<?= htmlspecialchars($admin['user_contact'] ?? '') ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Email</label>
          <input type="email" name="admin_email" class="form-control" value="<?= htmlspecialchars($admin['user_email'] ?? '') ?>" required>
        </div>
      </div>
    </div>
  </div>
  <div class="modal-footer bg-white" style="border-bottom-left-radius: 1rem; border-bottom-right-radius: 1rem;">
    <button type="submit" class="btn btn-primary px-4">Save Changes</button>
    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Cancel</button>
  </div>
</form>