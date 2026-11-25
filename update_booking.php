<?php
session_start();
include('db.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

$booking_id = $_POST['booking_id'];
$service_name = $_POST['service_name'];
$date = $_POST['date'];
$time = $_POST['time'];
$staff_id = $_POST['staff_id'] === "" ? "NULL" : $_POST['staff_id'];
$status = $_POST['status'];
$amount = $_POST['amount'];

// Nếu admin xác nhận đơn thì bắt buộc phải có nhân viên
if ($status == 'confirmed' && $staff_id == "NULL") {
    die("Muốn xác nhận lịch thì phải chọn nhân viên thực hiện.");
}

// Nếu admin xác nhận đơn thì kiểm tra xem khung giờ đó đã có đơn confirmed khác chưa
if ($status == 'confirmed') {
    $check = $conn->query("
        SELECT id FROM bookings
        WHERE staff_id = $staff_id
        AND date = '$date'
        AND time = '$time'
        AND status = 'confirmed'
        AND id != '$booking_id'
    ");

    if (!$check) {
        die("Lỗi kiểm tra trùng lịch: " . $conn->error);
    }

    if ($check->num_rows > 0) {
        die("Khung giờ này đã có đơn khác được xác nhận rồi.");
    }
}

$sql = "UPDATE bookings 
        SET service_name='$service_name',
            date='$date',
            time='$time',
            staff_id=$staff_id,
            status='$status',
            amount='$amount'
        WHERE id='$booking_id'";

if (!$conn->query($sql)) {
    die("Lỗi update booking: " . $conn->error);
}

header("Location: dashboard.php");
exit;
?>