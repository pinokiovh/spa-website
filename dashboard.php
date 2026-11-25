<?php
session_start();
include('db.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

function money($value) {
    return number_format($value ?? 0, 0, ',', '.') . 'đ';
}

function statusText($status) {
    if ($status == 'pending') return 'Chờ xác nhận';
    if ($status == 'confirmed') return 'Đã xác nhận';
    if ($status == 'completed') return 'Đã hoàn thành';
    if ($status == 'cancelled') return 'Đã huỷ';
    return $status;
}

$fromDate = $_GET['from_date'] ?? date('Y-01-01');
$toDate = $_GET['to_date'] ?? date('Y-m-d');
$admin_id = $_SESSION['user_id'];

$unreadNotifications = $conn->query("
    SELECT COUNT(*) AS total 
    FROM notifications 
    WHERE user_id='$admin_id' AND is_read=0
")->fetch_assoc()['total'];

$notifications = $conn->query("
    SELECT 
    n.*, 
    b.date, 
    b.time, 
    b.service_name, 
    b.status,
    b.name AS customer_name,
    b.email,
    b.amount
    FROM notifications n
    LEFT JOIN bookings b ON n.booking_id = b.id
    WHERE n.user_id='$admin_id'
    ORDER BY n.created_at DESC
    LIMIT 20
");

$totalBookings = $conn->query("SELECT COUNT(*) AS total FROM bookings")->fetch_assoc()['total'];
$pendingBookings = $conn->query("SELECT COUNT(*) AS total FROM bookings WHERE status='pending'")->fetch_assoc()['total'];
$completedBookings = $conn->query("SELECT COUNT(*) AS total FROM bookings WHERE status='completed'")->fetch_assoc()['total'];
$totalCustomers = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role='customer'")->fetch_assoc()['total'];
$totalRevenue = $conn->query("SELECT SUM(amount) AS total FROM bookings WHERE status='completed'")->fetch_assoc()['total'] ?? 0;

$staffOptions = [];
$staffList = $conn->query("SELECT id, username, full_name FROM users WHERE role='staff' ORDER BY username ASC");
while ($staff = $staffList->fetch_assoc()) {
    $staffOptions[] = $staff;
}

$revenueByStaff = [];
$staffRevenueResult = $conn->query("
    SELECT 
        u.id,
        COALESCE(NULLIF(u.full_name, ''), u.username) AS staff_name,
        SUM(CASE WHEN b.status='completed' THEN b.amount ELSE 0 END) AS revenue
    FROM users u
    LEFT JOIN bookings b 
        ON b.staff_id = u.id 
        AND b.date BETWEEN '$fromDate' AND '$toDate'
    WHERE u.role='staff'
    GROUP BY u.id, staff_name
    ORDER BY revenue DESC
");

$maxRevenue = 0;
$totalFilteredRevenue = 0;

while ($row = $staffRevenueResult->fetch_assoc()) {
    $row['revenue'] = $row['revenue'] ?? 0;
    $totalFilteredRevenue += $row['revenue'];
    if ($row['revenue'] > $maxRevenue) {
        $maxRevenue = $row['revenue'];
    }
    $revenueByStaff[] = $row;
}

$bookingGroups = [
    'pending' => $conn->query("
        SELECT b.*, s.username AS staff_username, s.full_name AS staff_full_name
        FROM bookings b
        LEFT JOIN users s ON b.staff_id = s.id
        WHERE b.status='pending'
        ORDER BY ABS(TIMESTAMPDIFF(MINUTE, NOW(), CONCAT(b.date, ' ', b.time))) ASC
    "),
    'confirmed' => $conn->query("
        SELECT b.*, s.username AS staff_username, s.full_name AS staff_full_name
        FROM bookings b
        LEFT JOIN users s ON b.staff_id = s.id
        WHERE b.status='confirmed'
        ORDER BY b.date ASC, b.time ASC
    "),
    'completed' => $conn->query("
        SELECT b.*, s.username AS staff_username, s.full_name AS staff_full_name
        FROM bookings b
        LEFT JOIN users s ON b.staff_id = s.id
        WHERE b.status='completed'
        ORDER BY b.date DESC, b.time DESC
    "),
    'cancelled' => $conn->query("
        SELECT b.*, s.username AS staff_username, s.full_name AS staff_full_name
        FROM bookings b
        LEFT JOIN users s ON b.staff_id = s.id
        WHERE b.status='cancelled'
        ORDER BY b.date DESC, b.time DESC
    ")
];

$userGroups = [
    'admin' => $conn->query("
        SELECT u.*, 0 AS revenue
        FROM users u
        WHERE u.role='admin'
        ORDER BY u.created_at DESC
    "),
    'staff' => $conn->query("
        SELECT 
            u.*,
            SUM(CASE WHEN b.status='completed' THEN b.amount ELSE 0 END) AS revenue
        FROM users u
        LEFT JOIN bookings b ON b.staff_id = u.id
        WHERE u.role='staff'
        GROUP BY u.id
        ORDER BY revenue DESC
    "),
    'customer' => $conn->query("
        SELECT 
            u.*,
            SUM(CASE WHEN b.status='completed' THEN b.amount ELSE 0 END) AS revenue
        FROM users u
        LEFT JOIN bookings b ON b.user_id = u.id
        WHERE u.role='customer'
        GROUP BY u.id
        ORDER BY u.created_at DESC
    ")
];
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Admin Panel - Spa</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
        .app { display: flex; min-height: 100vh; }
        .sidebar { width: 245px; background: #243142; color: white; padding: 22px 18px; position: fixed; top: 0; bottom: 0; left: 0; }
        .brand { font-size: 21px; font-weight: bold; margin-bottom: 30px; }
        .menu a { display: block; color: #dbe3ee; text-decoration: none; padding: 12px 14px; border-radius: 10px; margin-bottom: 8px; }
        .menu a:hover { background: #34465c; color: white; }
        .logout { position: absolute; bottom: 22px; left: 18px; right: 18px; background: #d9534f; color: white !important; text-align: center; }
        .main { margin-left: 245px; padding: 26px; width: calc(100% - 245px); }
        .topbar { margin-bottom: 22px; }
        .topbar h1 { margin: 0; font-size: 26px; }
        .topbar p { margin: 6px 0 0; color: #666; }
        .cards { display: grid; grid-template-columns: repeat(5, 1fr); gap: 15px; margin-bottom: 24px; }
        .card { background: white; padding: 18px; border-radius: 16px; box-shadow: 0 6px 18px rgba(0,0,0,0.07); }
        .card h3 { margin: 0 0 8px; font-size: 14px; color: #666; }
        .card p { margin: 0; font-size: 24px; font-weight: bold; color: #1f2937; }
        .panel { background: white; border-radius: 18px; padding: 22px; margin-bottom: 26px; box-shadow: 0 6px 18px rgba(0,0,0,0.07); }
        .panel h2 { margin-top: 0; }
        .filter-row { display: flex; gap: 12px; align-items: end; margin-bottom: 20px; flex-wrap: wrap; }
        .field label { display: block; font-size: 13px; color: #555; margin-bottom: 5px; }
        input, select { padding: 9px 10px; border: 1px solid #d6dbe2; border-radius: 9px; }
        button { padding: 9px 14px; border: none; border-radius: 9px; background: #2f3a4a; color: white; cursor: pointer; }
        button:hover { background: #1f2937; }
        .btn-soft { background: #eef2f7; color: #222; }
        .btn-soft:hover { background: #dbe3ee; }
        .revenue-total { font-size: 18px; margin-bottom: 18px; padding: 14px; background: #f7f1ec; border-radius: 12px; }
        .bar-list { display: grid; gap: 12px; }
        .bar-item { display: grid; grid-template-columns: 190px 1fr 130px; align-items: center; gap: 12px; }
        .bar-wrap { background: #eef2f7; border-radius: 999px; overflow: hidden; height: 18px; }
        .bar { height: 100%; background: #b97861; border-radius: 999px; }
        details { border: 1px solid #e5e7eb; border-radius: 14px; margin-bottom: 14px; overflow: hidden; }
        summary { padding: 15px 18px; cursor: pointer; font-weight: bold; background: #f7f8fa; }
        table { width: 100%; border-collapse: collapse; background: white; }
        th, td { padding: 11px; border-bottom: 1px solid #e5e7eb; text-align: left; font-size: 14px; vertical-align: middle; }
        th { background: #f0f2f5; color: #374151; }
        .status { display: inline-block; padding: 5px 9px; border-radius: 999px; font-size: 12px; font-weight: bold; }
        .pending { background: #fff4db; color: #b77900; }
        .confirmed { background: #e5f0ff; color: #1d4ed8; }
        .completed { background: #e5f8ec; color: #19703a; }
        .cancelled { background: #ffe5e5; color: #b00020; }
        .modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.45); align-items: center; justify-content: center; z-index: 999; }
        .modal-content { background: white; width: 520px; max-width: calc(100% - 30px); padding: 24px; border-radius: 18px; box-shadow: 0 20px 55px rgba(0,0,0,0.2); }
        .modal-content h3 { margin-top: 0; }
        .modal-grid { display: grid; gap: 14px; }
        .modal-actions { display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px; }
        
        @media (max-width: 1100px) {
    .cards { grid-template-columns: repeat(2, 1fr); }
    .bar-item { grid-template-columns: 1fr; }
    .sidebar { position: static; width: 100%; }
    .main { margin-left: 0; width: 100%; }
    .app { display: block; }
}

/* ===== NOTIFICATION ===== */

.notification-list {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.notification-item {
    display: flex;
    align-items: flex-start;
    gap: 16px;

    padding: 18px;
    border-radius: 16px;

    background: #f8f8f8;

    border: 1px solid #ececec;

    transition: 0.25s;
}

.notification-item:hover {
    transform: translateY(-2px);
}

.notification-item.unread {
    background: #ececec;
    border-left: 6px solid #ee4d2d;
}

.notification-item.read {
    background: white;
    border-left: 6px solid transparent;
}

.notification-icon {
    width: 52px;
    height: 52px;

    border-radius: 14px;

    background: #ee4d2d;
    color: white;

    display: flex;
    align-items: center;
    justify-content: center;

    font-size: 22px;
    font-weight: bold;

    flex-shrink: 0;
}

.notification-content {
    flex: 1;
}

.notification-content h4 {
    margin: 0 0 8px;
    font-size: 18px;
}

.notification-content p {
    margin: 0 0 8px;
    color: #555;
    line-height: 1.6;
}

.notification-time {
    font-size: 13px;
    color: #999;
    margin-top: 10px;
}

.notification-actions {
    margin-top: 12px;
}

.notification-actions button {
    .btn-soft {
    background: #ee4d2d;
    color: white;
    border: none;
    padding: 8px 14px;
    border-radius: 10px;
    cursor: pointer;
}

.notification-actions button:hover {
    background: #d73211;
}
    </style>
</head>
<body>

<div class="app">
    <aside class="sidebar">
        <div class="brand">Admin Panel Spa</div>
        <div class="menu">
            <a href="#dashboard">Dashboard</a>
            <a href="#notifications">
    Thông báo <?= $unreadNotifications > 0 ? "($unreadNotifications)" : "" ?>
            </a>
            <a href="#revenue">Doanh thu</a>
            <a href="#bookings">Lịch hẹn</a>
            <a href="#users">Người dùng</a>
            <a href="#services">Dịch vụ</a>
            <a href="logout.php" class="logout">Đăng xuất</a>
        </div>
    </aside>

    <main class="main">
        <div id="dashboard" class="topbar">
            <h1>Dashboard quản trị</h1>
            <p>Theo dõi tình hình lịch hẹn, doanh thu và người dùng trong hệ thống.</p>
        </div>

        <div class="cards">
            <div class="card"><h3>Tổng lịch hẹn</h3><p><?= $totalBookings ?></p></div>
            <div class="card"><h3>Đang chờ</h3><p><?= $pendingBookings ?></p></div>
            <div class="card"><h3>Đã hoàn thành</h3><p><?= $completedBookings ?></p></div>
            <div class="card"><h3>Tổng khách hàng</h3><p><?= $totalCustomers ?></p></div>
            <div class="card"><h3>Doanh thu</h3><p><?= money($totalRevenue) ?></p></div>
        </div>
        <section id="notifications" class="panel">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
    <h2 style="margin:0;">Thông báo mới nhận</h2>

        <form action="mark_all_notifications.php" method="POST"
            onsubmit="markAllAsRead()">
            <button type="submit" class="btn-soft">
                Đánh dấu đã đọc tất cả
            </button>
        </form>
    </div>

    <div class="notification-list">
        <?php if ($notifications->num_rows == 0): ?>
            <p>Chưa có thông báo nào.</p>
        <?php endif; ?>

        <?php while ($noti = $notifications->fetch_assoc()): ?>
            <div class="notification-item <?= $noti['is_read'] == 0 ? 'unread' : 'read' ?>">
                <div class="notification-icon">🔔</div>

                <div class="notification-content">

    <h4>
        <?= $noti['title'] ?>
    </h4>

    <p>
    🔔 <b><?= $noti['customer_name'] ?? 'Khách hàng' ?></b>
    vừa đặt lịch
    <b><?= $noti['service_name'] ?? '' ?></b>
    </p>

    <p>
    📅 <?= substr($noti['time'], 0, 5) ?>
    - <?= date('d/m/Y', strtotime($noti['date'])) ?>
    </p>

<button
    type="button"
    class="btn-soft"
    onclick="openNotificationDetail(
    this.closest('.notification-item'),
        '<?= addslashes($noti['customer_name'] ?? 'Khách hàng') ?>',
        '<?= addslashes($noti['service_name'] ?? '') ?>',
        '<?= addslashes($noti['email'] ?? '') ?>',
        '<?= addslashes($noti['phone'] ?? '') ?>',
        '<?= date('d/m/Y', strtotime($noti['date'] ?? '')) ?>',
        '<?= substr($noti['time'] ?? '', 0, 5) ?>',
        '<?= money($noti['amount'] ?? 0) ?>'
    )"
>
    Xem chi tiết
</button>

<?php if ($noti['is_read'] == 0): ?>
    <div class="notification-actions">
        <form action="mark_notification_read.php" method="POST">
            <input type="hidden" name="notification_id" value="<?= $noti['id'] ?>">

            <button type="submit">
                Đánh dấu đã đọc
            </button>
        </form>
    </div>
<?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</section>

        <section id="revenue" class="panel">
            <h2>Doanh thu</h2>

            <form method="GET" class="filter-row">
                <div class="field">
                    <label>Tổng doanh thu tính từ</label>
                    <input type="date" name="from_date" value="<?= $fromDate ?>">
                </div>
                <div class="field">
                    <label>Đến ngày</label>
                    <input type="date" name="to_date" value="<?= $toDate ?>">
                </div>
                <button type="submit">Lọc doanh thu</button>
            </form>

            <div class="revenue-total">
                <b>Tổng doanh thu tính từ <?= date('d/m/Y', strtotime($fromDate)) ?> đến <?= date('d/m/Y', strtotime($toDate)) ?>:</b>
                <?= money($totalFilteredRevenue) ?>
            </div>

            <div class="bar-list">
                <?php foreach ($revenueByStaff as $staff): ?>
                    <?php $percent = $maxRevenue > 0 ? ($staff['revenue'] / $maxRevenue) * 100 : 0; ?>
                    <div class="bar-item">
                        <strong><?= $staff['staff_name'] ?></strong>
                        <div class="bar-wrap"><div class="bar" style="width: <?= $percent ?>%;"></div></div>
                        <span><?= money($staff['revenue']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section id="bookings" class="panel">
            <h2>Quản lý lịch hẹn</h2>

            <?php
                $bookingTitles = [
                    'pending' => 'Chờ xác nhận',
                    'confirmed' => 'Đã xác nhận',
                    'completed' => 'Đã hoàn thành',
                    'cancelled' => 'Đã huỷ'
                ];
            ?>

            <?php foreach ($bookingGroups as $status => $result): ?>
                <details <?= ($status == 'pending' || $status == 'confirmed') ? 'open' : '' ?>>
                    <summary><?= $bookingTitles[$status] ?></summary>

                    <table>
                        <tr>
                            <th>ID</th>
                            <th>Tên khách hàng</th>
                            <th>Email</th>
                            <th>Dịch vụ</th>
                            <th>Thời gian</th>
                            <th>Nhân viên</th>
                            <th>Doanh thu</th>
                            <th>Trạng thái</th>
                            <th>Cập nhật</th>
                        </tr>

                        <?php while ($row = $result->fetch_assoc()): ?>
                            <?php
                            $staffName = $row['staff_full_name'] ?: $row['staff_username'];
                            $staffName = $staffName ?: 'Chưa gán';
                            ?>
                            <tr>
                                <td><?= $row['id'] ?></td>
                                <td><?= $row['name'] ?></td>
                                <td><?= $row['email'] ?></td>
                                <td><?= $row['service_name'] ?></td>
                                <td><?= date('d/m/Y', strtotime($row['date'])) ?> <?= substr($row['time'], 0, 5) ?></td>
                                <td><?= $staffName ?></td>
                                <td><?= money($row['amount']) ?></td>
                                <td><span class="status <?= $row['status'] ?>"><?= statusText($row['status']) ?></span></td>
                                <td>
                                    <button
                                        class="btn-soft"
                                        onclick="openBookingModal(
                                            '<?= $row['id'] ?>',
                                            '<?= htmlspecialchars($row['service_name'], ENT_QUOTES) ?>',
                                            '<?= $row['date'] ?>',
                                            '<?= substr($row['time'], 0, 5) ?>',
                                            '<?= $row['staff_id'] ?>',
                                            '<?= $row['status'] ?>',
                                            '<?= $row['amount'] ?>'
                                        )"
                                    >Cập nhật</button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </table>
                </details>
            <?php endforeach; ?>
        </section>

        <section id="users" class="panel">
            <h2>Quản lý người dùng</h2>

            <?php
            $userTitles = [
                'admin' => 'Quản trị viên',
                'staff' => 'Nhân viên chăm sóc',
                'customer' => 'Khách hàng'
            ];
            ?>

            <?php foreach ($userGroups as $role => $result): ?>
                <details <?= $role == 'staff' ? 'open' : '' ?>>
                    <summary><?= $userTitles[$role] ?></summary>

                    <table>
                        <tr>
                            <th>ID</th>
                            <th>Tài khoản</th>
                            <th>Email</th>
                            <th>Số điện thoại</th>
                            <th>Vai trò</th>
                            <th>Ngày tạo</th>
                            <th>Doanh thu</th>
                            <th>Cập nhật quyền</th>
                        </tr>

                        <?php while ($user = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= $user['id'] ?></td>
                                <td><?= $user['username'] ?></td>
                                <td><?= $user['email'] ?? '' ?></td>
                                <td><?= $user['phone'] ?? '' ?></td>
                                <td><?= $user['role'] ?></td>
                                <td><?= $user['created_at'] ?></td>
                                <td><?= money($user['revenue']) ?></td>
                                <td>
                                    <form action="update_user_role.php" method="POST" onsubmit="return confirm('Xác nhận cập nhật quyền người dùng này?');">
                                        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                        <select name="role">
                                            <option value="customer" <?= $user['role'] == 'customer' ? 'selected' : '' ?>>Khách hàng</option>
                                            <option value="staff" <?= $user['role'] == 'staff' ? 'selected' : '' ?>>Nhân viên</option>
                                            <option value="admin" <?= $user['role'] == 'admin' ? 'selected' : '' ?>>Quản trị viên</option>
                                        </select>
                                        <button type="submit">Lưu</button>
                                    </form>                           </td>
                            </tr>
                        <?php endwhile; ?>
                    </table>
                </details>
            <?php endforeach; ?>
        </section>
        <?php
$services = $conn->query("
    SELECT * FROM services
    ORDER BY created_at DESC
");
?>

<section id="services" class="panel">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
        <h2>Quản lý dịch vụ</h2>

        <button onclick="openServiceModal()">
            + Thêm dịch vụ
        </button>
    </div>

    <table>
        <tr>
            <th>ID</th>
            <th>Tên dịch vụ</th>
            <th>Giá</th>
            <th>Thời lượng</th>
            <th>Trạng thái</th>
            <th>Cập nhật</th>
        </tr>

        <?php while($service = $services->fetch_assoc()): ?>
        <tr>
            <td><?= $service['id'] ?></td>

            <td><?= $service['service_name'] ?></td>

            <td><?= money($service['price']) ?></td>

            <td><?= $service['duration'] ?> phút</td>

            <td>
                <?= $service['active'] ? 'Đang hoạt động' : 'Đã ẩn' ?>
            </td>

            <td>
                <button
                    class="btn-soft"
                    onclick="editService(
                        '<?= $service['id'] ?>',
                        '<?= addslashes($service['service_name']) ?>',
                        '<?= $service['price'] ?>',
                        '<?= $service['duration'] ?>',
                        '<?= $service['active'] ?>'
                    )"
                >
                    Sửa
                </button>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</section>
    </main>
</div>

<div id="bookingModal" class="modal">
    <div class="modal-content">
        <h3>Cập nhật lịch hẹn</h3>

        <form action="update_booking.php" method="POST" onsubmit="return confirm('Xác nhận lưu thay đổi lịch hẹn?');">
            <input type="hidden" name="booking_id" id="modal_booking_id">

            <div class="modal-grid">
                <div class="field">
                    <label>Dịch vụ</label>
                    <input type="text" name="service_name" id="modal_service_name">
                </div>

                <div class="field">
                    <label>Ngày</label>
                    <input type="date" name="date" id="modal_date">
                </div>

                <div class="field">
                    <label>Giờ</label>
                    <input type="time" name="time" id="modal_time">
                </div>

                <div class="field">
                    <label>Nhân viên</label>
                    <select name="staff_id" id="modal_staff_id">
                        <option value="">Chưa gán</option>
                        <?php foreach ($staffOptions as $staff): ?>
                            <option value="<?= $staff['id'] ?>">
                                <?= ($staff['full_name'] ?? '') ?: $staff['username'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label>Trạng thái</label>
                    <select name="status" id="modal_status">
                        <option value="pending">Chờ xác nhận</option>
                        <option value="confirmed">Đã xác nhận</option>
                        <option value="completed">Đã hoàn thành</option>
                        <option value="cancelled">Đã huỷ</option>
                    </select>
                </div>

                <div class="field">
                    <label>Doanh thu</label>
                    <input type="number" name="amount" id="modal_amount">
                </div>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn-soft" onclick="closeBookingModal()">Đóng</button>
                <button type="submit">Lưu thay đổi</button>
            </div>
        </form>
    </div>
</div>
<!-- THÊM: Popup chi tiết thông báo -->
<div id="notificationModal" class="modal">
    <div class="modal-content">
        <h3>Chi tiết lịch hẹn</h3>
        <div class="modal-grid">
            <div><b>Khách hàng:</b> <div id="detail_customer"></div></div>
            <div><b>Dịch vụ:</b> <div id="detail_service"></div></div>
            <div><b>Email:</b> <div id="detail_email"></div></div>
            <div><b>Số điện thoại:</b> <div id="detail_phone"></div></div>
            <div><b>Ngày giờ:</b> <div id="detail_datetime"></div></div>
            <div><b>Doanh thu:</b> <div id="detail_amount"></div></div>
        </div>
        <div class="modal-actions">
            <button type="button" onclick="closeNotificationModal()">Đóng</button>
        </div>
    </div>
</div>
<div id="serviceModal" class="modal">
    <div class="modal-content">

        <h3>Dịch vụ</h3>

        <form action="save_service.php" method="POST">

            <input type="hidden" name="service_id" id="service_id">

            <div class="modal-grid">

                <div class="field">
                    <label>Tên dịch vụ</label>
                    <input type="text" name="service_name" id="service_name" required>
                </div>

                <div class="field">
                    <label>Giá</label>
                    <input type="number" name="price" id="price" required>
                </div>

                <div class="field">
                    <label>Thời lượng (phút)</label>
                    <input type="number" name="duration" id="duration" required>
                </div>

                <div class="field">
                    <label>Trạng thái</label>

                    <select name="active" id="active">
                        <option value="1">Đang hoạt động</option>
                        <option value="0">Ẩn</option>
                    </select>
                </div>

            </div>

            <div class="modal-actions">
                <button type="button" class="btn-soft" onclick="closeServiceModal()">
                    Đóng
                </button>

                <button type="submit">
                    Lưu dịch vụ
                </button>
            </div>

        </form>

    </div>
</div>

<script>
function openBookingModal(id, serviceName, date, time, staffId, status, amount) {
    document.getElementById('modal_booking_id').value = id;
    document.getElementById('modal_service_name').value = serviceName;
    document.getElementById('modal_date').value = date;
    document.getElementById('modal_time').value = time;
    document.getElementById('modal_staff_id').value = staffId;
    document.getElementById('modal_status').value = status;
    document.getElementById('modal_amount').value = amount;
    document.getElementById('bookingModal').style.display = 'flex';
}

function closeBookingModal() {
    document.getElementById('bookingModal').style.display = 'none';
}

window.onclick = function(event) {

    const bookingModal = document.getElementById('bookingModal');
    const notificationModal = document.getElementById('notificationModal');

    if (event.target === bookingModal) {
        closeBookingModal();
    }

    if (event.target === notificationModal) {
        closeNotificationModal();
    }
}

// THÊM: JS popup chi tiết thông báo
function openNotificationDetail(
    element,
    customer,
    service,
    email,
    phone,
    date,
    time,
    amount
) {

    element.classList.remove('unread');
    element.classList.add('read');

    document.getElementById('detail_customer').innerText = customer;
    document.getElementById('detail_service').innerText = service;
    document.getElementById('detail_email').innerText = email;
    document.getElementById('detail_phone').innerText = phone;
    document.getElementById('detail_datetime').innerText = date + ' ' + time;
    document.getElementById('detail_amount').innerText = amount;

    document.getElementById('notificationModal').style.display = 'flex';
}

function closeNotificationModal() {
    document.getElementById('notificationModal').style.display = 'none';
}

function markAllAsRead() {

    const items = document.querySelectorAll('.notification-item');

    items.forEach(item => {
        item.classList.remove('unread');
        item.classList.add('read');
    });
}

function openServiceModal() {

    document.getElementById('service_id').value = '';
    document.getElementById('service_name').value = '';
    document.getElementById('price').value = '';
    document.getElementById('duration').value = '60';
    document.getElementById('active').value = '1';

    document.getElementById('serviceModal').style.display = 'flex';
}

function closeServiceModal() {
    document.getElementById('serviceModal').style.display = 'none';
}

function editService(id, name, price, duration, active) {

    document.getElementById('service_id').value = id;
    document.getElementById('service_name').value = name;
    document.getElementById('price').value = price;
    document.getElementById('duration').value = duration;
    document.getElementById('active').value = active;

    document.getElementById('serviceModal').style.display = 'flex';
}
</script>
</body>
</html>