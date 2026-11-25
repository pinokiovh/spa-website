<?php
session_start();
include('db.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$user = $conn->query("SELECT full_name, phone FROM users WHERE id='$user_id'")->fetch_assoc();
$staffs = $conn->query("SELECT id, full_name, username FROM users WHERE role='staff'");
?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Đặt lịch mới</title>

<style>
body {
    margin:0;
    font-family:Arial, sans-serif;
    background:#f4f6f8;
}

.header {
    background:#2f3a4a;
    color:white;
    padding:18px 30px;
    display:flex;
    justify-content:space-between;
    align-items:center;
}

.container {
    max-width:720px;
    margin:35px auto;
    background:white;
    padding:30px;
    border-radius:18px;
    box-shadow:0 12px 35px rgba(0,0,0,0.1);
}

h2 {
    margin-top:0;
    color:#3b2f2f;
}

.form-group {
    margin-bottom:18px;
}

label {
    display:block;
    font-weight:bold;
    margin-bottom:7px;
    color:#444;
}

input, select, textarea {
    width:100%;
    padding:12px;
    border:1px solid #ddd;
    border-radius:10px;
    font-size:15px;
    box-sizing:border-box;
}

textarea {
    min-height:90px;
}

button {
    width:100%;
    padding:14px;
    border:none;
    border-radius:10px;
    background:#b97861;
    color:white;
    font-size:16px;
    cursor:pointer;
}

button:hover {
    background:#a76550;
}

.back {
    color:white;
    text-decoration:none;
}
</style>
</head>

<body>

<div class="header">
    <div>Xin chào, <?= $user['full_name'] ?></div>
    <a class="back" href="customer_dashboard.php">Quay lại</a>
</div>

<div class="container">
    <h2>Đặt lịch mới</h2>

    <form action="save_booking.php" method="POST">
        <div class="form-group">
            <label>Dịch vụ</label>
            <?php
$services = $conn->query("
    SELECT *
    FROM services
    WHERE active=1
    ORDER BY service_name ASC
");
?>

<select name="service_id" required>
    <option value="">Chọn dịch vụ</option>

    <?php while($service = $services->fetch_assoc()): ?>
        <option value="<?= $service['id'] ?>">
            <?= $service['service_name'] ?>
            - <?= number_format($service['price'],0,',','.') ?>đ
        </option>
    <?php endwhile; ?>
</select>
        </div>

        <div class="form-group">
            <label>Nhân viên mong muốn</label>
            <select name="staff_id" id="staff_id" required>
                <option value="">Chọn nhân viên</option>
                <?php while($staff = $staffs->fetch_assoc()): ?>
                    <option value="<?= $staff['id'] ?>">
                        <?= $staff['full_name'] ?: $staff['username'] ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Ngày đặt lịch</label>
            <input 
                type="date" 
                id="date"
                name="date" 
                min="<?= date('Y-m-d') ?>" 
                max="<?= date('Y-m-d', strtotime('+30 days')) ?>" 
                required
            >
        </div>

        <div class="form-group">
            <label>Giờ còn trống</label>
            <select name="time" id="time" required>
                <option value="">Chọn nhân viên và ngày trước</option>
            </select>
        </div>

        <div class="form-group">
            <label>Ghi chú</label>
            <textarea name="message" placeholder="Ví dụ: da nhạy cảm, muốn tư vấn thêm..."></textarea>
        </div>

        <button type="submit">Xác nhận đặt lịch</button>
    </form>
</div>

<script>
document.getElementById("date").addEventListener("change", loadTimes);
document.getElementById("staff_id").addEventListener("change", loadTimes);

function loadTimes() {
    let date = document.getElementById("date").value;
    let staff_id = document.getElementById("staff_id").value;

    if (!date || !staff_id) return;

    fetch("get_available_times.php?date=" + date + "&staff_id=" + staff_id)
        .then(res => res.text())
        .then(data => {
            document.getElementById("time").innerHTML = data;
        });
}
</script>

</body>
</html>