<?php
session_start();
include('db.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

$id = $_POST['service_id'] ?? '';

$service_name = trim($_POST['service_name']);
$price = $_POST['price'];
$duration = $_POST['duration'];
$active = $_POST['active'];

// validate đơn giản
if ($service_name == '') {
    die("Tên dịch vụ không hợp lệ");
}

// =======================
// UPDATE
// =======================

if ($id != '') {

    $sql = "
        UPDATE services
        SET
            service_name='$service_name',
            price='$price',
            duration='$duration',
            active='$active'
        WHERE id='$id'
    ";

} else {

    // =======================
    // INSERT
    // =======================

    $sql = "
        INSERT INTO services
        (service_name, price, duration, active)
        VALUES
        ('$service_name', '$price', '$duration', '$active')
    ";
}

if ($conn->query($sql) === TRUE) {

    header("Location: dashboard.php#services");
    exit;

} else {

    echo "Lỗi: " . $conn->error;
}
?>