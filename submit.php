<?php
session_start();

$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "telecom_db";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

function formatAddress(...$parts) {
    $segments = [];
    foreach ($parts as $part) {
        $value = trim((string) $part);
        if ($value === '') continue;
        $segments[] = $value;
    }
    return $segments ? implode(', ', $segments) : null;
}

// Helper function to convert empty strings to null
function emptyToNull($value) {
    $trimmed = trim($value ?? '');
    return $trimmed === '' ? null : $trimmed;
}

// Helper function to normalize SIP number (ensure it has "SIP" prefix)
function normalizeSipNumber($sip) {
    $sip = trim($sip ?? '');
    if ($sip === '') return '';
    // Remove any existing "SIP" prefix (case insensitive)
    $sip = preg_replace('/^sip\s*/i', '', $sip);
    // Add "SIP" prefix
    return 'SIP' . $sip;
}

// Collect and sanitize form data
$sip_number         = normalizeSipNumber($_POST['sip_number'] ?? '');
$dn_no              = emptyToNull($_POST['service_dn'] ?? '');
$sip_type           = emptyToNull($_POST['sip_type'] ?? '');
$customer_name      = trim($_POST['customer_name'] ?? '');
$customer_type      = emptyToNull($_POST['customer_type'] ?? '');
$name_of_proprietor = emptyToNull($_POST['name_of_proprietor'] ?? '');
$company_reg_no     = emptyToNull($_POST['company_reg_no'] ?? '');
$reg_date           = emptyToNull($_POST['reg_date'] ?? '');
$pan_no             = emptyToNull($_POST['pan_no'] ?? '');
$province_perm      = emptyToNull($_POST['province_perm'] ?? '');
$district_perm      = emptyToNull($_POST['district_perm'] ?? '');
$municipality_perm  = emptyToNull($_POST['municipality_perm'] ?? '');
$ward_perm          = emptyToNull($_POST['ward_perm'] ?? '');
$tole_perm          = emptyToNull($_POST['tole_perm'] ?? '');
$province_install   = emptyToNull($_POST['province_install'] ?? '');
$district_install   = emptyToNull($_POST['district_install'] ?? '');
$municipality_install = emptyToNull($_POST['municipality_install'] ?? '');
$ward_install       = emptyToNull($_POST['ward_install'] ?? '');
$tole_install       = emptyToNull($_POST['tole_install'] ?? '');
$landline           = emptyToNull($_POST['landline'] ?? '');
$mobile             = emptyToNull($_POST['mobile'] ?? '');
$email              = emptyToNull($_POST['email'] ?? '');
$website            = emptyToNull($_POST['website'] ?? '');
$objectives         = emptyToNull($_POST['objectives'] ?? '');
$purpose            = emptyToNull($_POST['purpose'] ?? '');
$sessions           = !empty($_POST['sessions']) ? intval($_POST['sessions']) : null;
$did                = !empty($_POST['did']) ? intval($_POST['did']) : null;
$authorized_signature = emptyToNull($_POST['authorized_signature'] ?? '');
$signature_name     = emptyToNull($_POST['signature_name'] ?? '');
$position           = emptyToNull($_POST['position'] ?? '');
$signature_date     = emptyToNull($_POST['signature_date'] ?? '');
$seal               = emptyToNull($_POST['seal'] ?? '');
$status             = "pending";

// Only require SIP number and company name
if (!$sip_number || !$customer_name) {
    http_response_code(422);
    echo "SIP Number and Company Name are required!";
    exit;
}

$stmt = $conn->prepare("SELECT COUNT(*) FROM dashboard_companies WHERE sip_number=?");
$stmt->bind_param("s", $sip_number);
$stmt->execute();
$stmt->bind_result($count);
$stmt->fetch();
$stmt->close();

if ($count > 0) {
    http_response_code(409);
    echo "SIP Number already exists!";
    exit;
}

$permAddress = formatAddress(
    $province_perm,
    $district_perm,
    $municipality_perm,
    $ward_perm ? "Ward " . $ward_perm : '',
    $tole_perm
);

$instAddress = formatAddress(
    $province_install,
    $district_install,
    $municipality_install,
    $ward_install ? "Ward " . $ward_install : '',
    $tole_install
);

$conn->begin_transaction();

// Insert into applications table (schema from applications.sql)
$stmt1 = $conn->prepare("
    INSERT INTO applications (
        customer_name, customer_type, sip_type, sessions, did, status,
        name_of_proprietor, company_reg_no, reg_date, pan_no,
        province_perm, district_perm, municipality_perm, ward_perm, tole_perm,
        province_install, district_install, municipality_install, ward_install, tole_install,
        landline, mobile, email, website,
        objectives, purpose, authorized_signature, signature_name, position, signature_date, seal
    ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
");

$stmt1->bind_param(
    'sssii' . str_repeat('s', 26),
    $customer_name,
    $customer_type,
    $sip_type,
    $sessions,
    $did,
    $status,
    $name_of_proprietor,
    $company_reg_no,
    $reg_date,
    $pan_no,
    $province_perm,
    $district_perm,
    $municipality_perm,
    $ward_perm,
    $tole_perm,
    $province_install,
    $district_install,
    $municipality_install,
    $ward_install,
    $tole_install,
    $landline,
    $mobile,
    $email,
    $website,
    $objectives,
    $purpose,
    $authorized_signature,
    $signature_name,
    $position,
    $signature_date,
    $seal
);

if (!$stmt1->execute()) {
    $conn->rollback();
    http_response_code(500);
    echo "DB Error (applications): " . $stmt1->error;
    $stmt1->close();
    $conn->close();
    exit;
}
$stmt1->close();

// Insert into dashboard_companies with detailed fields
$stmt2 = $conn->prepare("
    INSERT INTO dashboard_companies (
        sip_number, DN, company_name, customer_type, proprietor_name, company_reg_no, reg_date, pan_no,
        address_perm, address_install, landline, mobile, email, website,
        sip_type, sessions, did, objectives, purpose,
        authorized_signature, signature_name, position, signature_date, seal,
        perm_province, perm_district, perm_municipality, perm_ward, perm_tole,
        inst_province, inst_district, inst_municipality, inst_ward, inst_tole
    ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
");

$stmt2->bind_param(
    str_repeat('s', 15) . 'ii' . str_repeat('s', 17),
    $sip_number,
    $dn_no,
    $customer_name,
    $customer_type,
    $name_of_proprietor,
    $company_reg_no,
    $reg_date,
    $pan_no,
    $permAddress,
    $instAddress,
    $landline,
    $mobile,
    $email,
    $website,
    $sip_type,
    $sessions,
    $did,
    $objectives,
    $purpose,
    $authorized_signature,
    $signature_name,
    $position,
    $signature_date,
    $seal,
    $province_perm,
    $district_perm,
    $municipality_perm,
    $ward_perm,
    $tole_perm,
    $province_install,
    $district_install,
    $municipality_install,
    $ward_install,
    $tole_install
);

if (!$stmt2->execute()) {
    $conn->rollback();
    http_response_code(500);
    echo "DB Error (dashboard_companies): " . $stmt2->error;
    $stmt2->close();
    $conn->close();
    exit;
}
$stmt2->close();

$conn->commit();
$conn->close();
echo "SUCCESS";
