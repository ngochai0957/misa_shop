<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/database.php';

// Bảo vệ trang: Chỉ user đã qua bước quên mật khẩu mới được vào.
if (!isset($_SESSION['reset_user_id'])) {
    header('Location: forgot_password.php');
    exit;
}

$error = '';
$success = '';
$reset_method = $_SESSION['reset_method'] ?? 'thiết bị của bạn';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Xử lý xác nhận OTP gửi lại
    if (isset($_POST['resend_otp'])) {
        $otp = sprintf("%06d", mt_rand(1, 999999));
        $expires = date('Y-m-d H:i:s', strtotime('+5 minutes'));

        $upd = $pdo->prepare("UPDATE users SET otp_code = ?, otp_expires_at = ? WHERE id = ?");
        $upd->execute([$otp, $expires, $_SESSION['reset_user_id']]);

        file_put_contents('otp_log.txt', "Gửi lại OTP Khôi phục cho $reset_method: $otp\n", FILE_APPEND);
        
        $success_msg = "Một mã OTP mới đã được gửi đến $reset_method!";
    } else {
        $otp_input = trim($_POST['otp'] ?? '');
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $user_id = $_SESSION['reset_user_id'];

        if (empty($otp_input) || empty($new_password) || empty($confirm_password)) {
            $error = 'Vui lòng điền đầy đủ các thông tin.';
        } elseif ($new_password !== $confirm_password) {
            $error = 'Mật khẩu xác nhận không khớp.';
        } elseif (strlen($new_password) < 6) {
            $error = 'Mật khẩu phải có ít nhất 6 ký tự.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();

            if ($user) {
                if ($user['otp_code'] === $otp_input) {
                    if (strtotime($user['otp_expires_at']) > time()) {
                        // OTP chính xác và còn hạn -> Đổi mật khẩu
                        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                        $upd = $pdo->prepare("UPDATE users SET password = ?, otp_code = NULL, otp_expires_at = NULL WHERE id = ?");
                        $upd->execute([$hashed_password, $user_id]);

                        // Xóa temp user
                        unset($_SESSION['reset_user_id']);
                        unset($_SESSION['reset_method']);

                        $reset_success = true;
                    } else {
                        $error = 'Mã OTP đã hết hạn. Vui lòng gửi lại mã mới.';
                    }
                } else {
                    $error = 'Mã OTP không chính xác.';
                }
            } else {
                $error = 'Lỗi hệ thống. Vui lòng thử lại sau.';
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
    <title>Đặt lại mật khẩu - MISA Shop</title>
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
    </style>
</head>
<body>
    <div class="container d-flex justify-content-center">
        <div class="col-md-5 col-sm-8 col-11">
            <div class="card otp-card p-4 p-md-5">
                <div class="text-center mb-4">
                    <h3 class="fw-bold text-dark">Khôi phục mật khẩu</h3>
                    <p class="text-muted small">Nhập mã OTP (6 số) được gửi về <strong class="text-primary"><?= htmlspecialchars($reset_method) ?></strong> và đặt mật khẩu mới của bạn.</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger py-2 text-center"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <?php if (!empty($success_msg)): ?>
                    <div class="alert alert-success py-2 text-center"><?= htmlspecialchars($success_msg) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-floating mb-3">
                        <input type="text" class="form-control" id="floatingOTP" name="otp" maxlength="6" placeholder="Mã OTP" required autocomplete="off">
                        <label for="floatingOTP">Mã OTP (6 chữ số)</label>
                    </div>

                    <div class="form-floating mb-3">
                        <input type="password" class="form-control" id="floatingNewPass" name="new_password" placeholder="Mật khẩu mới" required>
                        <label for="floatingNewPass">Mật khẩu mới</label>
                    </div>

                    <div class="form-floating mb-4">
                        <input type="password" class="form-control" id="floatingConfirm" name="confirm_password" placeholder="Xác nhận mật khẩu" required>
                        <label for="floatingConfirm">Xác nhận mật khẩu mới</label>
                    </div>
                    <?php if (!empty($reset_success)): ?>
                        <button type="button" class="btn btn-success w-100 py-3 mb-3 fw-bold rounded-pill text-white" disabled>
                            <i class="fa-solid fa-check me-2"></i> Đổi mật khẩu thành công!
                        </button>
                        <script>
                            setTimeout(function() {
                                window.location.href = 'login.php';
                            }, 2000);
                        </script>
                    <?php else: ?>
                        <button type="submit" class="btn btn-primary w-100 py-3 mb-3 fw-bold rounded-pill">Thay Đổi Mật Khẩu</button>
                    <?php endif; ?>
                    
                </form>

                <form method="POST" class="text-center mt-2">
                    <input type="hidden" name="resend_otp" value="1">
                    <span class="text-muted small">Chưa nhận được mã?</span>
                    <button type="submit" class="btn btn-link text-decoration-none p-0 fw-semibold">Gửi lại</button>
                </form>

                <div class="text-center mt-3">
                    <a href="login.php" class="text-muted small text-decoration-none">← Hủy và quay lại Đăng nhập</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
