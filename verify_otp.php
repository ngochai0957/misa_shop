<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/database.php';

// Bảo vệ trang: Chỉ user đã qua bước 1 mới được vào.
if (!isset($_SESSION['temp_auth_user_id'])) {
    header('Location: login.php');
    exit;
}

$error = '';
$success = '';
$login_method = $_SESSION['temp_auth_method'] ?? 'thiết bị của bạn';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Nếu là thao tác gửi lại OTP
    if (isset($_POST['resend_otp'])) {
        $otp = sprintf("%06d", mt_rand(1, 999999));
        $expires = date('Y-m-d H:i:s', strtotime('+5 minutes'));

        $upd = $pdo->prepare("UPDATE users SET otp_code = ?, otp_expires_at = ? WHERE id = ?");
        $upd->execute([$otp, $expires, $_SESSION['temp_auth_user_id']]);

        // Giả lập gửi lại
        file_put_contents('otp_log.txt', "Gửi lại OTP cho $login_method: $otp\n", FILE_APPEND);
        
        $success = "Một mã OTP mới đã được gửi đến $login_method!";
    } else {
        // Xử lý xác nhận OTP
        $otp_input = trim($_POST['otp'] ?? '');
        $user_id = $_SESSION['temp_auth_user_id'];

        if (empty($otp_input)) {
            $error = 'Vui lòng nhập mã OTP.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();

            if ($user) {
                if ($user['otp_code'] === $otp_input) {
                    if (strtotime($user['otp_expires_at']) > time()) {
                        // OTP chính xác và còn hạn
                        // Đăng nhập thành công, xóa OTP trong DB
                        $upd = $pdo->prepare("UPDATE users SET otp_code = NULL, otp_expires_at = NULL WHERE id = ?");
                        $upd->execute([$user_id]);

                        // Tạo Session chính thức
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['username'] = $user['full_name'] ?? $user['email']; // Hoặc username
                        $_SESSION['role'] = $user['role'];

                        // Xóa temp
                        unset($_SESSION['temp_auth_user_id']);
                        unset($_SESSION['temp_auth_method']);

                        if ($user['role'] === 'admin') {
                            header('Location: admin/index.php');
                        } else {
                            header('Location: index.php');
                        }
                        exit;
                    } else {
                        $error = 'Mã OTP đã hết hạn. Vui lòng gửi lại mã mới.';
                    }
                } else {
                    $error = 'Mã OTP không chính xác.';
                }
            } else {
                $error = 'Lỗi hệ thống. Vui lòng đăng nhập lại.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xác nhận OTP - MISA Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #f8fafc;
            height: 100vh;
            display: flex;
            align-items: center;
        }
        .otp-card {
            border: none;
            border-radius: 1rem;
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
            background: #fff;
        }
        .otp-input {
            font-size: 2rem;
            text-align: center;
            letter-spacing: 0.5rem;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container d-flex justify-content-center">
        <div class="col-md-5 col-sm-8 col-11">
            <div class="card otp-card p-4 p-md-5">
                <div class="text-center mb-4">
                    <h3 class="fw-bold text-dark">Xác minh bảo mật</h3>
                    <p class="text-muted small">Chúng tôi đã gửi một mã gồm 6 chữ số đến <br><strong class="text-primary"><?= htmlspecialchars($login_method) ?></strong>.<br>Mã có hiệu lực trong 5 phút.</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger py-2 text-center"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success py-2 text-center"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-4">
                        <input type="text" name="otp" class="form-control otp-input py-3" maxlength="6" placeholder="------" required autocomplete="off">
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 py-3 mb-3 fw-bold rounded-pill">Xác Nhận</button>
                    
                </form>

                <form method="POST" class="text-center mt-2">
                    <input type="hidden" name="resend_otp" value="1">
                    <span class="text-muted small">Chưa nhận được mã?</span>
                    <button type="submit" class="btn btn-link text-decoration-none p-0 fw-semibold">Gửi lại</button>
                </form>

                <div class="text-center mt-3">
                    <a href="login.php" class="text-muted small text-decoration-none">← Quay lại Đăng nhập</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
