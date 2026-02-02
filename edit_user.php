<?php
session_start();
include 'db.php';

if(!isset($_SESSION['admin_logged_in'])){
    header("Location: login.php");
    exit();
}

if(!isset($_GET['id'])){
    header("Location: admin_dashboard.php?section=users");
    exit();
}

$id = $_GET['id'];

// Fetch user data
$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$all_permissions = [
    'view_logs',          // Only shows the “logs” section
    'upload_docs',        // Can import new SIP files
    'view_sip_docs',      // Can see the SIP Documents table
    'update_sip_docs',    // Can update SIP documents
    'view_client_apps',   // Can see Nepal Telecom Client Applications table
    'update_client_apps', // Can change status, update letters, etc.
    'manage_users'        // Add/Edit/Delete users
];

$message = "";

// Update User
if(isset($_POST['update_user'])){
    $username = $_POST['username'];
    $role = $_POST['role'];
    $permissions = isset($_POST['permissions']) ? implode(',', $_POST['permissions']) : '';

    if(!empty($_POST['password'])){
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmtUpdate = $conn->prepare("UPDATE users SET username=?, password=?, role=?, permissions=? WHERE id=?");
        $stmtUpdate->bind_param("ssssi", $username, $password, $role, $permissions, $id);
    } else {
        $stmtUpdate = $conn->prepare("UPDATE users SET username=?, role=?, permissions=? WHERE id=?");
        $stmtUpdate->bind_param("sssi", $username, $role, $permissions, $id);
    }

    if($stmtUpdate->execute()){
        $message = "User updated successfully!";
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
    } else {
        $message = "Error: " . $conn->error;
    }
}

// Delete user
if(isset($_POST['delete_user'])){
    $conn->query("DELETE FROM users WHERE id='$id'");
    header("Location: admin_dashboard.php?section=users");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit User</title>

<!-- Bootstrap & Icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

<style>
/* Body & Container */
body {
    background: #f5f7fa;
    font-family: 'Inter', sans-serif;
    margin: 0;
}
.container {
    max-width: 550px;
    margin: 60px auto;
}

/* Card */
.card {
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.08);
    overflow: hidden;
}

/* Card Header */
.card-header {
    background: #ffffff;
    color: #111827;
    font-weight: 600;
    font-size: 18px;
    border-bottom: none;
}

/* Alerts */
.alert {
    font-size: 14px;
    padding: 10px 15px;
    border-radius: 8px;
}

/* Form Inputs */
form input, form select {
    width: 100%;
    padding: 12px 14px;
    margin-bottom: 15px;
    border: 1px solid #d1d5db;
    border-radius: 10px;
    background: #f9fafb;
    font-size: 14px;
    transition: all 0.2s;
}
form input:focus, form select:focus {
    border-color: #0071bc;
    box-shadow: 0 0 5px rgba(0,113,188,0.2);
    outline: none;
}

/* Show Password */
.showpass-box {
    display: flex;
    justify-content: space-between;
    font-size: 13px;
    color: #6b7280;
    margin-top: -8px;
    margin-bottom: 15px;
}

/* Permissions */
.permissions .form-check-input {
    cursor: pointer;
}
.permissions label {
    font-size: 13px;
    margin-right: 15px;
    color: #374151;
}

/* Buttons */
button {
    border-radius: 10px;
    font-weight: 600;
    padding: 12px 18px;
    transition: all 0.2s;
}
button:focus { outline: none; }

.btn-success {
    background: #0071bc;
    border: none;
    color: #fff;
}
.btn-success:hover {
    background: #005a93;
}

.btn-danger {
    border-radius: 10px;
    border: none;
    background: #dc2626;
    color: #fff;
}
.btn-danger:hover {
    background: #a21b1b;
}

/* Floating Go Back Button */
.floating-btn {
    position: fixed;
    bottom: 20px;
    right: 20px;
    z-index: 9999;
    padding: 12px 18px;
    font-weight: 600;
    border-radius: 10px;
    background-color: #030f1aff;
    color: #fff;
    text-decoration: none;
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    transition: background-color 0.2s;
}
.floating-btn:hover {
    background-color: #101010ff;
}
</style>
</head>
<body>

<div class="container">
    <div class="card p-4">
        <div class="card-header">
            <i class="fa fa-user-edit me-2"></i>Edit User: <?php echo htmlspecialchars($user['username']); ?>
        </div>
        <div class="card-body">

            <?php if($message != ""): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>

            <form method="POST">

                <label>Username</label>
                <input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>

                <label>New Password (leave blank to keep current)</label>
                <input type="password" id="passwordField" name="password" placeholder="Enter new password">
                <div class="showpass-box">
                    <span>Type a new password if you want to change it</span>
                    <span>
                        <input type="checkbox" id="showPasswordToggle"> Show
                    </span>
                </div>

                <label>Role</label>
                <select name="role" required>
                    <option value="user" <?php if($user['role']=='user') echo 'selected'; ?>>User</option>
                    <option value="admin" <?php if($user['role']=='admin') echo 'selected'; ?>>Admin</option>
                </select>

                <label>Permissions:</label><br>
                <div class="permissions">
                    <?php foreach($all_permissions as $perm): ?>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" name="permissions[]" value="<?php echo $perm; ?>"
                            <?php if(in_array($perm, explode(',', $user['permissions']))) echo 'checked'; ?>>
                            <label class="form-check-label"><?php echo ucwords(str_replace('_',' ',$perm)); ?></label>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="mt-4 d-flex">
                    <button type="submit" name="update_user" class="btn btn-success flex-grow-1 me-2">
                        <i class="fa fa-save me-2"></i> Save Changes
                    </button>
                    <button type="button" class="btn btn-danger" id="deleteBtn">
                        <i class="fa fa-trash me-2"></i> Delete User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Floating Go Back Button -->
<a href="javascript:void(0);" onclick="history.back();" class="btn btn-secondary floating-btn">
    <i class="fa fa-arrow-left me-2"></i> Go Back
</a>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
// Show/hide password
const passField = document.getElementById("passwordField");
const toggle = document.getElementById("showPasswordToggle");
toggle.addEventListener('change', () => {
    passField.type = toggle.checked ? 'text' : 'password';
});

// Delete confirmation
document.getElementById('deleteBtn').addEventListener('click', function(){
    Swal.fire({
        title: 'Are you sure?',
        text: "This user will be permanently deleted!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete!'
    }).then((result) => {
        if(result.isConfirmed){
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = '<input type="hidden" name="delete_user" value="1">';
            document.body.appendChild(form);
            form.submit();
        }
    })
});
</script>

</body>
</html>
<?php $conn->close(); ?>
