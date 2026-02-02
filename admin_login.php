<?php
// ===================
// admin_login.php
// ===================

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include 'db.php'; // make sure this points to your db.php

$error = '';

if (isset($_POST['login'])) {

    $user = trim($_POST['username']);
    $pass = trim($_POST['password']); // Trim password too

    // Fetch user by username (case-insensitive)
    $query = $conn->prepare("SELECT id, username, password, role, permissions FROM users WHERE LOWER(username) = LOWER(?) LIMIT 1");

    if (!$query) {
        $error = "Database error: " . $conn->error;
    } else {
        $query->bind_param("s", $user);
        $query->execute();
        $result = $query->get_result();

        if ($result && $result->num_rows === 1) {

            $row = $result->fetch_assoc();
            $dbPassword = $row['password'];

            $passwordMatch = false;

            // Check for bcrypt
            if (preg_match('/^\$2[ayb]\$/', $dbPassword)) {
                $passwordMatch = password_verify($pass, $dbPassword);
            }
            // Check for MD5
            elseif (preg_match('/^[a-f0-9]{32}$/i', $dbPassword)) {
                $passwordMatch = (md5($pass) === $dbPassword || md5(trim($pass)) === $dbPassword);
            }
            // Plain text
            else {
                $passwordMatch = ($pass === $dbPassword || trim($pass) === trim($dbPassword));

                // Automatically hash if plain text matches
                if ($passwordMatch) {
                    $hashedPassword = password_hash($pass, PASSWORD_DEFAULT);
                    $updateStmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $updateStmt->bind_param("si", $hashedPassword, $row['id']);
                    $updateStmt->execute();
                }
            }

            // Fallback password_verify
            if (!$passwordMatch && function_exists('password_verify')) {
                $passwordMatch = @password_verify($pass, $dbPassword);
            }

            if ($passwordMatch) {
                // Assign session variables automatically based on role
                $role = strtolower(trim($row['role']));

                if ($role === 'admin') {
                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_username'] = $row['username'];
                    $redirectTo = 'admin_dashboard.php';
                } else {
                    $_SESSION['user_logged_in'] = true;
                    $_SESSION['user_username'] = $row['username'];
                    $redirectTo = 'user_dashboard.php';
                }

                $_SESSION['permissions'] = !empty($row['permissions'])
                    ? explode(',', $row['permissions'])
                    : [];

                // Log activity
                try {
                    $activity = ($role === 'admin') ? 'Admin logged in' : 'User logged in';
                    $stmt = $conn->prepare("INSERT INTO user_activities (user_id, activity, activity_time) VALUES (?, ?, NOW())");
                    if ($stmt) {
                        $stmt->bind_param("is", $row['id'], $activity);
                        $stmt->execute();
                    }
                } catch (Exception $e) {
                    // Ignore activity log errors
                }

                // Redirect to dashboard
                header("Location: " . $redirectTo);
                exit();
            } else {
                $error = "Incorrect password. Please check your password and try again.";
            }
        } else {
            $error = "Username not found. Please check your username.";
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>NTC Admin Login</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap');

        * {
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: linear-gradient(to right, #002f6c, #5b92cc);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .container {
            text-align: center;
            width: 100%;
            max-width: 420px;
        }

        /* Glass card */
        .login-box {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(15px);
            border-radius: 16px;
            padding: 40px 30px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.25);
            color: #fff;
        }

        .subtitle {
            color: #6b7280;
            /* soft gray */
            font-size: 14px;
            margin-bottom: 25px;
        }

        .logo-container {
            background-color: #ffffff;
            display: inline-block;
            padding: 10px;
            border-radius: 10px;
            margin-bottom: 10px;
        }

        .logo {
            width: 120px;
        }

        .login-box {
            background: #fff;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        h1 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 24px;
        }

        input,
        select {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border-radius: 5px;
            border: 1px solid #ccc;
            font-size: 16px;
            box-sizing: border-box;
        }

        button {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 10px;
            background: linear-gradient(135deg, #fbc531, #e1a900);
            color: #000;
            transition: all 0.3s ease;
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.25);
        }

        .error {
            color: red;
            font-size: 14px;
            margin-bottom: 10px;
        }

        .footer-text {
            text-align: center;
            margin-top: 20px;
            font-size: 12px;
            opacity: 0.7;
        }
    </style>
</head>

<body>

    <div class="container">
        <div class="login-box">
            <div class="logo-container">
                <img src="logo.jpg" alt="NTC Logo" class="logo">
            </div>

            <h1>Welcome Back</h1>
            <p class="subtitle">Login to NTC Admin Panel</p>

            <?php if (!empty($error)) : ?>
                <p class="error"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>

            <form method="POST" autocomplete="off">
                <input type="text" name="username" placeholder="Username" required>
                <input type="password" name="password" placeholder="Password" required>

            

                <button type="submit" name="login">Login</button>
            </form>
            <div class="footer-text">
                © <?= date('Y') ?> NTC • Secure Admin Access
            </div>

        </div>
    </div>

</body>

</html>