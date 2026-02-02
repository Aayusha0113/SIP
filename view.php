<?php
session_start(); // Start session

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "telecom_db";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (!isset($_GET['id'])) {
    die("No application selected.");
}

$id = $_GET['id'];
$stmt = $conn->prepare("SELECT * FROM applications WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Application not found.");
}

$row = $result->fetch_assoc();

// --- LOG ADMIN VIEW ---
if (isset($_SESSION['admin_logged_in'])) {
    // Get admin ID
    $adminQuery = $conn->prepare("SELECT id FROM users WHERE username=?");
    $adminQuery->bind_param("s", $_SESSION['admin_username']);
    $adminQuery->execute();
    $res = $adminQuery->get_result();
    if ($res->num_rows > 0) {
        $adminRow = $res->fetch_assoc();
        $adminId = $adminRow['id'];

        // Insert activity log
        $stmtLog = $conn->prepare("INSERT INTO user_activities (user_id, activity, activity_time) VALUES (?, ?, NOW())");
        $activity_desc = "Viewed application ID $id - " . $row['customer_name'];
        $stmtLog->bind_param("is", $adminId, $activity_desc);
        $stmtLog->execute();
        $stmtLog->close();
    }
}
// --- END LOGGING ---
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>View Application - <?php echo htmlspecialchars($row['customer_name']); ?></title>
<style>
    body { font-family: Arial, sans-serif; background: #f4f7f9; padding: 20px; color: #333; }
    h2 { color: #0b4063ff; margin-bottom: 20px; }
    .section { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.1); margin-bottom: 20px; }
    .section h3 { border-bottom: 1px solid #0b4063ff; padding-bottom: 5px; margin-bottom: 15px; color: #0b4063ff; }
    .field { margin-bottom: 10px; }
    .field label { font-weight: bold; display: inline-block; width: 200px; }
    .field span { display: inline-block; }
    a { text-decoration: none; color: #fff; background: #0b4063ff; padding: 8px 15px; border-radius: 5px; }
    a:hover { background: #0b4063ff; }
</style>
</head>
<body>

<h2>Application Details - <?php echo htmlspecialchars($row['customer_name']); ?></h2>

<div class="section">
    <h3>Customer Information</h3>
    <div class="field"><label>Customer Name:</label> <span><?php echo htmlspecialchars($row['customer_name']); ?></span></div>
    <div class="field"><label>Customer Type:</label> <span><?php echo htmlspecialchars($row['customer_type']); ?></span></div>
    <div class="field"><label>Proprietor / Director:</label> <span><?php echo htmlspecialchars($row['name_of_proprietor']); ?></span></div>
    <div class="field"><label>Company Reg. No:</label> <span><?php echo htmlspecialchars($row['company_reg_no']); ?></span></div>
    <div class="field"><label>Registration Date:</label> <span><?php echo htmlspecialchars($row['reg_date']); ?></span></div>
    <div class="field"><label>PAN / VAT No:</label> <span><?php echo htmlspecialchars($row['pan_no']); ?></span></div>
</div>

<div class="section">
    <h3>Address</h3>
    <div class="field"><label>Permanent Address:</label> <span><?php echo htmlspecialchars($row['province_perm'].', '.$row['district_perm'].', '.$row['municipality_perm'].', Ward '.$row['ward_perm'].', '.$row['tole_perm']); ?></span></div>
    <div class="field"><label>Installation Address:</label> <span><?php echo htmlspecialchars($row['province_install'].', '.$row['district_install'].', '.$row['municipality_install'].', Ward '.$row['ward_install'].', '.$row['tole_install']); ?></span></div>
</div>

<div class="section">
    <h3>Contact Details</h3>
    <div class="field"><label>Landline:</label> <span><?php echo htmlspecialchars($row['landline']); ?></span></div>
    <div class="field"><label>Mobile:</label> <span><?php echo htmlspecialchars($row['mobile']); ?></span></div>
    <div class="field"><label>Email:</label> <span><?php echo htmlspecialchars($row['email']); ?></span></div>
    <div class="field"><label>Website:</label> <span><?php echo htmlspecialchars($row['website']); ?></span></div>
</div>

<div class="section">
    <h3>Business Info</h3>
    <div class="field"><label>SIP Type:</label> <span><?php echo htmlspecialchars($row['sip_type']); ?></span></div>
    <div class="field"><label>No. of Sessions:</label> <span><?php echo htmlspecialchars($row['sessions']); ?></span></div>
    <div class="field"><label>No. of DN/DID:</label> <span><?php echo htmlspecialchars($row['did']); ?></span></div>
    <div class="field"><label>Objectives:</label> <span><?php echo htmlspecialchars($row['objectives']); ?></span></div>
    <div class="field"><label>Purpose:</label> <span><?php echo htmlspecialchars($row['purpose']); ?></span></div>
</div>

<div class="section">
    <h3>Authorization</h3>
    <div class="field"><label>Authorized Signature:</label> <span><?php echo htmlspecialchars($row['authorized_signature']); ?></span></div>
    <div class="field"><label>Signature Name:</label> <span><?php echo htmlspecialchars($row['signature_name']); ?></span></div>
    <div class="field"><label>Position:</label> <span><?php echo htmlspecialchars($row['position']); ?></span></div>
    <div class="field"><label>Signature Date:</label> <span><?php echo htmlspecialchars($row['signature_date']); ?></span></div>
    <div class="field"><label>Seal:</label> <span><?php echo htmlspecialchars($row['seal']); ?></span></div>
</div>

<a href="admin.php">Back to Admin Page</a>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
