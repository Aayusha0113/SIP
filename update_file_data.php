<?php
// update_file_data.php
// This script reads files from 'file_path' and stores their content into 'file_data' column as BLOB

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "telecom_db";

// Connect to database
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Increase max execution time in case of many files
set_time_limit(0);

// Fetch all rows from scanned_docs
$result = $conn->query("SELECT id, file_path FROM scanned_docs");

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $id = $row['id'];
        $filePath = $row['file_path'];

        // Check if file exists
        if (file_exists($filePath)) {
            // Read file content
            $fileData = file_get_contents($filePath);

            // Prepare statement to update BLOB
            $stmt = $conn->prepare("UPDATE scanned_docs SET file_data=? WHERE id=?");
            $stmt->bind_param("bi", $null, $id);

            // Send the file content in chunks
            $stmt->send_long_data(0, $fileData);
            if ($stmt->execute()) {
                echo "Updated file_data for ID $id successfully.<br>";
            } else {
                echo "Error updating ID $id: " . $stmt->error . "<br>";
            }

            $stmt->close();
        } else {
            echo "File not found: $filePath<br>";
        }
    }
} else {
    echo "No scanned documents found.<br>";
}

$conn->close();
?>

