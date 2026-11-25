<?php
session_start();
include('db.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer') {
    header("Location: login.php");
    exit;
}

function statusText($status) {
    if ($status == 'pending') return 'Đang chờ';
    if ($status == 'completed') return 'Đã hoàn thành';
    if ($status == 'cancelled') return 'Đã huỷ';
    return $status;
}

$user_id = $_SESSION['user_id'];

$user = $conn->query("
    SELECT full_name, phone, username, email, created_at 
    FROM users 
    WHERE id='$user_id'
")->fetch_assoc();

$pendingCount = $conn->query("
    SELECT COUNT(*) AS total 
    FROM bookings 
    WHERE user_id='$user_id' AND status='pending'
")->fetch_assoc()['total'];

$completedCount = $conn->query("
    SELECT COUNT(*) AS total 
    FROM bookings 
    WHERE user_id='$user_id' AND status='completed'
")->fetch_assoc()['total'];

$cancelledCount = $conn->query("
    SELECT COUNT(*) AS total 
    FROM bookings 
    WHERE user_id='$user_id' AND status='cancelled'
")->fetch_assoc()['total'];

$nextBooking = $conn->query("
    SELECT b.*, COALESCE(NULLIF(s.full_name, ''), s.username) AS staff_name
    FROM bookings b
    LEFT JOIN users s ON b.staff_id = s.id
    WHERE b.user_id='$user_id' 
    AND b.status='pending'
    AND CONCAT(b.date, ' ', b.time) >= NOW()
    ORDER BY b.date ASC, b.time ASC
    LIMIT 1
")->fetch_assoc();

$active = $conn->query("
    SELECT b.*, COALESCE(NULLIF(s.full_name, ''), s.username) AS staff_name
    FROM bookings b
    LEFT JOIN users s ON b.staff_id = s.id
    WHERE b.user_id='$user_id' AND b.status='pending'
    ORDER BY b.date ASC, b.time ASC
");

$history = $conn->query("
    SELECT b.*, COALESCE(NULLIF(s.full_name, ''), s.username) AS staff_name
    FROM bookings b
    LEFT JOIN users s ON b.staff_id = s.id
    WHERE b.user_id='$user_id' AND b.status != 'pending'
    ORDER BY b.date DESC, b.time DESC
");
?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Trang khách hàng</title>

<style>
* { box-sizing: border-box; }
body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
header { background: #2f3a4a; color: white; padding: 18px 30px; display: flex; justify-content: space-between; align-items: center; }
header h2 { margin: 0; font-size: 22px; }
.header-actions { display: flex; gap: 10px; align-items: center; }
.header-actions button, .header-actions a { color: white; text-decoration: none; border: none; padding: 9px 14px; border-radius: 8px; cursor: pointer; font-size: 14px; }
.info-btn { background: #b97861; }
.logout-btn { background: #d9534f; }
.container { padding: 24px; }
.cards { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 22px; }
.card { background: white; padding: 18px; border-radius: 16px; box-shadow: 0 6px 18px rgba(0,0,0,0.07); }
.card h4 { margin: 0 0 8px; color: #666; font-size: 14px; }
.card p { margin: 0; font-size: 24px; font-weight: bold; }
section { background: white; padding: 20px; border-radius: 16px; margin-bottom: 22px; box-shadow: 0 6px 18px rgba(0,0,0,0.07); }
section h3 { margin-top: 0; }
.cta-box { display: flex; justify-content: space-between; align-items: center; gap: 16px; }
.cta-box p { color: #666; margin: 6px 0 0; }
.btn-main { background: #b97861; color: white; text-decoration: none; border-radius: 10px; padding: 12px 18px; white-space: nowrap; }
.next-box { background: #f7f1ec; border: 1px solid #ead7cc; }
.next-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; }
.next-item { background: white; border-radius: 12px; padding: 12px; }
.next-item span { display: block; color: #666; font-size: 13px; margin-bottom: 5px; }
.table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; table-layout: fixed; }
th, td { padding: 12px 10px; border-bottom: 1px solid #e5e7eb; text-align: left; vertical-align: middle; word-wrap: break-word; }
th { background: #f0f2f5; color: #374151; font-weight: bold; }
.col-service { width: 18%; }
.col-time { width: 16%; }
.col-staff { width: 16%; }
.col-note { width: 24%; }
.col-status { width: 13%; }
.col-action { width: 13%; }
.status { display: inline-block; padding: 5px 9px; border-radius: 999px; font-size: 12px; font-weight: bold; }
.pending { background: #fff4db; color: #b77900; }
.completed { background: #e5f8ec; color: #19703a; }
.cancelled { background: #ffe5e5; color: #b00020; }
button { padding: 9px 13px; border: none; border-radius: 9px; background: #2f3a4a; color: white; cursor: pointer; }
button:hover { background: #1f2937; }
.cancel-btn { background: #d9534f; }
.cancel-btn:hover { background: #b93d39; }
.empty { color: #777; padding: 10px 0; }
.modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.45); align-items: center; justify-content: center; z-index: 999; }
.modal-content { background: white; width: 460px; max-width: calc(100% - 30px); padding: 24px; border-radius: 18px; box-shadow: 0 20px 55px rgba(0,0,0,0.2); }
.modal-content h3 { margin-top: 0; }
.info-row { background: #f7f8fa; padding: 12px; border-radius: 12px; margin-bottom: 10px; }
.info-row span { display: block; color: #666; font-size: 13px; margin-bottom: 4px; }
.modal-actions { display: flex; justify-content: flex-end; margin-top: 18px; }
@media (max-width: 900px) {
    header { flex-direction: column; align-items: flex-start; gap: 12px; }
    .cards { grid-template-columns: 1fr; }
    .cta-box { flex-direction: column; align-items: flex-start; }
    .next-grid { grid-template-columns: 1fr; }
    table { table-layout: auto; min-width: 900px; }
}
</style>
</head>

<body>

<header>
    <h2>Xin chào, <?= $user['full_name'] ?></h2>
    <div class="header-actions">
        <button class="info-btn" onclick="openInfoModal()">Thông tin cá nhân</button>
        <a href="logout.php" class="logout-btn">Đăng xuất</a>
    </div>
</header>

<div class="container">

<div class="cards">
    <div class="card"><h4>Lịch đang chờ</h4><p><?= $pendingCount ?></p></div>
    <div class="card"><h4>Đã hoàn thành</h4><p><?= $completedCount ?></p></div>
    <div class="card"><h4>Đã huỷ</h4><p><?= $cancelledCount ?></p></div>
</div>

<section>
    <div class="cta-box">
        <div>
            <h3>Đặt lịch mới</h3>
            <p>Chọn dịch vụ, nhân viên và khung giờ còn trống phù hợp với bạn.</p>
        </div>
        <a href="booking.php" class="btn-main">Đặt lịch ngay</a>
    </div>
</section>

<section class="next-box">
    <h3>Lịch sắp tới</h3>
    <?php if ($nextBooking): ?>
        <div class="next-grid">
            <div class="next-item"><span>Dịch vụ</span><b><?= $nextBooking['service_name'] ?></b></div>
            <div class="next-item"><span>Thời gian</span><b><?= date('d/m/Y', strtotime($nextBooking['date'])) ?> <?= substr($nextBooking['time'], 0, 5) ?></b></div>
            <div class="next-item"><span>Nhân viên</span><b><?= $nextBooking['staff_name'] ?? 'Chưa có' ?></b></div>
            <div class="next-item"><span>Trạng thái</span><b>Đang chờ</b></div>
        </div>
    <?php else: ?>
        <div class="empty">Bạn chưa có lịch sắp tới.</div>
    <?php endif; ?>
</section>

<section>
    <h3>Lịch đang chờ</h3>
    <div class="table-wrap">
        <table>
            <tr>
                <th class="col-service">Dịch vụ</th>
                <th class="col-time">Thời gian</th>
                <th class="col-staff">Nhân viên</th>
                <th class="col-note">Ghi chú</th>
                <th class="col-status">Trạng thái</th>
                <th class="col-action">Hành động</th>
            </tr>

            <?php if ($active->num_rows == 0): ?>
                <tr><td colspan="6" class="empty">Không có lịch đang chờ.</td></tr>
            <?php endif; ?>

            <?php while($row = $active->fetch_assoc()): ?>
            <tr>
                <td><?= $row['service_name'] ?></td>
                <td><?= date('d/m/Y', strtotime($row['date'])) ?> <?= substr($row['time'], 0, 5) ?></td>
                <td><?= $row['staff_name'] ?? 'Chưa có' ?></td>
                <td><?= $row['message'] ?: 'Không có' ?></td>
                <td><span class="status pending">Đang chờ</span></td>
                <td>
                    <form action="cancel_booking.php" method="POST" onsubmit="return confirm('Bạn chắc chắn muốn huỷ lịch này?');">
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                        <button type="submit" class="cancel-btn">Huỷ</button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</section>

<section>
    <h3>Lịch sử</h3>
    <div class="table-wrap">
        <table>
            <tr>
                <th class="col-service">Dịch vụ</th>
                <th class="col-time">Thời gian</th>
                <th class="col-staff">Nhân viên</th>
                <th class="col-note">Ghi chú</th>
                <th class="col-status">Trạng thái</th>
            </tr>

            <?php if ($history->num_rows == 0): ?>
                <tr><td colspan="5" class="empty">Chưa có lịch sử.</td></tr>
            <?php endif; ?>

            <?php while($row = $history->fetch_assoc()): ?>
            <tr>
                <td><?= $row['service_name'] ?></td>
                <td><?= date('d/m/Y', strtotime($row['date'])) ?> <?= substr($row['time'], 0, 5) ?></td>
                <td><?= $row['staff_name'] ?? 'Chưa có' ?></td>
                <td><?= $row['message'] ?: 'Không có' ?></td>
                <td><span class="status <?= $row['status'] ?>"><?= statusText($row['status']) ?></span></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</section>

</div>

<div id="infoModal" class="modal">
    <div class="modal-content">
        <h3>Thông tin cá nhân</h3>

        <div class="info-row"><span>Họ tên</span><b><?= $user['full_name'] ?></b></div>
        <div class="info-row"><span>Tài khoản</span><b><?= $user['username'] ?></b></div>
        <div class="info-row"><span>Số điện thoại</span><b><?= $user['phone'] ?? 'Chưa có' ?></b></div>
        <div class="info-row"><span>Email</span><b><?= $user['email'] ?? 'Chưa có' ?></b></div>
        <div class="info-row"><span>Ngày tạo tài khoản</span><b><?= $user['created_at'] ?></b></div>

        <div class="modal-actions">
            <button onclick="closeInfoModal()">Đóng</button>
        </div>
    </div>
</div>

<script>
function openInfoModal() {
    document.getElementById('infoModal').style.display = 'flex';
}

function closeInfoModal() {
    document.getElementById('infoModal').style.display = 'none';
}

window.onclick = function(event) {
    const modal = document.getElementById('infoModal');
    if (event.target === modal) {
        closeInfoModal();
    }
}
</script>

</body>
</html>
