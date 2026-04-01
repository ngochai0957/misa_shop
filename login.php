<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_id = trim($_POST['login_id'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($login_id) || empty($password)) {
        $error = 'Vui lòng nhập Email/Số điện thoại và Mật khẩu.';
    } else {
        // Kiểm tra xem $login_id là email hay số điện thoại
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR phone = ? LIMIT 1");
        $stmt->execute([$login_id, $login_id]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Xác thực 2FA (Cách B): Gửi OTP và chuyển sang trang xác nhận
            $otp = sprintf("%06d", mt_rand(1, 999999));
            $expires = date('Y-m-d H:i:s', strtotime('+5 minutes'));

            // Cập nhật OTP vào DB
            $upd = $pdo->prepare("UPDATE users SET otp_code = ?, otp_expires_at = ? WHERE id = ?");
            $upd->execute([$otp, $expires, $user['id']]);

            // Giả lập gửi OTP:
            if (filter_var($login_id, FILTER_VALIDATE_EMAIL)) {
                // TODO: Gọi hàm gửi Email (PHPMailer)
                // mail($user['email'], "Mã OTP Đăng Nhập", "Mã OTP của bạn là: $otp");
                // Giả lập lưu file log để xem
                file_put_contents('otp_log.txt', "Email OTP cho {$user['email']}: $otp\n", FILE_APPEND);
            } else {
                // Giả lập gửi SMS
                file_put_contents('otp_log.txt', "SMS OTP cho $login_id: $otp\n", FILE_APPEND);
            }

            // Lưu id vào session tạm để verify OTP
            $_SESSION['temp_auth_user_id'] = $user['id'];
            $_SESSION['temp_auth_method'] = $login_id; // email hoặc phone để hiển thị

            header('Location: verify_otp.php');
            exit;
        } else {
            $error = 'Email/Số điện thoại hoặc Mật khẩu không chính xác.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - MISA Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            position: relative;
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

        .btn-google {
            background: #fff;
            color: #444;
            border: 1px solid #ccc;
            font-weight: 500;
        }

        .btn-google:hover {
            background: #f1f1f1;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .btn-google img {
            width: 20px;
            margin-right: 10px;
        }

        /* Footer styling */
        .auth-footer {
            margin-top: auto;
            background: #fff;
            padding: 2rem 0;
            border-top: 1px solid #e2e8f0;
        }

        .auth-footer h6 {
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .auth-footer a {
            color: #64748b;
            text-decoration: none;
            font-size: 0.9rem;
            display: block;
            margin-bottom: 0.5rem;
        }

        .auth-footer a:hover {
            color: #6366f1;
        }

        .social-icons a {
            display: inline-flex;
            width: 35px;
            height: 35px;
            align-items: center;
            justify-content: center;
            background: #f1f5f9;
            color: #475569;
            border-radius: 50%;
            margin-right: 10px;
            transition: all 0.3s;
        }

        .social-icons a:hover {
            background: #6366f1;
            color: #fff;
        }
    </style>
</head>

<body>

    <!-- Nút trở về trang chủ -->
    <a href="index.php" class="btn btn-outline-secondary position-absolute top-0 start-0 m-3 m-md-4 rounded-pill">
        <i class="fa-solid fa-arrow-left me-2"></i> Trở về trang chủ
    </a>

    <div class="container flex-grow-1 d-flex align-items-center justify-content-center py-5">
        <div class="col-md-5 col-sm-8 col-11">
            <div class="card login-card p-4 p-md-5">
                <div class="text-center mb-4">
                    <h2 class="fw-bold"
                        style="background: linear-gradient(135deg, #6366f1, #ec4899); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                        MISA SHOP</h2>
                    <p class="text-muted">Đăng nhập tài khoản</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form action="login.php" method="POST">
                    <div class="form-floating mb-3">
                        <input type="text" class="form-control" id="floatingUser" name="login_id"
                            placeholder="Email hoặc Số điện thoại" required>
                        <label for="floatingUser"><i class="fa-regular fa-envelope me-2"></i>Email hoặc Số điện
                            thoại</label>
                    </div>
                    <div class="form-floating mb-4">
                        <input type="password" class="form-control" id="floatingPassword" name="password"
                            placeholder="Mật khẩu" required>
                        <label for="floatingPassword"><i class="fa-solid fa-lock me-2"></i>Mật khẩu</label>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="rememberCheck">
                            <label class="form-check-label text-muted small" for="rememberCheck">Ghi nhớ</label>
                        </div>
                        <a href="forgot_password.php" class="text-decoration-none small fw-semibold text-primary">Quên
                            mật khẩu?</a>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-3 mb-3 fw-bold rounded-pill">Đăng Nhập <i
                            class="fa-solid fa-arrow-right-to-bracket ms-2"></i></button>

                    <div class="d-flex align-items-center mb-3">
                        <hr class="flex-grow-1">
                        <span class="px-3 text-muted small">Hoặc đăng nhập bằng</span>
                        <hr class="flex-grow-1">
                    </div>

                    <!-- Nút Đăng nhập Google mộc mạc -->
                    <div id="g_id_onload"
                        data-client_id="46841431159-lrnt3vsq2p044iv3q6aic9hmkne24q4e.apps.googleusercontent.com"
                        data-context="signin" data-ux_mode="popup"
                        data-login_uri="http://localhost/misa_shop/auth_google.php" data-auto_prompt="false">
                    </div>

                    <div class="g_id_signin mb-4 d-flex justify-content-center" data-type="standard" data-shape="pill"
                        data-theme="outline" data-text="signin_with" data-size="large" data-logo_alignment="left">
                    </div>
                    <!-- Hoặc tự làm thẻ a trỏ về script -->
                    <!-- <a href="MOCK_G_LOGIN" class="btn btn-google w-100 py-2 rounded-pill d-flex align-items-center justify-content-center">
                        <img src="https://upload.wikimedia.org/wikipedia/commons/c/c1/Google_%22G%22_logo.svg" alt="Google">
                        Đăng nhập với Google
                    </a> -->

                    <div class="text-center mt-3">
                        <span class="text-muted small">Chưa có tài khoản?</span>
                        <a href="register.php" class="text-decoration-none fw-semibold">Đăng ký ngay</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Custom Footer cho Authentication -->
    <footer class="auth-footer">
        <div class="container">
            <div class="row text-center text-md-start">
                <div class="col-md-4 mb-4 mb-md-0">
                    <h6>Về MISA SHOP</h6>
                    <a href="#">Giới thiệu</a>
                    <a href="#">Điều khoản sử dụng</a>
                    <a href="#">Chính sách bảo mật</a>
                </div>
                <div class="col-md-4 mb-4 mb-md-0">
                    <h6>Hỗ trợ khách hàng</h6>
                    <a href="#">Hướng dẫn mua hàng</a>
                    <a href="#">Hướng dẫn thanh toán</a>
                    <a href="#">Chính sách đổi trả</a>
                </div>
                <div class="col-md-4">
                    <h6>Kết nối với chúng tôi</h6>
                    <div class="social-icons mb-3 justify-content-center justify-content-md-start">
                        <a href="#"><i class="fa-brands fa-facebook-f"></i></a>
                        <a href="#"><i class="fa-brands fa-instagram"></i></a>
                        <a href="#"><i class="fa-brands fa-tiktok"></i></a>
                        <a href="#"><i class="fa-brands fa-youtube"></i></a>
                    </div>
                    <h6>Phương thức thanh toán</h6>
                    <div class="d-flex justify-content-center justify-content-md-start gap-2">
                        <i class="fa-brands fa-cc-visa fs-4 text-primary"></i>
                        <i class="fa-brands fa-cc-mastercard fs-4 text-danger"></i>
                        <i class="fa-brands fa-cc-paypal fs-4 text-primary"></i>
                    </div>
                </div>
            </div>
            <div class="text-center mt-4 pt-3 border-top text-muted small">
                © <?= date('Y') ?> MISA SHOP. Tất cả các quyền được bảo lưu.
            </div>
        </div>
    </footer>

    <!-- Script Google Identity Services -->
    <script src="https://accounts.google.com/gsi/client" async defer></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>