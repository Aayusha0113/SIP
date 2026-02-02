<?php
session_start();
include 'db.php'; // Database connection

// Check if user is logged in
if (!isset($_SESSION['user_logged_in'])) {
    echo "User not found. Please login again.";
    exit();
}

$message = "";

// Get user permissions from session
$user_permissions = isset($_SESSION['permissions']) ? $_SESSION['permissions'] : [];

/* ---------------------------------------------------------
   ADD USER LOGIC — only if user has manage_users permission
---------------------------------------------------------- */
if (in_array("manage_users", $user_permissions) && isset($_POST['add_user'])) {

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

/* ---------------------------------------------------------
   FETCH ALL USERS IF manage_users permission exists
---------------------------------------------------------- */
$all_users = [];
if (in_array("manage_users", $user_permissions)) {
    $u = $conn->query("SELECT * FROM users ORDER BY id DESC");
    while ($r = $u->fetch_assoc()) {
        $all_users[] = $r;
    }
}

/* ---------------------------------------------------------
   FETCH USER ACTIVITIES (CORRECTED VERSION)
---------------------------------------------------------- */
$activities = [];
if (in_array('view_logs', $user_permissions)) {

    $res = $conn->query("
        SELECT ua.id, u.username, ua.activity, ua.activity_time
        FROM user_activities ua
        JOIN users u ON ua.user_id = u.id
        ORDER BY ua.activity_time DESC
    ");

    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $activities[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>User Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">

    <style>
        body { background: #f4f5f7; font-family: 'Segoe UI', sans-serif; }
        .card { border-radius: 12px; padding: 25px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
        .card-header { display: flex; align-items: center; margin-bottom: 20px; }
        .logo { width: 80px; margin-right: 15px; }
        .header-text h3 { margin:0; font-size:1.5rem; }
        .header-text h5 { margin:0; font-size:1rem; color:#555; }

        .action-btns { display: flex; flex-direction: column; align-items: center; margin-top: 20px; }
        .action-btns button { margin: 5px 0; width: 260px; background-color: #4a90e2; color: white; border: none; text-align: center; padding: 10px; border-radius: 6px; transition: background-color 0.2s; cursor: pointer; }
        .action-btns button:hover { background-color: #3b78c0; }
        .section-btn.active { background-color: #375a7f; }

        .section { margin-top: 20px; display: none; padding-top: 15px; border-top: 1px solid #ddd; }

        .user-cards { display: flex; flex-wrap: wrap; gap: 15px; }
        .user-card { width: 220px; border: 1px solid #ddd; border-radius: 8px; padding: 12px; }
        .user-card h6 { margin:0; font-weight:bold; }
        .badge-role { background-color: #555; color: white; }
        .badge-perm { background-color: #e0e0e0; color: #555; }
        .btn-edit { background-color: #ffc107; color: #000; border: none; }
        .btn-edit:hover { background-color: #e0a800; }
    </style>
</head>

<body>
<div class="container mt-5">
    <div class="card">
        <!-- Header -->
        <div class="card-header">
            <img src="logo.jpg" alt="NTC Logo" class="logo">
            <div class="header-text">
                <h3>Welcome, <?= htmlspecialchars($_SESSION['user_username']); ?></h3>
                <h5>NTC User Dashboard</h5>
            </div>
        </div>

        <?php if ($message) { ?>
            <div class="alert alert-info"><?= $message ?></div>
        <?php } ?>

        <!-- Buttons -->
        <div class="action-btns">
            <?php foreach ($user_permissions as $perm): ?>
                <?php if($perm === 'view_sip_docs'): ?>
                    <button onclick="window.location.href='view_only.php';"><?= ucfirst(str_replace('_',' ',$perm)) ?></button>

                <?php elseif($perm === 'upload_docs'): ?>
                    <button onclick="window.location.href='http://localhost/sip_form_project/import.php';"><?= ucfirst(str_replace('_',' ',$perm)) ?></button>

                <?php elseif($perm === 'update_client_apps'): ?>
                    <button onclick="window.location.href='admin.php';"><?= ucfirst(str_replace('_',' ',$perm)) ?></button>

                <?php else: ?>
                    <button class="section-btn" data-target="<?= $perm ?>"><?= ucfirst(str_replace('_',' ',$perm)) ?></button>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <!-- view_logs -->
        <?php if(in_array('view_logs', $user_permissions)) { ?>
        <div id="view_logs" class="section">
            <h4 class="fw-bold mb-3">User Activities</h4>
            <table class="table table-striped" id="activitiesTable">
                <thead>
                    <tr><th>ID</th><th>User</th><th>Activity</th><th>Time</th></tr>
                </thead>
                <tbody>
                    <?php foreach($activities as $act): ?>
                        <tr>
                            <td><?= $act['id']; ?></td>
                            <td><?= $act['username']; ?></td>
                            <td><?= $act['activity']; ?></td>
                            <td><?= $act['activity_time']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php } ?>


        <!-- upload_docs -->
        <?php if(in_array('upload_docs', $user_permissions)) { ?>
        <div id="upload_docs" class="section"><p>Upload Documents section coming soon...</p></div>
        <?php } ?>

        <!-- update_sip_docs -->
        <?php if(in_array('update_sip_docs', $user_permissions)) { ?>
        <div id="update_sip_docs" class="section"><p>Update SIP Documents section coming soon...</p></div>
        <?php } ?>

        <!-- view_client_apps -->
        <?php if(in_array('view_client_apps', $user_permissions)) { ?>
        <div id="view_client_apps" class="section">
            <a href="http://localhost/sip_form_project/View_client.php" class="btn btn-primary">Go to Client Apps</a>
        </div>
        <?php } ?>

        <!-- MANAGE USERS SECTION -->
        <?php if(in_array('manage_users', $user_permissions)) { ?>
        <div id="manage_users" class="section">

            <h4 class="fw-bold mb-3">Manage Users</h4>

            <!-- Add User Form -->
            <form method="post">
                <div class="row mb-3">
                    <div class="col">
                        <input type="text" name="username" class="form-control" placeholder="Username" required>
                    </div>
                    <div class="col">
                        <input type="text" name="password" class="form-control" placeholder="Password" required>
                    </div>
                </div>

                <select name="role" class="form-control mb-2">
                    <option value="user">User</option>
                    <option value="admin">Admin</option>
                </select>

                <label>Permissions:</label><br>
                <?php
                $all_permissions = ['view_sip_docs','upload_docs','update_sip_docs','view_client_apps','view_logs','manage_users','update_client_apps'];
                foreach ($all_permissions as $p): ?>
                    <label class="mx-2">
                        <input type="checkbox" name="permissions[]" value="<?= $p ?>"> <?= $p ?>
                    </label>
                <?php endforeach; ?>

                <br><br>
                <button type="submit" name="add_user" class="btn btn-primary">Add User</button>
            </form>

            <hr>

            <!-- User Cards -->
            <div class="user-cards">
                <?php foreach($all_users as $u): ?>
                    <div class="user-card">
                        <h6><?= $u['username'] ?></h6>

                        <span class="badge badge-role"><?= $u['role'] ?></span><br><br>

                        Permissions:<br>
                        <?php foreach (explode(',', $u['permissions']) as $perm): ?>
                            <?php if(!empty($perm)): ?>
                                <span class="badge badge-perm"><?= $perm ?></span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <br><br>

                        <a href="edit_user.php?id=<?= $u['id'] ?>" class="btn btn-edit">Edit</a>
                    </div>
                <?php endforeach; ?>
            </div>

        </div>
        <?php } ?>

    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script>
$(document).ready(function(){
    var tableInitialized = false;

    $('.section-btn').click(function(){
        var target = $(this).data('target');
        $('.section-btn').removeClass('active');
        $(this).addClass('active');

        $('.section').not('#'+target).slideUp();
        $('#' + target).slideToggle(function(){
            if(target === 'view_logs' && !tableInitialized && $(this).is(':visible')){
                $('#activitiesTable').DataTable();
                tableInitialized = true;
            }
        });
    });
});
</script>

</body>
</html>