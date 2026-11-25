<?php
session_start();
include('db.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$id = $_POST['id'];

$conn->query("
    UPDATE bookings 
    SET status='cancelled' 
    WHERE id='$id' 
    AND user_id='$user_id' 
    AND status='pending'
");

header("Location: customer_dashboard.php");
exit;
?>
