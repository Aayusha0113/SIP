<?php
// admin.php

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "telecom_db";

// Database connection
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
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
    body { font-family: Arial, sans-serif; background: #f4f6f8; margin:0; color: #08386dff; }
    header { background-color: #ffffff; padding: 10px 0; text-align: center; display:flex; flex-direction: column; align-items:center;}
    header img { width: 80px; height:auto; display:block; margin:0; border:none; }
    header h2 { color:#003366; margin:8px 0 0 0; font-weight:600; font-size:20px; }

    main { padding: 20px 30px; max-width: 1200px; margin: auto; }
    table { width:100%; border-collapse: collapse; background: #fff; border-radius: 8px; overflow: hidden; box-shadow:0 4px 12px rgba(0,0,0,0.05); font-size:14px; }
    th, td { padding:12px 15px; text-align:center; border-bottom:1px solid #dee2e6; }
    th { background-color:#003366; color:#fff; font-weight:600; }
    tr:nth-child(even) { background: #f8f9fa; }
    tr:hover td { background: #e6f0fa; }

    .action-btn {
        padding: 6px 12px;
        border-radius:5px;
        font-size:13px;
        font-weight:600;
        margin:2px;
        border:1px solid #08386dff;
        cursor:pointer;
        transition:0.2s;
        background-color: #ebe05fdd; /* NTC yellow */
        color: #08386dff;
        text-decoration: none;
    }
    .action-btn:hover { background-color: #e6d94cdd; }

    /* Floating Go Back Button */
    .floating-btn {
        position: fixed;
        bottom: 20px;
        right: 20px;
        z-index: 9999;
        padding: 12px 18px;
        border-radius: 10px;
        background-color: #010f1cff;
        color: #fff;
        font-weight: 600;
        text-decoration: none;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        transition: 0.2s;
    }
    .floating-btn:hover {
        background-color: #030f18ff;
        color: #fff;
    }
</style>
<!-- Optional: Font Awesome for arrow icon -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<header>
    <img src="logo.jpg" alt="Nepal Telecom Logo">
    <h2>Nepal Telecom Client Applications</h2>
</header>

<main>
<table>
    <tr>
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
        <td><?php echo $row['id']; ?></td>
        <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
        <td><?php echo htmlspecialchars($row['sip_type']); ?></td>
        <td><?php echo $row['sessions']; ?></td>
        <td><?php echo $row['did']; ?></td>
        <td><?php echo ucfirst($row['status']); ?></td>
        <td>
            <!-- Keep only View / Estimate / Letter buttons -->
            <a class="action-btn" href="view.php?id=<?php echo $row['id']; ?>">View</a>
            <a class="action-btn" href="estimate.php?id=<?php echo $row['id']; ?>">Estimate</a>
            <a class="action-btn" href="letter.php?id=<?php echo $row['id']; ?>">Letter</a>
        </td>
    </tr>
    <?php } ?>
</table>
</main>

<!-- Floating Go Back Button -->
<a href="#" class="floating-btn" onclick="history.back(); return false;">
    <i class="fa fa-arrow-left me-2"></i> Go Back
</a>

</body>
</html>

<?php $conn->close(); ?>
