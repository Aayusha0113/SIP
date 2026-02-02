<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "telecom_db";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

function scanFolder($folder, $conn) {
    if (!is_dir($folder)) {
        echo "Folder $folder not found!";
        return;
    }

    $folders = array_diff(scandir($folder), array('.', '..'));
    foreach ($folders as $f) {
        $path = $folder . '/' . $f;
        if (is_dir($path)) {
            $sip_number = explode('_', $f)[0];  
            $company_name = str_replace($sip_number . '_', '', $f);

            $imagesFolder = $path . '/scanned_document';
            if (is_dir($imagesFolder)) {
                $images = array_diff(scandir($imagesFolder), array('.', '..'));
                foreach ($images as $img) {
                    $filePath = $imagesFolder . '/' . $img;
                    $fileName = $img;
                    $stmt = $conn->prepare("INSERT INTO scanned_docs (sip_number, company_name, file_name, file_path) VALUES (?, ?, ?, ?)");
                    $stmt->bind_param("ssss", $sip_number, $company_name, $fileName, $filePath);
                    $stmt->execute();
                }
            }
        }
    }
    echo "All images imported successfully!";
}

scanFolder('SIP Record', $conn);
?>
