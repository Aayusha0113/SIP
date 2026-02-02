<?php
// auth.php
session_start();

function require_login(array $allowedRoles = ['admin', 'user']) : void {
    $isAdmin = !empty($_SESSION['admin_logged_in']);
    $isUser  = !empty($_SESSION['user_logged_in']);

    $role = $isAdmin ? 'admin' : ($isUser ? 'user' : null);

    if ($role === null || !in_array($role, $allowedRoles, true)) {
        header("Location: admin_login.php");
        exit();
    }
}

function current_role() : ?string {
    if (!empty($_SESSION['admin_logged_in'])) return 'admin';
    if (!empty($_SESSION['user_logged_in'])) return 'user';
    return null;
}