<?php
session_start();
include('db.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$notification_id = $_POST['notification_id'];

$conn->query("
    UPDATE notifications 
    SET is_read=1 
    WHERE id='$notification_id' 
    AND user_id='$user_id'
");

if ($_SESSION['role'] == 'admin') {
    header("Location: dashboard.php#notifications");
    exit;
}

if ($_SESSION['role'] == 'staff') {
    header("Location: staff_dashboard.php#notifications");
    exit;
}

header("Location: customer_dashboard.php");
exit;
?>