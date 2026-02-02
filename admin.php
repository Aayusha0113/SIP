<?php
session_start(); // start session

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "telecom_db";

// Database connection
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// --- LOG ADMIN USER ID ---
$adminId = null;
if (isset($_SESSION['admin_logged_in'])) {
    $adminQuery = $conn->prepare("SELECT id FROM users WHERE username=?");
    $adminQuery->bind_param("s", $_SESSION['admin_username']);
    $adminQuery->execute();
    $res = $adminQuery->get_result();
    if ($res->num_rows > 0) {
        $adminRow = $res->fetch_assoc();
        $adminId = $adminRow['id'];

        // Log opening the admin page
        $stmt = $conn->prepare("INSERT INTO user_activities (user_id, activity, activity_time) VALUES (?, ?, NOW())");
        $activity_desc = "Opened Admin Applications Dashboard";
        $stmt->bind_param("is", $adminId, $activity_desc);
        $stmt->execute();
        $stmt->close();
    }
}
// --- END LOGGING ---

// Handle status update
if (isset($_POST['update_status'])) {
    $id = $_POST['id'];
    $new_status = $_POST['status'];
    $stmt = $conn->prepare("UPDATE applications SET status=? WHERE id=?");
    $stmt->bind_param("si", $new_status, $id);
    $stmt->execute();
    $stmt->close();

    // Log status update
    if ($adminId) {
        $stmt = $conn->prepare("INSERT INTO user_activities (user_id, activity, activity_time) VALUES (?, ?, NOW())");
        $activity_desc = "Updated status of application ID $id to $new_status";
        $stmt->bind_param("is", $adminId, $activity_desc);
        $stmt->execute();
        $stmt->close();
    }
}

// Handle delete selected
if (isset($_POST['delete_selected'])) {
    if (!empty($_POST['selected'])) {
        $ids = $_POST['selected'];
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $types = str_repeat('i', count($ids));
        $stmt = $conn->prepare("DELETE FROM applications WHERE id IN ($placeholders)");
        $stmt->bind_param($types, ...$ids);
        $stmt->execute();
        $stmt->close();

        // Log deletion
        if ($adminId) {
            $stmt = $conn->prepare("INSERT INTO user_activities (user_id, activity, activity_time) VALUES (?, ?, NOW())");
            $activity_desc = "Deleted applications with IDs: " . implode(', ', $ids);
            $stmt->bind_param("is", $adminId, $activity_desc);
            $stmt->execute();
            $stmt->close();
        }
    }
}

// Fetch all applications
$result = $conn->query("SELECT * FROM applications ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Nepal Telecom Client Applications</title>
<style>
/* Styles same as before */
body { font-family: Arial, sans-serif; background: #f4f6f8; margin:0; color: #08386dff; }
header { background-color: #ffffff; padding: 10px 0; text-align: center; display:flex; flex-direction: column; align-items:center;}
header img { width: 80px; height:auto; display:block; margin:0; border:none; }
header h2 { color:#003366; margin:8px 0 0 0; font-weight:600; font-size:20px; }
main { padding: 20px 30px; max-width: 1200px; margin: auto; }
table { width:120%; border-collapse: collapse; background: #fff; border-radius: 8px; overflow: hidden; box-shadow:0 4px 12px rgba(0,0,0,0.05); font-size:14px; }
th, td { padding:12px 15px; text-align:center; border-bottom:1px solid #dee2e6; }
th { background-color:#003366; color:#fff; font-weight:600; }
tr:nth-child(even) { background: #f8f9fa; }
tr:hover td { background: #e6f0fa; }
select { padding:5px 8px; border-radius:5px; border:1px solid #ced4da; color:#003366; font-weight:500; }
button, .action-btn {
    padding: 6px 12px;
    border-radius:5px;
    font-size:13px;
    font-weight:600;
    margin:2px;
    border:1px solid #08386dff;
    cursor:pointer;
    transition:0.2s;
    background-color: #ebe05fdd;
    color: #08386dff;
}
button:hover, .action-btn:hover { background-color: #ebe05fdd; }
.floating-btn {
    position: fixed;
    bottom: 20px;
    right: 20px;
    z-index: 9999;
    padding: 12px 18px;
    border-radius: 10px;
    background-color: #1a1b1cff;
    color: #fff;
    font-weight: 600;
    text-decoration: none;
    box-shadow: 0 4px 12px rgba(51, 49, 49, 0.15);
    transition: 0.2s;
}
.floating-btn:hover { background-color: #252627ff; color: #fff; }
</style>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<header>
    <img src="logo.jpg" alt="Nepal Telecom Logo">
    <h2>Nepal Telecom Client Applications</h2>
</header>

<main>
<form method="POST">
    <table>
        <tr>
            <th>Select</th>
            <th>ID</th>
            <th>Customer Name</th>
            <th>Type</th>
            <th>Sessions</th>
            <th>DN/DID</th>
            <th>Status</th>
            <th>Action</th>
        </tr>

        <?php while($row = $result->fetch_assoc()) { ?>
        <tr>
            <td><input type="checkbox" name="selected[]" value="<?php echo $row['id']; ?>"></td>
            <td><?php echo $row['id']; ?></td>
            <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
            <td><?php echo htmlspecialchars($row['sip_type']); ?></td>
            <td><?php echo $row['sessions']; ?></td>
            <td><?php echo $row['did']; ?></td>
            <td><?php echo ucfirst($row['status']); ?></td>
            <td>
                <form method="POST" style="margin:0; display:inline;">
                    <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                    <select name="status">
                        <option value="pending" <?php if($row['status']=='pending') echo 'selected'; ?>>Pending</option>
                        <option value="approved" <?php if($row['status']=='approved') echo 'selected'; ?>>Approved</option>
                        <option value="rejected" <?php if($row['status']=='rejected') echo 'selected'; ?>>Rejected</option>
                    </select>
                    <button type="submit" name="update_status">Update</button>
                </form>
                <a class="action-btn" href="view.php?id=<?php echo $row['id']; ?>">View</a>
                <a class="action-btn" href="estimate.php?id=<?php echo $row['id']; ?>">Estimate</a>
                <a class="action-btn" href="letter.php?id=<?php echo $row['id']; ?>">Letter</a>
            </td>
        </tr>
        <?php } ?>
    </table>
    <br>
    <button type="submit" name="delete_selected" onclick="return confirm('Are you sure you want to delete selected applications?');">Delete</button>
</form>
</main>

<!-- Floating Go Back Button -->
<a href="javascript:void(0);" onclick="history.back();" class="floating-btn">
    <i class="fa fa-arrow-left me-2"></i> Go Back
</a>

</body>
</html>

<?php $conn->close(); ?>
