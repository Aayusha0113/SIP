<?php
// Password Reset Helper - USE CAREFULLY - DELETE AFTER USE
session_start();
include 'db.php';

echo "<h2>Password Reset Helper</h2>";
echo "<style>body{font-family:monospace;padding:20px;} .info{background:#f0f0f0;padding:10px;margin:10px 0;border-left:4px solid #007bff;} .error{background:#ffe0e0;padding:10px;margin:10px 0;border-left:4px solid #dc3545;} .success{background:#e0ffe0;padding:10px;margin:10px 0;border-left:4px solid #28a745;}</style>";

// Get all users
echo "<h3>Current Users:</h3>";
$users = $conn->query("SELECT id, username, role FROM users ORDER BY id");
if ($users) {
    echo "<table border='1' cellpadding='8' style='border-collapse:collapse;'>";
    echo "<tr><th>ID</th><th>Username</th><th>Role</th><th>Action</th></tr>";
    while ($u = $users->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($u['id']) . "</td>";
        echo "<td>" . htmlspecialchars($u['username']) . "</td>";
        echo "<td>" . htmlspecialchars($u['role']) . "</td>";
        echo "<td><a href='?reset=" . $u['id'] . "'>Reset Password</a></td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Handle password reset
if (isset($_GET['reset']) && isset($_POST['new_password'])) {
    $user_id = (int)$_GET['reset'];
    $new_password = $_POST['new_password'];
    
    if (!empty($new_password)) {
        $hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hashedPassword, $user_id);
        
        if ($stmt->execute()) {
            $user_info = $conn->query("SELECT username FROM users WHERE id = $user_id")->fetch_assoc();
            echo "<div class='success'>✓ Password reset successfully for user: " . htmlspecialchars($user_info['username']) . "</div>";
            echo "<div class='info'>New password: " . htmlspecialchars($new_password) . "</div>";
            echo "<p><a href='admin_login.php'>Go to Login</a></p>";
        } else {
            echo "<div class='error'>✗ Error: " . $conn->error . "</div>";
        }
    }
}

// Show reset form if ID is provided
if (isset($_GET['reset'])) {
    $user_id = (int)$_GET['reset'];
    $user_info = $conn->query("SELECT username, role FROM users WHERE id = $user_id")->fetch_assoc();
    
    if ($user_info) {
        echo "<hr><h3>Reset Password for: " . htmlspecialchars($user_info['username']) . " (Role: " . htmlspecialchars($user_info['role']) . ")</h3>";
        echo "<form method='POST'>";
        echo "<p><label>New Password: <input type='password' name='new_password' required></label></p>";
        echo "<p><button type='submit' style='padding:8px 15px;background:#dc3545;color:white;border:none;border-radius:3px;cursor:pointer;'>Reset Password</button></p>";
        echo "</form>";
        echo "<p><a href='?' style='color:blue;'>Back to user list</a></p>";
    }
}

echo "<hr><p style='color:red;'><strong>⚠ SECURITY WARNING: Delete this file (reset_password.php) after use!</strong></p>";
?>

