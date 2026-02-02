<?php
// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "telecom_db";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Helper function to normalize SIP number (remove SIP prefix for comparison)
function normalizeSipForLookup($sip) {
    $sip = trim($sip ?? '');
    if ($sip === '') return '';
    // Remove "SIP" prefix (case insensitive) and spaces
    $sip = preg_replace('/^sip\s*/i', '', $sip);
    return str_replace(' ', '', $sip);
}

// Get SIP number from URL
if (!isset($_GET['sip'])) die("No SIP selected.");
$sip = $_GET['sip'];

// Normalize SIP number for lookup (remove SIP prefix and spaces)
$sipNormalized = normalizeSipForLookup($sip);

// Fetch company details - match by numeric part only (handles both "SIP500" and "500")
// Remove "SIP" prefix (case insensitive) and spaces for comparison
$stmt = $conn->prepare("SELECT * FROM dashboard_companies WHERE 
    REPLACE(
        CASE 
            WHEN UPPER(LEFT(sip_number, 3)) = 'SIP' THEN SUBSTRING(sip_number, 4)
            ELSE sip_number
        END,
        ' ', ''
    ) = ?");
$stmt->bind_param("s", $sipNormalized);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows == 0) die("Application not found.");
$row = $result->fetch_assoc();

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Details - <?= htmlspecialchars($row['company_name'] ?? '') ?></title>
<style>
body { font-family: Arial, sans-serif; background: #eef2f6; margin:0; padding:30px; }
.container { max-width:1000px; margin:auto; background:#fff; padding:25px 35px; border-radius:10px; box-shadow:0 3px 10px rgba(0,0,0,0.1); }
h2 { text-align:center; color:#0a3d62; margin-bottom:25px; border-bottom:2px solid #0a3d62; padding-bottom:5px; }
.section { margin-bottom:20px; }
.section h3 { background:#0a3d62; color:#fff; padding:6px 10px; border-radius:5px; margin:0 0 10px 0; font-size:16px; }
.field-grid { display:grid; grid-template-columns:1fr 1fr; gap:6px 20px; }
.field { display:flex; gap:5px; align-items:center; margin-bottom:8px; }
.field label { font-weight:bold; width:180px; color:#222; }
.field span { flex:1; color:#333; }
.button-bar { text-align:center; margin-top:25px; }
.button-bar a { text-decoration:none; color:white; background:#0a3d62; padding:10px 18px; border-radius:5px; margin:0 8px; cursor:pointer; }
.button-bar a:hover { background:#062c49; }
</style>
</head>
<body>
<div class="container">

<h2>Details - <?= htmlspecialchars($row['company_name'] ?? '') ?></h2>

<!-- SIP & Customer Info -->
<div class="section">
<h3>SIP & Customer Information</h3>
<div class="field-grid">
<div class="field"><label>SIP Type:</label><span><?= htmlspecialchars($row['sip_type'] ?? '') ?></span></div>
<div class="field"><label>Company Name:</label><span><?= htmlspecialchars($row['company_name'] ?? '') ?></span></div>
<div class="field"><label>Customer Type:</label><span><?= htmlspecialchars($row['customer_type'] ?? '') ?></span></div>
<div class="field"><label>Proprietor / Director:</label><span><?= htmlspecialchars($row['proprietor_name'] ?? '') ?></span></div>
</div>
</div>

<!-- Contact & Business Info -->
<div class="section">
<h3>Contact & Business Info</h3>
<div class="field-grid">
<div class="field"><label>Landline:</label><span><?= htmlspecialchars($row['landline'] ?? '') ?></span></div>
<div class="field"><label>Mobile:</label><span><?= htmlspecialchars($row['mobile'] ?? '') ?></span></div>
<div class="field"><label>Email:</label><span><?= htmlspecialchars($row['email'] ?? '') ?></span></div>
<div class="field"><label>Website:</label><span><?= htmlspecialchars($row['website'] ?? '') ?></span></div>
<div class="field"><label>No. of Sessions:</label><span><?= htmlspecialchars($row['sessions'] ?? '') ?></span></div>
<div class="field"><label>Objectives:</label><span><?= htmlspecialchars($row['objectives'] ?? '') ?></span></div>
<div class="field"><label>Purpose:</label><span><?= htmlspecialchars($row['purpose'] ?? '') ?></span></div>
</div>
</div>

<!-- Address Section -->
<div class="section">
<h3>Address</h3>
<div class="field">
<label>Permanent Address:</label>
<span>
<?= !empty($row['address_perm']) ? 
    htmlspecialchars($row['address_perm']) : 
    htmlspecialchars($row['perm_province'] ?? '') . ", " .
    htmlspecialchars($row['perm_district'] ?? '') . ", " .
    htmlspecialchars($row['perm_municipality'] ?? '') . ", Ward " .
    htmlspecialchars($row['perm_ward'] ?? '') . ", " .
    htmlspecialchars($row['perm_tole'] ?? '') ?>
</span>
</div>
<div class="field">
<label>Installation Address:</label>
<span>
<?= !empty($row['address_install']) ? 
    htmlspecialchars($row['address_install']) : 
    htmlspecialchars($row['inst_province'] ?? '') . ", " .
    htmlspecialchars($row['inst_district'] ?? '') . ", " .
    htmlspecialchars($row['inst_municipality'] ?? '') . ", Ward " .
    htmlspecialchars($row['inst_ward'] ?? '') . ", " .
    htmlspecialchars($row['inst_tole'] ?? '') ?>
</span>
</div>
</div>

<!-- Company Details & Authorization -->
<div class="section">
<h3>Company Details & Authorization</h3>
<div class="field-grid">
<div class="field"><label>Company Reg. No:</label><span><?= htmlspecialchars($row['company_reg_no'] ?? '') ?></span></div>
<div class="field"><label>Registration Date:</label><span><?= htmlspecialchars($row['reg_date'] ?? '') ?></span></div>
<div class="field"><label>PAN / VAT No:</label><span><?= htmlspecialchars($row['pan_no'] ?? '') ?></span></div>
<div class="field"><label>Signature Name:</label><span><?= htmlspecialchars($row['signature_name'] ?? '') ?></span></div>
<div class="field"><label>Position:</label><span><?= htmlspecialchars($row['position'] ?? '') ?></span></div>
<div class="field"><label>Signature Date:</label><span><?= htmlspecialchars($row['signature_date'] ?? '') ?></span></div>
<div class="field"><label>Seal:</label><span><?= htmlspecialchars($row['seal'] ?? '') ?></span></div>
</div>
</div>

<!-- Buttons -->
<div class="button-bar">
<a href="#" onclick="history.back(); return false;">Go Back</a>
<a href="view_documents.php?sip=<?= urlencode($row['sip_number']) ?>">View Documents</a>
</div>

</div>
</body>
</html>