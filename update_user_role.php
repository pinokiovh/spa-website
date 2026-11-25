<?php
session_start();
include('db.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

$user_id = $_POST['user_id'];
$role = $_POST['role'];

$sql = "UPDATE users SET role='$role' WHERE id='$user_id'";
$conn->query($sql);

header("Location: dashboard.php");
exit;
?>