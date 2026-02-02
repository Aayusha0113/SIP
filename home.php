<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>NTC Admin Home</title>
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<style>
body, html { margin:0; padding:0; height:100%; font-family: 'Roboto', sans-serif; background: #f0f2f5; }

/* Center container */
.container {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    height: 100%;
    text-align: center;
}

/* Card */
.card {
    background: #ffffff;
    padding: 40px 30px;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    max-width: 700px;
    width: 90%;
}

/* Logo */
.logo {
    width: 100px;
    margin-bottom: 20px;
}

/* Heading */
h2 {
    color: #003366;
    margin-bottom: 30px;
    font-weight: 700;
}

/* Boxes container */
.boxes {
    display: flex;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;
}

/* Box style */
.box {
    flex: 1;
    min-width: 250px;
    background: #e6f2ff; /* very light blue */
    color: #003366;
    padding: 90px 20px;
    border-radius: 15px;
    font-size: 20px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    border: 1px solid rgba(0,0,0,0.05);
}

.box:hover {
    background: #cce6ff;
}

/* Logout button */
.logout-btn {
    margin-top: 30px;
    padding: 15px 30px;
    font-size: 16px;
    font-weight: 600;
    border: none;
    border-radius: 8px;
    background: #f44336;
    color: #fff;
    cursor: pointer;
    transition: 0.3s;
}

.logout-btn:hover {
    background: #d32f2f;
}
</style>
</head>
<body>

<div class="container">
    <div class="card">
        <!-- Logo -->
        <img src="logo.jpg" alt="NTC Logo" class="logo">

        <!-- Heading -->
        <h2>Welcome, <?php echo $_SESSION['admin_username']; ?>!</h2>

        <!-- Boxes -->
        <div class="boxes">
            <div class="box" onclick="location.href='admin.php'">Admin Page</div>
            <div class="box" onclick="location.href='dashboard.php'">Dashboard</div>
        </div>

        <!-- Logout -->
        <button class="logout-btn" onclick="location.href='logout.php'">Logout</button>
    </div>
</div>

</body>
</html>
