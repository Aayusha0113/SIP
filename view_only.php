<?php
session_start(); // start session

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "telecom_db";

// Connect to database
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// --- LOG USER ACTIVITY ---
$userId = null;
if (isset($_SESSION['user_logged_in'])) {
    $userIdQuery = $conn->prepare("SELECT id FROM users WHERE username=?");
    $userIdQuery->bind_param("s", $_SESSION['user_username']);
    $userIdQuery->execute();
    $res = $userIdQuery->get_result();
    if ($res->num_rows > 0) {
        $userRow = $res->fetch_assoc();
        $userId = $userRow['id'];

        // Log opening this dashboard
        $stmt = $conn->prepare("INSERT INTO user_activities (user_id, activity, activity_time) VALUES (?, ?, NOW())");
        $activity_desc = "Opened VIEW SIP Documents Dashboard";
        $stmt->bind_param("is", $userId, $activity_desc);
        $stmt->execute();
        $stmt->close();
    }
}
// --- END LOGGING ---

// Fetch totals safely
$result = $conn->query("SELECT COUNT(DISTINCT company_name) AS total FROM dashboard_companies");
$row = $result->fetch_assoc();
$totalCompanies = $row['total'];

$result = $conn->query("SELECT COUNT(DISTINCT sip_number) AS total FROM dashboard_companies");
$row = $result->fetch_assoc();
$totalSIPs = $row['total'];

$result = $conn->query("SELECT COUNT(*) AS total FROM dashboard_companies");
$row = $result->fetch_assoc();
$totalFiles = $row['total'];

// Fetch all companies ordered by numeric SIP number
$docs = $conn->query("SELECT * FROM dashboard_companies ORDER BY CAST(SUBSTRING(sip_number, 4) AS UNSIGNED) ASC");

// Fetch all companies for filter dropdown
$companies = $conn->query("SELECT DISTINCT company_name FROM dashboard_companies ORDER BY company_name ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>VIEW SIP Docs</title>
<style>
body { font-family: Arial, sans-serif; background: #f4f6f8; margin:0; color: #08386dff; }
header { background-color: #ffffff; padding: 10px 0; text-align: center; display:flex; flex-direction:column; align-items:center; }
header img { width: 80px; height:auto; }
header h2 { color: #003366; margin:8px 0 0 0; font-weight:600; font-size:20px; }
main { padding:20px 30px; max-width:1200px; margin:auto; }
.stats { display:flex; justify-content:center; gap:20px; margin-bottom:20px; flex-wrap:wrap; }
.stat-box { color:white; padding:15px 20px; border-radius:8px; width:160px; text-align:center; font-weight:bold; }
.stat-box.blue { background: #003366; }
.filter { margin-bottom:15px; display:flex; flex-wrap:wrap; gap:10px; align-items:center; }
select, input[type="text"] { padding:5px 8px; border-radius:5px; border:1px solid #ced4da; color:#003366; font-weight:500; }
table { width:100%; border-collapse:collapse; background:#fff; border-radius:8px; overflow:hidden; box-shadow:0 4px 12px rgba(0,0,0,0.05); font-size:14px; }
th, td { padding:12px 15px; text-align:center; border-bottom:1px solid #dee2e6; }
th { background-color:#003366; color:#fff; font-weight:600; }
tr:nth-child(even) { background:#f8f9fa; }
tr:hover td { background:#e6f0fa; }
a.preview-btn { padding:4px 10px; border-radius:4px; font-weight:bold; text-decoration:none; background:#17a2b8; color:white; }
a.preview-btn:hover { background:#138496; }

/* Floating Button CSS */
.floating-btn {
    position: fixed;
    bottom: 20px;
    right: 20px;
    background-color: #08386dff;
    color: #fff;
    padding: 10px 16px;
    border-radius: 50px;
    font-weight: bold;
    text-decoration: none;
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    transition: 0.3s;
    z-index: 1000;
}
.floating-btn:hover {
    background-color: #00509dff;
}
</style>
</head>
<body>

<header>
    <img src="logo.jpg" alt="NTC Logo">
    <h2>NTC SIP Documents Dashboard</h2>
</header>

<main>

    <div class="stats">
        <div class="stat-box blue"><?= $totalCompanies ?><br>Total Companies</div>
        <div class="stat-box blue"><?= $totalSIPs ?><br>Total SIP Numbers</div>
        <div class="stat-box blue"><?= $totalFiles ?><br>Total Files</div>
    </div>

    <div class="filter">
        <label for="companyFilter">Filter by Company:</label>
        <select id="companyFilter" onchange="filterCompany()">
            <option value="">-- All Companies --</option>
            <?php while ($c = $companies->fetch_assoc()) { ?>
                <option value="<?= htmlspecialchars($c['company_name']) ?>">
                    <?= htmlspecialchars($c['company_name']) ?>
                </option>
            <?php } ?>
        </select>

        <label for="searchOption">Search by:</label>
        <select id="searchOption">
            <option value="file">File.No</option>
            <option value="sip">SIP Number</option>
            <option value="dn">D.N</option>
            <option value="company">Company Name</option>
        </select>

        <input type="text" id="searchInput" onkeyup="searchTable()" placeholder="Type to search..." style="min-width:180px;">
    </div>

    <table id="docsTable">
        <thead>
            <tr>
                <th>File.No</th>
                <th>SIP Number</th>
                <th>D.N</th>
                <th>Company Name</th>
                <th>View</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $docs->fetch_assoc()) { ?>
                <tr>
                    <td><?= htmlspecialchars($row['file_no'] ?? '') ?></td>
                    <td><?= htmlspecialchars($row['sip_number']) ?></td>
                    <td><?= htmlspecialchars($row['DN'] ?? '') ?></td>
                    <td><?= htmlspecialchars($row['company_name']) ?></td>
                    <td>
                        <a class="preview-btn" href="view_dashboard.php?sip=<?= urlencode($row['sip_number']) ?>&user_id=<?= $userId ?>">View</a>
                    </td>
                </tr>
            <?php } ?>
        </tbody>
    </table>

    <script>
    function filterCompany() {
        const filter = document.getElementById('companyFilter').value.toLowerCase();
        const rows = document.querySelectorAll('#docsTable tbody tr');
        rows.forEach(row => {
            row.style.display = row.cells[3].textContent.toLowerCase().includes(filter) ? '' : 'none';
        });
    }

    function searchTable() {
        const input = document.getElementById('searchInput').value.toLowerCase();
        const option = document.getElementById('searchOption').value;
        const rows = document.querySelectorAll('#docsTable tbody tr');

        rows.forEach(row => {
            let text = '';
            if (option === 'file') text = row.cells[0].textContent.toLowerCase();
            else if (option === 'sip') text = row.cells[1].textContent.toLowerCase();
            else if (option === 'dn') text = row.cells[2].textContent.toLowerCase();
            else if (option === 'company') text = row.cells[3].textContent.toLowerCase();

            row.style.display = text.includes(input) ? '' : 'none';
        });
    }
    </script>

</main>

<!-- Floating Go Back Button -->
<a href="javascript:void(0);" onclick="history.back();" class="floating-btn">
    <i class="fa fa-arrow-left me-2"></i> Go Back
</a>

</body>
</html>

<?php $conn->close(); ?>
