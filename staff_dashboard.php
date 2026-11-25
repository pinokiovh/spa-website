<?php
session_start();
include('db.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'staff') {
    header("Location: login.php");
    exit;
}

function money($value) {
    return number_format($value ?? 0, 0, ',', '.') . 'đ';
}

function statusText($status) {
    if ($status == 'pending') return 'Đang chờ';
    if ($status == 'confirmed') return 'Đã xác nhận';
    if ($status == 'completed') return 'Đã hoàn thành';
    if ($status == 'cancelled') return 'Đã huỷ';
    return $status;
}

$staff_id = $_SESSION['user_id'];
$unreadNotifications = $conn->query("
    SELECT COUNT(*) AS total 
    FROM notifications 
    WHERE user_id='$staff_id' AND is_read=0
")->fetch_assoc()['total'];

$notifications = $conn->query("
    SELECT n.*, b.date, b.time, b.service_name, b.status
    FROM notifications n
    LEFT JOIN bookings b ON n.booking_id = b.id
    WHERE n.user_id='$staff_id'
    ORDER BY n.created_at DESC
    LIMIT 20
");
$today = date('Y-m-d');

$fromDate = $_GET['from_date'] ?? date('Y-m-01');
$toDate = $_GET['to_date'] ?? date('Y-m-d');
$statusFilter = $_GET['status'] ?? 'all';

$staff = $conn->query("SELECT full_name, username, phone, role FROM users WHERE id='$staff_id'")->fetch_assoc();
$staffName = ($staff['full_name'] ?? '') ?: $staff['username'];

$todayJobs = $conn->query("SELECT COUNT(*) AS total FROM bookings WHERE staff_id='$staff_id' AND date='$today'")->fetch_assoc()['total'];
$pending = $conn->query("SELECT COUNT(*) AS total FROM bookings WHERE staff_id='$staff_id' AND status='pending'")->fetch_assoc()['total'];
$completed = $conn->query("SELECT COUNT(*) AS total FROM bookings WHERE staff_id='$staff_id' AND status='completed'")->fetch_assoc()['total'];

$newJobs = $conn->query("
    SELECT COUNT(*) AS total 
    FROM bookings 
    WHERE staff_id='$staff_id' 
    AND status='pending'
")->fetch_assoc()['total'];

$todayIncome = $conn->query("
    SELECT SUM(amount * staff_percent / 100) AS total 
    FROM bookings 
    WHERE staff_id='$staff_id' AND status='completed' AND date='$today'
")->fetch_assoc()['total'] ?? 0;

$filteredIncome = $conn->query("
    SELECT SUM(amount * staff_percent / 100) AS total 
    FROM bookings 
    WHERE staff_id='$staff_id' 
    AND status='completed' 
    AND date BETWEEN '$fromDate' AND '$toDate'
")->fetch_assoc()['total'] ?? 0;

$todayList = $conn->query("
    SELECT * FROM bookings 
    WHERE staff_id='$staff_id' AND date='$today'
    ORDER BY time ASC
");

$statusCondition = "";
if ($statusFilter != 'all') {
    $statusCondition = "AND status='$statusFilter'";
}

$allJobs = $conn->query("
    SELECT * FROM bookings 
    WHERE staff_id='$staff_id'
    $statusCondition
    ORDER BY date DESC, time DESC
");

$incomeHistory = $conn->query("
    SELECT name, email, service_name, date, time, amount, staff_percent,
    (amount * staff_percent / 100) AS income
    FROM bookings
    WHERE staff_id='$staff_id' 
    AND status='completed'
    AND date BETWEEN '$fromDate' AND '$toDate'
    ORDER BY date DESC, time DESC
");
?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Staff Dashboard</title>

<style>
* { box-sizing: border-box; }
body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
header { background: #2f3a4a; color: white; padding: 18px 30px; display: flex; justify-content: space-between; align-items: center; }
header h2 { margin: 0; }
header a { color: white; text-decoration: none; background: #d9534f; padding: 9px 14px; border-radius: 8px; }
.container { padding: 24px; }
.alert { background: #fff4db; color: #9a6400; padding: 14px 18px; border-radius: 12px; margin-bottom: 20px; font-weight: bold; }
.cards { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 22px; }
.card { background: white; padding: 18px; border-radius: 16px; box-shadow: 0 6px 18px rgba(0,0,0,0.07); }
.card h4 { margin: 0 0 8px; color: #666; font-size: 14px; }
.card p { margin: 0; font-size: 24px; font-weight: bold; }
section { background: white; padding: 20px; border-radius: 16px; margin-bottom: 22px; box-shadow: 0 6px 18px rgba(0,0,0,0.07); }
section h3 { margin-top: 0; }
.profile-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; }
.profile-item { background: #f7f8fa; padding: 12px; border-radius: 12px; }
.profile-item span { display: block; color: #666; font-size: 13px; margin-bottom: 5px; }
.filter-row { display: flex; gap: 12px; align-items: end; flex-wrap: wrap; margin-bottom: 15px; }
.field label { display: block; font-size: 13px; color: #555; margin-bottom: 5px; }
input, select { padding: 9px 10px; border: 1px solid #d6dbe2; border-radius: 9px; }
button { padding: 9px 13px; border: none; border-radius: 9px; background: #2f3a4a; color: white; cursor: pointer; }
button:hover { background: #1f2937; }
.table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; table-layout: fixed; }
th, td { padding: 12px 10px; border-bottom: 1px solid #e5e7eb; text-align: left; vertical-align: middle; word-wrap: break-word; }
th { background: #f0f2f5; color: #374151; font-weight: bold; }
.col-name { width: 16%; }
.col-phone { width: 13%; }
.col-time { width: 12%; }
.col-service { width: 17%; }
.col-note { width: 20%; }
.col-status { width: 11%; }
.col-action { width: 11%; }
.status { display: inline-block; padding: 5px 9px; border-radius: 999px; font-size: 12px; font-weight: bold; }
.pending { background: #fff4db; color: #b77900; }
.completed { background: #e5f8ec; color: #19703a; }
.cancelled { background: #ffe5e5; color: #b00020; }
.quick-links a { display: inline-block; text-decoration: none; color: white; background: #b97861; padding: 7px 10px; border-radius: 8px; margin-right: 6px; font-size: 13px; }
.empty { color: #777; padding: 10px 0; }
@media (max-width: 1000px) {
    .cards, .profile-grid { grid-template-columns: repeat(2, 1fr); }
    table { table-layout: auto; min-width: 980px; }
.confirmed { background: #e5f0ff; color: #1d4ed8; }
.notification-list { display: grid; gap: 12px; }
.notification-item { display: flex; gap: 14px; padding: 14px; border-radius: 14px; background: #f7f8fa; border: 1px solid #e5e7eb; }
.notification-item.unread { background: #fff7ed; border-color: #f3c78a; }
.notification-icon { width: 42px; height: 42px; border-radius: 12px; background: #b97861; color: white; display: flex; align-items: center; justify-content: center; font-weight: bold; flex-shrink: 0; }
.notification-content h4 { margin: 0 0 5px; }
.notification-content p { margin: 0 0 6px; color: #555; line-height: 1.45; }
.notification-time { font-size: 13px; color: #888; }
}
</style>
</head>

<body>

<header>
    <h2>Xin chào, <?= $staffName ?></h2>
    <a href="logout.php">Đăng xuất</a>
</header>

<div class="container">

<?php if ($newJobs > 0): ?>
    <div class="alert">Bạn có <?= $newJobs ?> lịch đang chờ xử lý.</div>
<?php endif; ?>
<section id="notifications">
    <h3>Thông báo mới nhận <?= $unreadNotifications > 0 ? "($unreadNotifications)" : "" ?></h3>

    <div class="notification-list">
        <?php if ($notifications->num_rows == 0): ?>
            <p class="empty">Chưa có thông báo nào.</p>
        <?php endif; ?>

        <?php while ($noti = $notifications->fetch_assoc()): ?>
            <div class="notification-item <?= $noti['is_read'] == 0 ? 'unread' : '' ?>">
                <div class="notification-icon">!</div>

                <div class="notification-content">
                    <h4><?= $noti['title'] ?></h4>
                    <p><?= $noti['message'] ?></p>

                    <?php if (!empty($noti['booking_id'])): ?>
                        <p>
                            Đơn #<?= $noti['booking_id'] ?> —
                            <?= $noti['service_name'] ?? '' ?>
                            <?php if (!empty($noti['date'])): ?>
                                vào <?= date('d/m/Y', strtotime($noti['date'])) ?> lúc <?= substr($noti['time'], 0, 5) ?>
                            <?php endif; ?>
                        </p>
                    <?php endif; ?>

                    <div class="notification-time">
                        <?= date('d/m/Y H:i', strtotime($noti['created_at'])) ?>
                    </div>

                    <?php if ($noti['is_read'] == 0): ?>
                        <form action="mark_notification_read.php" method="POST" style="margin-top:8px;">
                            <input type="hidden" name="notification_id" value="<?= $noti['id'] ?>">
                            <button type="submit">Đánh dấu đã đọc</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</section>

<div class="cards">
    <div class="card"><h4>Khách hôm nay</h4><p><?= $todayJobs ?></p></div>
    <div class="card"><h4>Đang chờ</h4><p><?= $pending ?></p></div>
    <div class="card"><h4>Đã hoàn thành</h4><p><?= $completed ?></p></div>
    <div class="card"><h4>Thu nhập hôm nay</h4><p><?= money($todayIncome) ?></p></div>
</div>

<section>
    <h3>Hồ sơ nhân viên</h3>
    <div class="profile-grid">
        <div class="profile-item"><span>Họ tên</span><b><?= $staffName ?></b></div>
        <div class="profile-item"><span>Tài khoản</span><b><?= $staff['username'] ?></b></div>
        <div class="profile-item"><span>Số điện thoại</span><b><?= $staff['phone'] ?? 'Chưa có' ?></b></div>
        <div class="profile-item"><span>Vai trò</span><b>Nhân viên chăm sóc</b></div>
    </div>
</section>

<section>
    <h3>Lịch hôm nay theo timeline</h3>
    <div class="table-wrap">
        <table>
            <tr>
                <th class="col-time">Giờ</th>
                <th class="col-name">Khách</th>
                <th class="col-phone">Liên hệ</th>
                <th class="col-service">Dịch vụ</th>
                <th class="col-note">Ghi chú</th>
                <th class="col-status">Trạng thái</th>
                <th class="col-action">Hành động</th>
            </tr>

            <?php if ($todayList->num_rows == 0): ?>
                <tr><td colspan="7" class="empty">Hôm nay chưa có lịch.</td></tr>
            <?php endif; ?>

            <?php while($row = $todayList->fetch_assoc()): ?>
            <tr>
                <td><?= substr($row['time'], 0, 5) ?></td>
                <td><?= $row['name'] ?></td>
                <td>
                    <?= $row['email'] ?><br>
                    <?php if (!empty($row['email'])): ?>
                        <div class="quick-links"><a href="mailto:<?= $row['email'] ?>">Email</a></div>
                    <?php endif; ?>
                </td>
                <td><?= $row['service_name'] ?></td>
                <td><?= $row['message'] ?: 'Không có' ?></td>
                <td><span class="status <?= $row['status'] ?>"><?= statusText($row['status']) ?></span></td>
                <td>
                    <?php if ($row['status'] == 'pending'): ?>
                        <form action="update_staff_job.php" method="POST" onsubmit="return confirm('Xác nhận đã hoàn thành lịch này?');">
                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                            <button type="submit">Hoàn thành</button>
                        </form>
                    <?php else: ?>
                        —
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</section>

<section>
    <h3>Danh sách công việc</h3>
    <form method="GET" class="filter-row">
        <div class="field">
            <label>Trạng thái</label>
            <select name="status">
                <option value="all" <?= $statusFilter == 'all' ? 'selected' : '' ?>>Tất cả</option>
                <option value="pending" <?= $statusFilter == 'pending' ? 'selected' : '' ?>>Đang chờ</option>
                <option value="completed" <?= $statusFilter == 'completed' ? 'selected' : '' ?>>Đã hoàn thành</option>
                <option value="cancelled" <?= $statusFilter == 'cancelled' ? 'selected' : '' ?>>Đã huỷ</option>
            </select>
        </div>
        <button type="submit">Lọc</button>
    </form>

    <div class="table-wrap">
        <table>
            <tr>
                <th class="col-name">Khách</th>
                <th class="col-phone">Liên hệ</th>
                <th class="col-time">Thời gian</th>
                <th class="col-service">Dịch vụ</th>
                <th class="col-note">Ghi chú</th>
                <th class="col-status">Trạng thái</th>
            </tr>

            <?php if ($allJobs->num_rows == 0): ?>
                <tr><td colspan="6" class="empty">Không có công việc phù hợp.</td></tr>
            <?php endif; ?>

            <?php while($row = $allJobs->fetch_assoc()): ?>
            <tr>
                <td><?= $row['name'] ?></td>
                <td><?= $row['email'] ?></td>
                <td><?= date('d/m/Y', strtotime($row['date'])) ?> <?= substr($row['time'], 0, 5) ?></td>
                <td><?= $row['service_name'] ?></td>
                <td><?= $row['message'] ?: 'Không có' ?></td>
                <td><span class="status <?= $row['status'] ?>"><?= statusText($row['status']) ?></span></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</section>

<section>
    <h3>Thu nhập của bạn</h3>
    <form method="GET" class="filter-row">
        <input type="hidden" name="status" value="<?= $statusFilter ?>">
        <div class="field"><label>Từ ngày</label><input type="date" name="from_date" value="<?= $fromDate ?>"></div>
        <div class="field"><label>Đến ngày</label><input type="date" name="to_date" value="<?= $toDate ?>"></div>
        <button type="submit">Lọc thu nhập</button>
    </form>

    <div class="card" style="margin-bottom:15px;">
        <h4>Tổng thu nhập trong khoảng đã chọn</h4>
        <p><?= money($filteredIncome) ?></p>
    </div>

    <div class="table-wrap">
        <table>
            <tr>
                <th>Ngày</th>
                <th>Khách</th>
                <th>Dịch vụ</th>
                <th>Doanh thu</th>
                <th>% Staff</th>
                <th>Thu nhập</th>
            </tr>

            <?php if ($incomeHistory->num_rows == 0): ?>
                <tr><td colspan="6" class="empty">Chưa có thu nhập trong khoảng này.</td></tr>
            <?php endif; ?>

            <?php while($row = $incomeHistory->fetch_assoc()): ?>
            <tr>
                <td><?= date('d/m/Y', strtotime($row['date'])) ?> <?= substr($row['time'], 0, 5) ?></td>
                <td><?= $row['name'] ?></td>
                <td><?= $row['service_name'] ?></td>
                <td><?= money($row['amount']) ?></td>
                <td><?= $row['staff_percent'] ?>%</td>
                <td><?= money($row['income']) ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</section>

</div>
</body>
</html>
