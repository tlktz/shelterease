<?php
session_start();
include 'connection.php';

// Use session user_id for editing own info
if (!isset($_SESSION['user_id'])) {
    exit('Unauthorized request.');
}

$id = (int)$_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT 
        user_profile.user_id,
        user_profile.user_first_name,
        user_profile.user_middle_name,
        user_profile.user_last_name,
        user_profile.user_gender,
        user_profile.user_age,
        user_profile.user_birthdate,
        user_profile.user_contact,
        user_address.user_barangay,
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
    exit('Admin not found.');
}
?>

<h2>Edit Profile</h2>
<form action="update_user_info.php" method="POST">
    <input type="hidden" name="user_id" value="<?= htmlspecialchars($admin['user_id']); ?>">

    <label>First Name</label>
    <input type="text" name="user_first_name" value="<?= htmlspecialchars($admin['user_first_name']); ?>" required><br>

    <label>Middle Name</label>
    <input type="text" name="user_middle_name" value="<?= htmlspecialchars($admin['user_middle_name']); ?>"><br>

    <label>Last Name</label>
    <input type="text" name="user_last_name" value="<?= htmlspecialchars($admin['user_last_name']); ?>" required><br>

    <label>Gender</label>
    <input type="text" name="user_gender" value="<?= htmlspecialchars($admin['user_gender']); ?>"><br>

    <label>Age</label>
    <input type="number" name="user_age" value="<?= htmlspecialchars($admin['user_age']); ?>"><br>

    <label>Birthdate</label>
    <input type="date" name="user_birthdate" value="<?= htmlspecialchars($admin['user_birthdate']); ?>"><br>

    <label>Contact</label>
    <input type="text" name="user_contact" value="<?= htmlspecialchars($admin['user_contact']); ?>"><br>

    <label>Barangay</label>
    <input type="text" name="user_barangay" value="<?= htmlspecialchars($admin['user_barangay']); ?>"><br>

    <label>City</label>
    <input type="text" name="user_city" value="<?= htmlspecialchars($admin['user_city']); ?>"><br>

    <label>Province</label>
    <input type="text" name="user_province" value="<?= htmlspecialchars($admin['user_province']); ?>"><br>

    <button type="submit">Update Info</button>
</form>
