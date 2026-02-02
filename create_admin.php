<?php
// Create Admin User - RUN ONCE then DELETE
include 'db.php';

$username = 'admin';
$password = 'admin123'; // Change this to your desired password
$role = 'admin';
$permissions = 'view_logs,upload_docs,view_sip_docs,update_sip_docs,view_client_apps,update_client_apps,manage_users';

// Hash the password
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Check if user already exists
$check = $conn->prepare("SELECT * FROM users WHERE username = ?");
$check->bind_param("s", $username);
$check->execute();
$result = $check->get_result();

if ($result->num_rows > 0) {
    // Update existing user
    $stmt = $conn->prepare("UPDATE users SET password = ?, role = ?, permissions = ? WHERE username = ?");
    $stmt->bind_param("ssss", $hashedPassword, $role, $permissions, $username);
    
    if ($stmt->execute()) {
        echo "<h2 style='color:green;'>✓ Admin user updated successfully!</h2>";
    } else {
        echo "<h2 style='color:red;'>✗ Error: " . $conn->error . "</h2>";
    }
} else {
    // Create new user
    $stmt = $conn->prepare("INSERT INTO users (username, password, role, permissions) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $username, $hashedPassword, $role, $permissions);
    
    if ($stmt->execute()) {
        echo "<h2 style='color:green;'>✓ Admin user created successfully!</h2>";
    } else {
        echo "<h2 style='color:red;'>✗ Error: " . $conn->error . "</h2>";
    }
}

echo "<div style='background:#f0f0f0;padding:15px;margin:20px 0;border-radius:5px;'>";
echo "<h3>Login Credentials:</h3>";
echo "<p><strong>Username:</strong> " . htmlspecialchars($username) . "</p>";
echo "<p><strong>Password:</strong> " . htmlspecialchars($password) . "</p>";
echo "<p><strong>Role:</strong> " . htmlspecialchars($role) . "</p>";
echo "</div>";

echo "<p><a href='admin_login.php' style='padding:10px 20px;background:#007bff;color:white;text-decoration:none;border-radius:5px;'>Go to Login</a></p>";

echo "<p style='color:red;margin-top:30px;'><strong>⚠ SECURITY: Delete this file (create_admin.php) after use!</strong></p>";
?>

