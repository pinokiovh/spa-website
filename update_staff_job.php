<?php
session_start();
include('db.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'staff') {
    header("Location: login.php");
    exit;
}

$staff_id = $_SESSION['user_id'];
$id = $_POST['id'];

$conn->query("
    UPDATE bookings 
    SET status='completed' 
    WHERE id='$id' AND staff_id='$staff_id'
");

header("Location: staff_dashboard.php");
exit;
?>
