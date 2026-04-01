<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/database.php';

// Nếu đã đăng nhập, chuyển hướng đi chỗ khác
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        header('Location: admin/index.php');
    } else {
        header('Location: index.php');
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($full_name) || empty($username) || empty($email) || empty($phone) || empty($password)) {
        $error = 'Vui lòng điền đầy đủ các thông tin bắt buộc.';
    } elseif ($password !== $confirm_password) {
        $error = 'Mật khẩu xác nhận không khớp.';
    } else {
        // Kiểm tra trùng lặp
        $stmt = $pdo->prepare("SELECT username, email, phone FROM users WHERE username = ? OR email = ? OR phone = ? LIMIT 1");
        $stmt->execute([$username, $email, $phone]);
        $existing = $stmt->fetch();

        if ($existing) {
            if ($existing['username'] === $username) $error = 'Tên đăng nhập đã được người khác sử dụng.';
            elseif ($existing['email'] === $email) $error = 'Địa chỉ Email này đã tồn tại trong hệ thống.';
            elseif ($existing['phone'] === $phone) $error = 'Số điện thoại này đã được đăng ký.';
        } else {
            // Xử lý tạo tài khoản mới
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $otp = sprintf("%06d", mt_rand(1, 999999));
            $expires = date('Y-m-d H:i:s', strtotime('+5 minutes'));

            try {
                $pdo->beginTransaction();
                
                // Đẩy dữ liệu vào DB (mặc định user thường)
                $insert = $pdo->prepare("INSERT INTO users (full_name, username, email, phone, password, role, otp_code, otp_expires_at) VALUES (?, ?, ?, ?, ?, 'user', ?, ?)");
                $insert->execute([$full_name, $username, $email, $phone, $hashed_password, $otp, $expires]);
                $new_user_id = $pdo->lastInsertId();
                
                $pdo->commit();

                // Ghi OTP giả định ra file txt
                $time_log = date('Y-m-d H:i:s');
                file_put_contents('otp_log.txt', "[$time_log] MISA_REGISTER_OTP ($email): $otp\n", FILE_APPEND);

                // Gửi data sang trang verify
                $_SESSION['temp_auth_user_id'] = $new_user_id;
                $_SESSION['temp_auth_method'] = $email;

                header('Location: verify_otp.php');
                exit;

            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Có lỗi xảy ra trong quá trình đăng ký. Vui lòng thử lại sau.';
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
    <title>Mở Tài Khoản - MISA Shop</title>
    <!-- Thư viện chuẩn -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Google Identity Services -->
    <script src="https://accounts.google.com/gsi/client" async defer></script>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; min-height: 100vh; display: flex; align-items: center; }
        .register-container { background: #fff; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.08); overflow: hidden; display: flex; max-width: 1000px; width: 100%; margin: 2rem auto; }
        .form-section { flex: 1; padding: 3rem 4rem; }
        .image-section { flex: 1; background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%); display: flex; flex-direction: column; justify-content: center; align-items: center; padding: 3rem; color: white; text-align: center; }
        
        .form-control { border-radius: 12px; padding: 12px 18px; border: 1px solid #e2e8f0; font-size: 0.95rem; transition: all 0.2s; }
        .form-control:focus { border-color: #4f46e5; box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1); }
        .btn-primary { background-color: #4f46e5; border: none; border-radius: 12px; font-weight: 600; padding: 12px; transition: all 0.3s; }
        .btn-primary:hover { background-color: #4338ca; transform: translateY(-1px); }
        .btn-google { background-color: #fff; color: #334155; border: 1px solid #e2e8f0; border-radius: 12px; font-weight: 500; padding: 12px; transition: all 0.2s; position: relative; }
        .btn-google:hover { background-color: #f8fafc; border-color: #cbd5e1; }
        .divider { display: flex; align-items: center; text-align: center; margin: 1.5rem 0; color: #94a3b8; font-size: 0.9rem; }
        .divider::before, .divider::after { content: ''; flex: 1; border-bottom: 1px solid #e2e8f0; }
        .divider:not(:empty)::before { margin-right: .5em; }
        .divider:not(:empty)::after { margin-left: .5em; }

        @media (max-width: 992px) {
            .register-container { flex-direction: column; margin: 2rem 1rem; }
            .image-section { display: none; }
            .form-section { padding: 2rem; }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="register-container">
        
        <div class="form-section">
            <div class="mb-4">
                <a href="index.php" class="text-decoration-none d-flex align-items-center gap-2 mb-4" style="color: #4f46e5;">
                    <div class="bg-primary text-white rounded d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                        <i class="fa-solid fa-store"></i>
                    </div>
                    <span class="fw-bold fs-5">MISA SHOP</span>
                </a>
                <h3 class="fw-bold text-dark mb-1">Mở Tài Khoản Mới</h3>
                <p class="text-muted small">Hãy điền các thông tin cơ bản để tham gia mua sắm cùng chúng tôi.</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger d-flex align-items-center p-3 rounded-3 border-0 bg-danger bg-opacity-10 text-danger mb-4">
                    <i class="fa-solid fa-circle-exclamation fs-5 me-3"></i>
                    <div><?= htmlspecialchars($error) ?></div>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-medium text-muted">Họ và tên</label>
                        <input type="text" name="full_name" class="form-control" placeholder="Ví dụ: Nguyễn Văn A" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-medium text-muted">Tên Đăng Nhập</label>
                        <input type="text" name="username" class="form-control" placeholder="Ví dụ: nguyenvana123" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
                    </div>
                </div>
                
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-medium text-muted">Địa chỉ Email</label>
                        <input type="email" name="email" class="form-control" placeholder="name@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-medium text-muted">Số điện thoại</label>
                        <input type="tel" name="phone" class="form-control" placeholder="09xxxx..." value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label small fw-medium text-muted">Mật khẩu mới</label>
                        <input type="password" name="password" class="form-control" placeholder="Tối thiểu 6 ký tự" required minlength="6">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-medium text-muted">Xác nhận mật khẩu</label>
                        <input type="password" name="confirm_password" class="form-control" placeholder="Nhập lại mật khẩu" required minlength="6">
                    </div>
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" value="" id="termsCheck" required>
                    <label class="form-check-label text-muted small" for="termsCheck">
                        Tôi đồng ý với <a href="#" class="text-primary text-decoration-none fw-medium">Điều Khoản Sử Dụng</a> và <a href="#" class="text-primary text-decoration-none fw-medium">Chính Sách Bảo Mật</a> của MISA Shop.
                    </label>
                </div>

                <button type="submit" class="btn btn-primary w-100 shadow-sm">Thiết Lập Tài Khoản Mới</button>
                
                <div class="divider">Hoặc đăng ký nhanh qua Google</div>
                
                <div class="position-relative">
                    <!-- Nút giả lập bọc ngoài để căn CSS (Nút Google In-built có CSS riêng) -->
                    <button type="button" class="btn btn-google w-100 d-flex justify-content-center align-items-center gap-2 mb-4" style="z-index: 1; pointer-events: none;">
                        <img src="https://upload.wikimedia.org/wikipedia/commons/c/c1/Google_%22G%22_logo.svg" alt="Google" width="20">
                        Đăng Ký Tài Khoản Google
                    </button>
                    <!-- Tích hợp Google Identity Services (Chèn chồng lên nút giả) -->
                    <div id="g_id_onload"
                        data-client_id="46841431159-lrnt3vsq2p044iv3q6aic9hmkne24q4e.apps.googleusercontent.com"
                        data-context="signup" data-ux_mode="popup"
                        data-login_uri="http://localhost/misa_shop/auth_google.php" data-auto_prompt="false">
                    </div>
                    <div class="g_id_signin position-absolute top-0 start-0 w-100 h-100 opacity-0" style="z-index: 2; cursor: pointer;"></div>
                </div>

                <div class="text-center mt-3 text-muted">
                    Bạn đã có thẻ thành viên? <a href="login.php" class="text-primary text-decoration-none fw-semibold">Đăng nhập</a> ngay.
                </div>
            </form>
        </div>
        
        <div class="image-section">
            <h1 class="fw-bold mb-3">MISA STORE 2026</h1>
            <p class="fs-5 opacity-75 mb-5 px-4" style="font-weight: 300; line-height: 1.6;">Gia nhập cộng đồng hơn 100,000+ tín đồ thời trang. Mua sắm an toàn, tích lũy vô thời hạn và trải nghiệm dịch vụ chưa từng có.</p>
            <div class="bg-white bg-opacity-10 p-4 rounded-4 text-start font-monospace" style="backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.2);">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <i class="fa-solid fa-shield-halved fs-3 text-warning"></i>
                    <div>
                        <div class="fw-bold">Bảo Mật 2 Lớp Tuyệt Đối</div>
                        <div class="small opacity-75">Hệ thống mã hoá RSA 2048 Bit</div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <i class="fa-solid fa-gift fs-3 text-success"></i>
                    <div>
                        <div class="fw-bold">Voucher Mở Tài Khoản</div>
                        <div class="small opacity-75">Tặng ngay 50.000đ cho đơn hàng đầu</div>
                    </div>
                </div>
            </div>
        </div>
        
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
