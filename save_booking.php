<?php
session_start();
include('db.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$user = $conn->query("SELECT full_name, phone FROM users WHERE id='$user_id'")->fetch_assoc();

$service_id = $_POST['service_id'];

$service = $conn->query("
    SELECT *
    FROM services
    WHERE id='$service_id'
    AND active=1
")->fetch_assoc();

if (!$service) {
    die("Dịch vụ không tồn tại");
}

$service_name = $service['service_name'];
$service_price = $service['price'];
$staff_id = $_POST['staff_id'];
$date = $_POST['date'];
$time = $_POST['time'];
$message = $_POST['message'];

// ===== VALIDATION =====

// Chỉ cho đặt từ hôm nay đến 30 ngày sau
$today = date('Y-m-d');
$max = date('Y-m-d', strtotime('+30 days'));

if ($date < $today || $date > $max) {
    die("Ngày không hợp lệ");
}

// Chỉ cho đặt trong giờ làm việc 07:30 - 22:30
$time_check = strtotime($time);

if ($time_check < strtotime("07:30") || $time_check > strtotime("22:30")) {
    die("Giờ không hợp lệ");
}

// Chỉ cho đặt theo slot 30 phút
$minutes = date('i', $time_check);

if ($minutes != "00" && $minutes != "30") {
    die("Khung giờ không hợp lệ");
}

// Chặn trùng lịch: chỉ chặn đơn đã được xác nhận
$check = $conn->query("
    SELECT id FROM bookings 
    WHERE staff_id='$staff_id' 
    AND date='$date' 
    AND TIME_FORMAT(time, '%H:%i')='$time'
    AND status='confirmed'
");

if (!$check) {
    die("Lỗi kiểm tra trùng lịch: " . $conn->error);
}

if ($check->num_rows > 0) {
    echo "Khung giờ này đã có người đặt. Vui lòng quay lại chọn giờ khác.";
    exit;
}

$sql = "INSERT INTO bookings 
(user_id, staff_id, name, email, service_name, service_price, date, time, message, status, amount)
        VALUES 
(
'$user_id',
'$staff_id',
'{$user['full_name']}',
'{$user['phone']}',
'$service_name',
'$service_price',
'$date',
'$time',
'$message',
'pending',
'$service_price'
)

if ($conn->query($sql) === TRUE) {

    $booking_id = $conn->insert_id;

    $title = "Có lịch hẹn mới";
    $noti_message = "Khách hàng {$user['full_name']} vừa đặt lịch dịch vụ $service_name vào ngày $date lúc $time.";

    $title = $conn->real_escape_string($title);
    $noti_message = $conn->real_escape_string($noti_message);

    // Gửi thông báo cho toàn bộ admin
    $admins = $conn->query("SELECT id FROM users WHERE role='admin'");
    while ($admin = $admins->fetch_assoc()) {
        $admin_id = $admin['id'];

        $conn->query("
            INSERT INTO notifications (user_id, booking_id, title, message)
            VALUES ('$admin_id', '$booking_id', '$title', '$noti_message')
        ");
    }

    // Gửi thông báo cho staff được khách chọn
    $conn->query("
        INSERT INTO notifications (user_id, booking_id, title, message)
        VALUES ('$staff_id', '$booking_id', '$title', '$noti_message')
    ");

    header("Location: customer_dashboard.php");
    exit;

} else {
    echo "Lỗi: " . $conn->error;
}
?>