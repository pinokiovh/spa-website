<?php
session_start();
include('db.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

$booking_id = $_POST['booking_id'];
$status = $_POST['status'];
$amount = $_POST['amount'];

$sql = "UPDATE bookings SET status='$status', amount='$amount' WHERE id='$booking_id'";
$conn->query($sql);

header("Location: dashboard.php");
exit;
?>