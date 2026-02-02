<?php
// Temporary debug script - DELETE AFTER FIXING
session_start();
include 'db.php';

echo "<h2>Login Debug Information</h2>";
echo "<style>body{font-family:monospace;padding:20px;} .info{background:#f0f0f0;padding:10px;margin:10px 0;border-left:4px solid #007bff;} .error{background:#ffe0e0;padding:10px;margin:10px 0;border-left:4px solid #dc3545;} .success{background:#e0ffe0;padding:10px;margin:10px 0;border-left:4px solid #28a745;}</style>";

// Test connection
echo "<div class='info'><strong>Database Connection:</strong> ";
if (isset($conn) && !$conn->connect_error) {
    echo "<span style='color:green;'>✓ Connected</span></div>";
} else {
    echo "<span style='color:red;'>✗ Failed: " . ($conn->connect_error ?? 'No connection') . "</span></div>";
    exit;
}

// Get all users
echo "<div class='info'><strong>Users in database:</strong></div>";
$users = $conn->query("SELECT id, username, role, password, LEFT(password, 30) as pass_preview FROM users");
if ($users) {
    echo "<table border='1' cellpadding='8' style='border-collapse:collapse;width:100%;'>";
    echo "<tr><th>ID</th><th>Username</th><th>Role</th><th>Password Format</th><th>Password Preview</th></tr>";
    while ($u = $users->fetch_assoc()) {
        $isHashed = preg_match('/^\$2[ayb]\$/', $u['password']) ? 'Hashed (✓)' : 'Plain Text';
        echo "<tr>";
        echo "<td>" . htmlspecialchars($u['id']) . "</td>";
        echo "<td>" . htmlspecialchars($u['username']) . "</td>";
        echo "<td>" . htmlspecialchars($u['role']) . "</td>";
        echo "<td>" . $isHashed . "</td>";
        echo "<td>" . htmlspecialchars($u['pass_preview']) . "...</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Test login if form submitted
if (isset($_POST['test_login'])) {
    echo "<hr><h3>Login Test Results:</h3>";
    
    $user = trim($_POST['username']);
    $pass = trim($_POST['password']);
    $role = trim(strtolower($_POST['role']));
    
    echo "<div class='info'><strong>Input:</strong> Username='$user', Role='$role', Password Length=" . strlen($pass) . "</div>";
    
    // Fetch user
    $query = $conn->prepare("SELECT id, username, password, role FROM users WHERE LOWER(username) = LOWER(?)");
    $query->bind_param("s", $user);
    $query->execute();
    $result = $query->get_result();
    
    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        echo "<div class='success'>✓ User found in database</div>";
        echo "<div class='info'>DB Username: " . htmlspecialchars($row['username']) . "</div>";
        echo "<div class='info'>DB Role: " . htmlspecialchars($row['role']) . "</div>";
        echo "<div class='info'>DB Password Hash: " . htmlspecialchars(substr($row['password'], 0, 50)) . "...</div>";
        
        // Check password
        $dbPass = $row['password'];
        $passMatch = false;
        $matchMethod = '';
        
        if (preg_match('/^\$2[ayb]\$/', $dbPass)) {
            $passMatch = password_verify($pass, $dbPass);
            $matchMethod = 'password_verify()';
        } else {
            $passMatch = ($pass === $dbPass || trim($pass) === trim($dbPass));
            $matchMethod = 'direct comparison';
        }
        
        if ($passMatch) {
            echo "<div class='success'>✓ Password MATCHES (using $matchMethod)</div>";
        } else {
            echo "<div class='error'>✗ Password DOES NOT MATCH (using $matchMethod)</div>";
            echo "<div class='info'>Input password: [" . htmlspecialchars($pass) . "] (length: " . strlen($pass) . ")</div>";
            echo "<div class='info'>DB password: [" . htmlspecialchars($dbPass) . "] (length: " . strlen($dbPass) . ")</div>";
        }
        
        // Check role
        if (strtolower(trim($row['role'])) === $role) {
            echo "<div class='success'>✓ Role MATCHES</div>";
        } else {
            echo "<div class='error'>✗ Role mismatch. DB has '" . htmlspecialchars($row['role']) . "', you selected '$role'</div>";
        }
        
    } else {
        echo "<div class='error'>✗ User NOT found in database</div>";
    }
}

echo "<hr><h3>Test Login:</h3>";
echo "<form method='POST' style='background:#f9f9f9;padding:15px;border-radius:5px;'>";
echo "<p><label>Username: <input type='text' name='username' required></label></p>";
echo "<p><label>Password: <input type='password' name='password' required></label></p>";
echo "<p><label>Role: <select name='role' required><option value='admin'>admin</option><option value='user'>user</option></select></label></p>";
echo "<p><button type='submit' name='test_login' style='padding:8px 15px;background:#007bff;color:white;border:none;border-radius:3px;cursor:pointer;'>Test Login</button></p>";
echo "</form>";

echo "<hr><p style='color:red;'><strong>⚠ IMPORTANT: Delete this file (debug_login.php) after fixing the login issue!</strong></p>";
?>

