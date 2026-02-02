<?php
include 'db.php';

require_once __DIR__ . '/auth.php';
require_login(['admin']);

// Ensure uploaded_files table exists (creates minimal structure if missing)
$createTableSql = "
    CREATE TABLE IF NOT EXISTS uploaded_files (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sip_number VARCHAR(50) NOT NULL,
        file_name VARCHAR(255) NOT NULL,
        file_path VARCHAR(500) NOT NULL,
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
";
if (!$conn->query($createTableSql)) {
    http_response_code(500);
    echo "Database error: Unable to verify uploaded_files table. " . $conn->error;
    exit;
}

if (isset($_FILES['documents']) && isset($_POST['sip_number'])) {

    $sip_number = trim($_POST['sip_number']);
    $total = count($_FILES['documents']['name']);

    if (empty($sip_number)) {
        echo "Please enter SIP number!";
        exit;
    }

    // Upload folder for this SIP
    $uploadDir = "uploads/$sip_number/";
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    for ($i = 0; $i < $total; $i++) {
        $tmpFilePath = $_FILES['documents']['tmp_name'][$i];
        $filename = basename($_FILES['documents']['name'][$i]);

        if (empty($tmpFilePath)) continue;

        // Prefix filename with timestamp to avoid overwrites
        $targetFilePath = $uploadDir . time() . "_" . $filename;

        if (move_uploaded_file($tmpFilePath, $targetFilePath)) {

            // Insert file record in database; file is stored only in uploads/{sip_number}/
            $stmt = $conn->prepare("INSERT INTO uploaded_files (sip_number, file_name, file_path) VALUES (?, ?, ?)");
            if (!$stmt) {
                echo "Database prepare error: " . $conn->error . "<br>";
                continue;
            }
            $stmt->bind_param("sss", $sip_number, $filename, $targetFilePath);
            if (!$stmt->execute()) {
                echo "Database error: " . $stmt->error . "<br>";
                $stmt->close();
                continue; // try next file
            }

            $stmt->close();

        } else {
            echo "Failed to upload file: $filename";
            exit;
        }
    }

    echo "success";

} else {
    echo "No files or SIP number provided!";
}
?>
