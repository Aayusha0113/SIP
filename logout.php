<?php
session_start();
session_destroy();

// Redirect to admin_login.php (or custom redirect)
$redirect = isset($_GET['redirect']) ? $_GET['redirect'] : 'admin_login.php';
header("Location: $redirect");
exit();
?>
