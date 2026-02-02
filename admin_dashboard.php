<?php
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
?>

<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit();
}

$message = "";
$all_permissions = [
    'view_logs',          // Only shows the “logs” section
    'upload_docs',        // Can import new SIP files
    'view_sip_docs',      // Can see the SIP Documents table
    'update_sip_docs',    // Can update SIP documents
    'view_client_apps',   // Can see Nepal Telecom Client Applications table
    'update_client_apps', // Can change status, update letters, etc.
    'manage_users'        // Add/Edit/Delete users
];

// Add user
if (isset($_POST['add_user'])) {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];
    $permissions = isset($_POST['permissions']) ? implode(',', $_POST['permissions']) : '';

    $check = $conn->prepare("SELECT * FROM users WHERE username=?");
    $check->bind_param("s", $username);
    $check->execute();
    $res = $check->get_result();

    if ($res->num_rows > 0) {
        $message = "Username already exists!";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (username, password, role, permissions) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $username, $password, $role, $permissions);
        if ($stmt->execute()) {
            $message = "User added successfully!";
        } else {
            $message = "Error: " . $conn->error;
        }
    }
}

// Delete user
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM users WHERE id='$id'");
    header("Location: admin_dashboard.php?section=users");
    exit();
}

// Fetch users
$users = $conn->query("SELECT * FROM users");

// Fetch activities
$activities = $conn->query("
    SELECT ua.id, u.username, ua.activity, ua.activity_time
    FROM user_activities ua
    JOIN users u ON ua.user_id = u.id
    ORDER BY ua.activity_time DESC
");

// Section
$section = isset($_GET['section']) ? $_GET['section'] : 'add_user';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>NTC Admin Dashboard</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
/* =========================
   GLOBAL STYLES
========================= */
body {
    font-family: 'Inter', sans-serif;
    background: #f1f5f9;
    margin: 0;
}

/* =========================
   SIDEBAR
========================= */
.sidebar {
    width: 250px;
    height: 100%;
    position: fixed;
    top: 0;
    left: 0;
    padding-top: 20px;
    background: linear-gradient(180deg, #003a8f, #0056b3); /* NTC Blue */
    border-right: 1px solid #e5e7eb;
    color: #ffffff;
}

.logo-container {
    text-align: center;
    padding: 20px 10px;
}

.logo {
    width: 90px;
}

.sidebar a {
    display: block;
    padding: 10px 20px;
    color: #e5e7eb;
    text-decoration: none;
    border-radius: 8px;
    margin: 4px 10px;
}

.sidebar a:hover,
.sidebar a.active {
    background: rgba(255, 255, 255, 0.15);
    color: #ffffff;
}

/* =========================
   TOPBAR
========================= */
.topbar {
    background: #ffffff;
    border-bottom: 1px solid #e5e7eb;
    padding: 14px 25px;
    margin-left: 250px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: sticky;
    top: 0;
    z-index: 100;
}

.logout-btn {
    background: #fee2e2;
    color: #b91c1c;
    padding: 6px 12px;
    border-radius: 8px;
    font-weight: 500;
    text-decoration: none;
}
.logout-btn:hover {
    background: #fecaca;
}

/* =========================
   MAIN CONTENT
========================= */
.main {
    margin-left: 250px;
    padding: 30px;
    min-height: 100vh;
}

/* =========================
   CONTENT CARDS
========================= */
.content-card {
    background: #ffffff;
    border-radius: 14px;
    padding: 25px;
    margin-bottom: 25px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.08);
}

/* =========================
   FORMS
========================= */
form input,
form select {
    width: 100%;
    padding: 12px;
    margin-bottom: 12px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    background: #f9fafb;
}

button {
    background: #0071bc;
    color: #ffffff;
    padding: 12px 18px;
    border-radius: 8px;
    border: none;
    font-weight: 600;
    cursor: pointer;
}

button:hover {
    background: #005a93;
}

/* =========================
   USER CARDS
========================= */
.user-cards {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
}

.user-card {
    width: 220px;
    padding: 18px 15px;
    background: #ffffff;
    border-radius: 12px;
    font-size: 14px;
    box-shadow: 0 6px 16px rgba(0,0,0,0.12);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.user-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.18);
}

.user-card h5 {
    margin-bottom: 6px;
    font-weight: 600;
    color: #111827;
}

/* =========================
   BADGES
========================= */
.badge {
    padding: 2px 6px;
    font-size: 12px;
    border-radius: 12px;
    background: #e0f2fe;
    color: #0369a1;
    font-weight: 500;
}

.permission-badge {
    display: inline-block;
    padding: 2px 6px;
    margin: 4px 4px 0 0;
    font-size: 12px;
    border-radius: 12px;
    background: #f3f4f6;
    color: #374151;
}

/* =========================
   ACTION BUTTONS
========================= */
.action-btn {
    padding: 4px 10px;
    font-size: 13px;
    font-weight: 500;
    border-radius: 8px;
    border: 1px solid #d1d5db;
    text-decoration: none;
    color: #374151;
    margin-right: 5px;
    transition: background 0.2s, color 0.2s;
}

.action-btn.edit:hover {
    background: #e0f2fe;
    color: #0369a1;
}

.action-btn.delete:hover {
    background: #fee2e2;
    color: #b91c1c;
}

</style>
</head>
<body>
    
    
    <div class="sidebar">
        <div class="logo-container">
            <img src="logo.jpg" class="logo" alt="NTC Logo">
            <h5 class="mt-2 fw-bold">NTC Admin</h5>
        </div>
        
        <a href="?section=add_user" class="<?php if($section=='add_user') echo 'active'; ?>"><i class="fa fa-user-plus me-2"></i> Add User</a>
        <a href="?section=users" class="<?php if($section=='users') echo 'active'; ?>"><i class="fa fa-users me-2"></i> Users</a>
        <a href="?section=activities" class="<?php if($section=='activities') echo 'active'; ?>"><i class="fa fa-list me-2"></i> Activities</a>
        <a href="dashboard.php"><i class="fa fa-file-alt me-2"></i> SIP Docs</a>
        <a href="import.php"><i class="fa-solid fa-file-import"></i> Import New Files</a>
        <a href="admin.php"><i class="fa fa-briefcase me-2"></i> Client Apps</a>
        
    </div>
    
    <div class="topbar">
        <div class="topbar-left">
            <h6 class="mb-0 fw-semibold">Admin Dashboard</h6>
            <small class="text-muted">Nepal Telecom</small>
        </div>
    
        <div class="topbar-right">
            <span class="me-3">
                <i class="fa fa-user-circle me-1"></i>
                <?= $_SESSION['admin_username']; ?>
            </span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
<div class="main">
    <h3 class="fw-bold mb-4">Welcome, <?= $_SESSION['admin_username']; ?></h3>

    <?php if ($message != ""): ?>
        <div class="alert alert-info"><?= $message; ?></div>
    <?php endif; ?>

    <!-- Add User Form -->
    <?php if($section=='add_user'): ?>
    <div class="content-card section">
        <h4 class="fw-bold mb-3">Add New User</h4>
        <form method="POST">
            <input type="text" name="username" placeholder="Enter username" required>
            <input type="password" name="password" placeholder="Enter password" required>
            <select name="role" required>
                <option value="user">User</option>
                <option value="admin">Admin</option>
            <input type="text" name="username" placeholder="Enter username" required>
            <input type="password" name="password" placeholder="Enter password" required>
            <select name="role" required>
                <option value="user">User</option>
                <option value="admin">Admin</option>
            </select>
            <p class="fw-semibold mt-2">Permissions:</p>
            <?php foreach($all_permissions as $perm): ?>
                <label class="me-3">
                    <input type="checkbox" name="permissions[]" value="<?= $perm; ?>">
                    <?= ucwords(str_replace('_',' ',$perm)); ?>
                </label>
            <?php endforeach; ?>
            <button type="submit" name="add_user">Add User</button>
        </form>
    </div>
    <?php endif; ?>

    <!-- Users Section -->
    <?php if($section=='users'): ?>
    <div class="content-card section">
        <h4 class="fw-bold mb-3">Users</h4>
        <div class="user-cards">
            <?php while($row=$users->fetch_assoc()): ?>
            <div class="user-card">
                <h5><?= $row['username']; ?></h5>
                <span class="badge"><?= ucfirst($row['role']); ?></span>
                <div style="margin-top:6px;">
                    <?php 
                        if(!empty($row['permissions'])){
                            $perms = explode(',', $row['permissions']);
                            foreach($perms as $p){
                                echo "<span class='permission-badge'>".ucwords(str_replace('_',' ',$p))."</span>";
                            }
                        }
                    ?>
                </div>
                <div style="margin-top:12px;">
                    <a href="edit_user.php?id=<?= $row['id']; ?>" class="action-btn edit">Edit</a>
                    <a href="?delete=<?= $row['id']; ?>" 
                       class="action-btn delete" 
                       onclick="return confirmDelete('<?= $row['username']; ?>');">
                       Delete
                    </a>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Activities Section -->
    <?php if($section=='activities'): ?>
    <div class="content-card section">
        <h4 class="fw-bold mb-3">User Activities</h4>
        <table class="table table-striped" id="activitiesTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>User</th>
                    <th>Activity</th>
                    <th>Time</th>
                </tr>
            </thead>
            <tbody>
                <?php while($act=$activities->fetch_assoc()): ?>
                <tr>
                    <td><?= $act['id']; ?></td>
                    <td><?= $act['username']; ?></td>
                    <td><?= $act['activity']; ?></td>
                    <td><?= $act['activity_time']; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
$(document).ready(function(){
    $('#activitiesTable').DataTable();
});

// Delete confirmation
function confirmDelete(username) {
    return confirm('Are you sure you want to delete ' + username + '?');
}
</script>

</body>
</html>
