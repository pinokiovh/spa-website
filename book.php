<?php
session_start();
include('db.php');

// Kiểm tra nếu form đã được submit
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION['user_id'];  // Lấy ID của người dùng đã đăng nhập
    $staff_id = 1;  // Tạm thời gán nhân viên đầu tiên (sau này có thể chọn nhân viên từ giao diện)
    $name = $_POST['name'];
    $email = $_POST['email'];
    $date = $_POST['date'];
    $time = $_POST['time'];
    $message = $_POST['message'];

    // Chèn dữ liệu vào bảng bookings
    $sql = "INSERT INTO bookings (user_id, staff_id, name, email, date, time, message) 
            VALUES ('$user_id', '$staff_id', '$name', '$email', '$date', '$time', '$message')";

    if ($conn->query($sql) === TRUE) {
        echo "Đặt lịch thành công!";
    } else {
        echo "Lỗi: " . $conn->error;
    }
}

$conn->close();
?>