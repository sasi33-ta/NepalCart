<?php
// Setup admin session for testing
session_start();

// Set admin session variables for testing
$_SESSION['admin_logged_in'] = true;
$_SESSION['admin_email'] = 'test@admin.com';
$_SESSION['admin_id'] = 1;
$_SESSION['admin_name'] = 'Test Admin';

echo json_encode([
    'success' => true,
    'message' => 'Admin session setup for testing',
    'admin_email' => $_SESSION['admin_email'],
    'admin_id' => $_SESSION['admin_id']
]);
?>
