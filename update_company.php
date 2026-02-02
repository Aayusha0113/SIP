<?php
$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "telecom_db";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    http_response_code(500);
    echo "Connection failed: " . $conn->connect_error;
    exit;
}

function formatAddress(...$parts) {
    $segments = [];
    foreach ($parts as $part) {
        $value = trim((string) $part);
        if ($value === '') continue;
        $segments[] = $value;
    }
    return $segments ? implode(', ', $segments) : null;
}

function emptyToNull($value) {
    $trimmed = trim($value ?? '');
    return $trimmed === '' ? null : $trimmed;
}

// We keep existing SIP as primary key; input is readonly in edit mode
$sip_number         = trim($_POST['sip_number'] ?? '');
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

if ($sip_number === '' || $customer_name === '') {
    http_response_code(422);
    echo "SIP Number and Company Name are required!";
    exit;
}

$permAddress = formatAddress(
    $province_perm,
    $district_perm,
    $municipality_perm,
    $ward_perm,
    $tole_perm
);

$instAddress = formatAddress(
    $province_install,
    $district_install,
    $municipality_install,
    $ward_install,
    $tole_install
);

$stmt = $conn->prepare("
    UPDATE dashboard_companies SET
        DN = ?,
        company_name = ?,
        customer_type = ?,
        proprietor_name = ?,
        company_reg_no = ?,
        reg_date = ?,
        pan_no = ?,
        address_perm = ?,
        address_install = ?,
        landline = ?,
        mobile = ?,
        email = ?,
        website = ?,
        sip_type = ?,
        sessions = ?,
        did = ?,
        objectives = ?,
        purpose = ?,
        authorized_signature = ?,
        signature_name = ?,
        position = ?,
        signature_date = ?,
        seal = ?,
        perm_province = ?,
        perm_district = ?,
        perm_municipality = ?,
        perm_ward = ?,
        perm_tole = ?,
        inst_province = ?,
        inst_district = ?,
        inst_municipality = ?,
        inst_ward = ?,
        inst_tole = ?
    WHERE sip_number = ?
");

if (!$stmt) {
    http_response_code(500);
    echo "DB Error (prepare): " . $conn->error;
    $conn->close();
    exit;
}

$stmt->bind_param(
    str_repeat('s', 14) . 'ii' . str_repeat('s', 18),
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
    $tole_install,
    $sip_number
);

if (!$stmt->execute()) {
    http_response_code(500);
    echo "DB Error (update): " . $stmt->error;
    $stmt->close();
    $conn->close();
    exit;
}

$stmt->close();
$conn->close();
echo "SUCCESS";
?>


