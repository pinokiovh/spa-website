<?php
session_start();
include('db.php');

// Kiểm tra đăng nhập (chỉ admin mới có quyền truy cập)
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

// Hiển thị danh sách lịch hẹn
$sql = "SELECT b.id, b.name, b.email, b.date, b.time, b.status, u.username AS staff_name
        FROM bookings b
        JOIN users u ON b.staff_id = u.id
        ORDER BY b.date DESC";
$result = $conn->query($sql);

echo "<h2>Quản lý Lịch Hẹn</h2>";
echo "<table><tr><th>ID</th><th>Tên</th><th>Email</th><th>Ngày</th><th>Giờ</th><th>Trạng Thái</th><th>Nhân Viên</th></tr>";

while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['id'] . "</td>";
    echo "<td>" . $row['name'] . "</td>";
    echo "<td>" . $row['email'] . "</td>";
    echo "<td>" . $row['date'] . "</td>";
    echo "<td>" . $row['time'] . "</td>";
    echo "<td>" . $row['status'] . "</td>";
    echo "<td>" . $row['staff_name'] . "</td>";
    echo "</tr>";
}
echo "</table>";

$conn->close();
?>