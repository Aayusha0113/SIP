<?php


header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$rawInput = file_get_contents('php://input');
$payload = json_decode($rawInput, true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$sip = trim($payload['sip'] ?? '');
if ($sip === '') {
    http_response_code(422);
    echo json_encode(['error' => 'Missing SIP number']);
    exit;
}

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "telecom_db";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'DB connection failed']);
    exit;
}

function normalizeDigits($value) {
    return preg_replace('/\D/', '', $value ?? '');
}

function deleteDirectory($dir) {
    if (!is_dir($dir)) return;
    $items = scandir($dir);
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;
        $path = $dir . DIRECTORY_SEPARATOR . $item;
        if (is_dir($path)) deleteDirectory($path);
        else @unlink($path);
    }
    @rmdir($dir);
}

$conn->begin_transaction();

$stmtCheck = $conn->prepare("SELECT id FROM dashboard_companies WHERE sip_number = ?");
$stmtCheck->bind_param("s", $sip);
$stmtCheck->execute();
$stmtCheck->store_result();
if ($stmtCheck->num_rows === 0) {
    $stmtCheck->close();
    $conn->rollback();
    http_response_code(404);
    echo json_encode(['error' => 'Company not found']);
    exit;
}
$stmtCheck->close();

$stmtDelete = $conn->prepare("DELETE FROM dashboard_companies WHERE sip_number = ?");
$stmtDelete->bind_param("s", $sip);
$stmtDelete->execute();
$deletedRows = $stmtDelete->affected_rows;
$stmtDelete->close();

$stmtFiles = $conn->prepare("DELETE FROM uploaded_files WHERE sip_number = ?");
if ($stmtFiles) {
    $stmtFiles->bind_param("s", $sip);
    $stmtFiles->execute();
    $stmtFiles->close();
}

$conn->commit();
$conn->close();

$targetDigits = normalizeDigits($sip);
$foldersDeleted = 0;
if ($targetDigits !== '') {
    $bases = [
        __DIR__ . "/SIP_Record/SIP01 TO 437/",
        __DIR__ . "/SIP_Record/",
        __DIR__ . "/SIP Record/SIP01 TO 437/",
        __DIR__ . "/SIP Record/",
    ];
    foreach ($bases as $base) {
        if (!is_dir($base)) continue;
        $dirs = glob($base . "*", GLOB_ONLYDIR);
        foreach ($dirs as $dir) {
            $nameDigits = normalizeDigits(basename($dir));
            if ($nameDigits === $targetDigits) {
                deleteDirectory($dir);
                $foldersDeleted++;
            }
        }
    }
}

echo json_encode([
    'success' => true,
    'removed_rows' => $deletedRows,
    'folders_removed' => $foldersDeleted
]);
?>



