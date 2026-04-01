<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_id = trim($_POST['login_id'] ?? '');

    if (empty($login_id)) {
        $error = 'Vui lòng nhập Email hoặc Số điện thoại.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR phone = ? LIMIT 1");
        $stmt->execute([$login_id, $login_id]);
        $user = $stmt->fetch();

        if ($user) {
            $otp = sprintf("%06d", mt_rand(1, 999999));
            $expires = date('Y-m-d H:i:s', strtotime('+5 minutes'));

            $upd = $pdo->prepare("UPDATE users SET otp_code = ?, otp_expires_at = ? WHERE id = ?");
            $upd->execute([$otp, $expires, $user['id']]);

            // Giả lập gửi OTP:
            if (filter_var($login_id, FILTER_VALIDATE_EMAIL)) {
                // Giả lập lưu file log để xem
                file_put_contents('otp_log.txt', "OTP khôi phục cho {$user['email']}: $otp\n", FILE_APPEND);
            } else {
                // Giả lập gửi SMS
                file_put_contents('otp_log.txt', "OTP khôi phục cho $login_id: $otp\n", FILE_APPEND);
            }

            // Lưu id vào session để trang reset
            $_SESSION['reset_user_id'] = $user['id'];
            $_SESSION['reset_method'] = $login_id;

            header('Location: reset_password.php');
            exit;
        } else {
            $error = 'Email hoặc Số điện thoại chưa được đăng ký trong hệ thống.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quên mật khẩu - MISA Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            height: 100vh;
            display: flex;
            align-items: center;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: none;
            border-radius: 1rem;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
        }

        .form-control:focus {
            box-shadow: 0 0 0 0.25rem rgba(99, 102, 241, 0.25);
            border-color: #6366f1;
        }
    </style>
</head>

<body>
    <!-- Nút trở về Đăng nhập -->
    <a href="login.php" class="btn btn-outline-secondary position-absolute top-0 start-0 m-3 m-md-4 rounded-pill">
        <i class="fa-solid fa-arrow-left me-2"></i> Trở về Đăng nhập
    </a>

    <div class="container d-flex justify-content-center">
        <div class="col-md-5 col-sm-8 col-11">
            <div class="card login-card p-4 p-md-5">
                <div class="text-center mb-4">
                    <h3 class="fw-bold">Quên mật khẩu</h3>
                    <p class="text-muted small">Nhập Email hoặc Số điện thoại để nhận mã khôi phục mật khẩu (OTP).</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger py-2 text-center"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-floating mb-4">
                        <input type="text" class="form-control" id="floatingUser" name="login_id"
                            placeholder="Email hoặc Số điện thoại" required>
                        <label for="floatingUser"><i class="fa-regular fa-envelope me-2"></i>Email hoặc SĐT</label>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-3 fw-bold rounded-pill">Gửi Mã OTP</button>
                </form>
            </div>
        </div>
    </div>
</body>

</html>