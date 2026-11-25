<?php
include('db.php');

$error = "";
$success = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if (!preg_match('/^[0-9]+$/', $phone)) {
        $error = "Số điện thoại chỉ được nhập số.";
    } elseif (!preg_match('/^[a-zA-Z0-9]+$/', $username)) {
        $error = "Tài khoản chỉ được dùng chữ và số, không khoảng trắng hoặc ký tự đặc biệt.";
    } elseif ($password !== $confirm_password) {
        $error = "Mật khẩu và xác nhận mật khẩu không khớp.";
    } else {
        $password_hashed = password_hash($password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO users (full_name, phone, username, password, role) 
                VALUES ('$full_name', '+84$phone', '$username', '$password_hashed', 'customer')";

        if ($conn->query($sql) === TRUE) {
            $success = true;
        } else {
            $error = "Lỗi: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng ký - Spa</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #f7e7df, #f5f1ee);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .register-box {
            width: 420px;
            background: white;
            padding: 35px;
            border-radius: 18px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.12);
        }

        h2 {
            text-align: center;
            margin-bottom: 8px;
            color: #3b2f2f;
        }

        p {
            text-align: center;
            color: #777;
            margin-bottom: 25px;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 16px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            color: #444;
            font-weight: bold;
            font-size: 14px;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 10px;
            font-size: 15px;
            box-sizing: border-box;
        }

        input:focus {
            outline: none;
            border-color: #c58b73;
        }

        .phone-row {
            display: flex;
            align-items: center;
        }

        .prefix {
            padding: 12px;
            background: #f0f0f0;
            border: 1px solid #ddd;
            border-right: none;
            border-radius: 10px 0 0 10px;
        }

        .phone-row input {
            border-radius: 0 10px 10px 0;
        }

        button {
            width: 100%;
            padding: 13px;
            border: none;
            border-radius: 10px;
            background: #b97861;
            color: white;
            font-size: 16px;
            cursor: pointer;
            margin-top: 8px;
        }

        button:hover {
            background: #a76550;
        }

        .error {
            background: #ffe5e5;
            color: #b00020;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-size: 14px;
            text-align: center;
        }

        .links {
            margin-top: 18px;
            text-align: center;
            font-size: 14px;
        }

        .links a {
            color: #b97861;
            text-decoration: none;
        }
    </style>
</head>
<body>

<div class="register-box">

    <?php if ($success): ?>

        <h2>Đăng ký thành công!</h2>
        <p>Tài khoản của bạn đã được tạo. Bạn có thể đăng nhập ngay để đặt lịch và theo dõi lịch hẹn.</p>

        <div class="action-buttons">
            <a href="login.php" class="login-now">Đăng nhập ngay</a>
            <a href="index.html" class="home-now">Về trang chủ</a>
        </div>

    <?php else: ?>

        <h2>Đăng ký tài khoản</h2>
        <p>Tạo tài khoản để đặt lịch và theo dõi lịch hẹn của bạn</p>

        <?php if ($error != ""): ?>
            <div class="error"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Tên khai sinh</label>
                <input type="text" name="full_name" placeholder="Nhập họ và tên đầy đủ" required>
            </div>

            <div class="form-group">
                <label>Số điện thoại</label>
                <div class="phone-row">
                    <span class="prefix">+84</span>
                    <input type="text" name="phone" placeholder="Nhập số điện thoại" pattern="[0-9]+" required>
                </div>
            </div>

            <div class="form-group">
                <label>Tài khoản</label>
                <input type="text" name="username" placeholder="Chỉ dùng chữ và số" pattern="[a-zA-Z0-9]+" required>
            </div>

            <div class="form-group">
                <label>Mật khẩu</label>
                <input type="password" name="password" placeholder="Nhập mật khẩu" required>
            </div>

            <div class="form-group">
                <label>Xác nhận mật khẩu</label>
                <input type="password" name="confirm_password" placeholder="Nhập lại mật khẩu" required>
            </div>

            <button type="submit">Đăng ký</button>
        </form>

        <div class="links">
            Đã có tài khoản? <a href="login.php">Đăng nhập</a>
        </div>

    <?php endif; ?>

</div>

</body>
</html>