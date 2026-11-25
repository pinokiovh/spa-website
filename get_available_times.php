<?php
include('db.php');

$date = $_GET['date'];
$staff_id = $_GET['staff_id'];

// Lấy giờ đã bị đặt
$result = $conn->query("
    SELECT time 
    FROM bookings 
    WHERE staff_id='$staff_id' 
    AND date='$date' 
    AND status = 'confirmed'
");

$booked = [];

while ($row = $result->fetch_assoc()) {
    $booked[] = substr($row['time'], 0, 5);
}

// Tạo danh sách giờ (30 phút)
$start = strtotime("07:30");
$end = strtotime("22:30");

echo '<option value="">-- Chọn giờ --</option>';

for ($time = $start; $time <= $end; $time += 30*60) {

    $t = date("H:i", $time);

    if (in_array($t, $booked)) {
        echo "<option disabled>$t (Đã đặt)</option>";
    } else {
        echo "<option value='$t'>$t</option>";
    }
}
?>