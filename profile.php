<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/database.php';

// Bảo vệ trang
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$success_msg = '';
$error_msg = '';

// ==========================================
// XỬ LÝ FORM SUBMIT
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 1. Cập nhật hồ sơ
    if ($action === 'update_profile') {
        $full_name = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        if ($phone === '')
            $phone = null;
        $email = trim($_POST['email'] ?? '');
        $gender = $_POST['gender'] ?? null;
        $dob = $_POST['dob'] ?? null;
        if ($dob === '')
            $dob = null;

        // Xử lý upload ảnh
        $avatar_path = null;
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $file_ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
            if (in_array($file_ext, $allowed)) {
                $new_filename = 'user_' . $user_id . '_' . time() . '.' . $file_ext;
                $dest = 'assets/img/avatars/' . $new_filename;
                if (move_uploaded_file($_FILES['avatar']['tmp_name'], $dest)) {
                    $avatar_path = $dest;
                }
            } else {
                $error_msg = "Chỉ chấp nhận file ảnh định dạng JPG, PNG, GIF.";
            }
        }

        if (empty($error_msg) && empty($email)) {
            $error_msg = "Email không được để trống.";
        }

        // Kiểm tra email/phone trùng lặp với người khác
        if (empty($error_msg)) {
            $check = $pdo->prepare("SELECT id FROM users WHERE (email = ? OR (phone = ? AND phone IS NOT NULL)) AND id != ?");
            $check->execute([$email, $phone, $user_id]);
            if ($check->rowCount() > 0) {
                $error_msg = "Email hoặc Số điện thoại đã được sử dụng bởi tài khoản khác.";
            }
        }

        if (empty($error_msg)) {
            if ($avatar_path) {
                $stmt = $pdo->prepare("UPDATE users SET full_name=?, phone=?, email=?, gender=?, dob=?, avatar=? WHERE id=?");
                $stmt->execute([$full_name, $phone, $email, $gender, $dob, $avatar_path, $user_id]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET full_name=?, phone=?, email=?, gender=?, dob=? WHERE id=?");
                $stmt->execute([$full_name, $phone, $email, $gender, $dob, $user_id]);
            }
            $_SESSION['username'] = $full_name ?: $email;
            $success_msg = "Cập nhật hồ sơ thành công!";
        }
    }

    // 2. Đổi mật khẩu
    elseif ($action === 'change_password') {
        $old_pass = $_POST['old_password'] ?? '';
        $new_pass = $_POST['new_password'] ?? '';
        $conf_pass = $_POST['confirm_password'] ?? '';

        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $current_hash = $stmt->fetchColumn();

        if (!password_verify($old_pass, $current_hash)) {
            $error_msg = "Mật khẩu hiện tại không đúng.";
        } elseif (strlen($new_pass) < 6) {
            $error_msg = "Mật khẩu mới phải từ 6 ký tự.";
        } elseif ($new_pass !== $conf_pass) {
            $error_msg = "Xác nhận mật khẩu không khớp.";
        } else {
            $new_hash = password_hash($new_pass, PASSWORD_DEFAULT);
            $upd = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $upd->execute([$new_hash, $user_id]);
            $success_msg = "Đổi mật khẩu thành công!";
        }
    }

    // 3. Quản lý địa chỉ
    elseif ($action === 'add_address') {
        $recv_name = $_POST['receiver_name'] ?? '';
        $recv_phone = $_POST['phone'] ?? '';
        $full_addr = $_POST['full_address'] ?? '';
        $is_default = isset($_POST['is_default']) ? 1 : 0;

        if ($is_default) {
            // Xóa mặc định của các địa chỉ cũ
            $pdo->prepare("UPDATE user_addresses SET is_default = 0 WHERE user_id = ?")->execute([$user_id]);
        }

        $ins = $pdo->prepare("INSERT INTO user_addresses (user_id, receiver_name, phone, full_address, is_default) VALUES (?, ?, ?, ?, ?)");
        $ins->execute([$user_id, $recv_name, $recv_phone, $full_addr, $is_default]);
        $success_msg = "Đã thêm địa chỉ mới.";
    } elseif ($action === 'set_default_address') {
        $addr_id = $_POST['address_id'] ?? 0;
        $pdo->prepare("UPDATE user_addresses SET is_default = 0 WHERE user_id = ?")->execute([$user_id]);
        $pdo->prepare("UPDATE user_addresses SET is_default = 1 WHERE id = ? AND user_id = ?")->execute([$addr_id, $user_id]);
        $success_msg = "Đã đổi địa chỉ mặc định.";
    } elseif ($action === 'delete_address') {
        $addr_id = $_POST['address_id'] ?? 0;
        $pdo->prepare("DELETE FROM user_addresses WHERE id = ? AND user_id = ?")->execute([$addr_id, $user_id]);
        $success_msg = "Đã xoá địa chỉ.";
    }
}

// ==========================================
// LẤY DỮ LIỆU HIỂN THỊ
// ==========================================
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$addr_stmt = $pdo->prepare("SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC");
$addr_stmt->execute([$user_id]);
$addresses = $addr_stmt->fetchAll();

// Lấy dữ liệu Đơn hàng (Lấy tất cả để JS filter không cần load lại trang)
$sql_orders = "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC";
$orders_stmt = $pdo->prepare($sql_orders);
$orders_stmt->execute([$user_id]);
$orders = $orders_stmt->fetchAll();

// Include Header
require_once 'includes/header.php';
?>

<style>
    /* CSS Tùy chỉnh cho Profile */
    .profile-sidebar .nav-pills .nav-link {
        color: #475569 !important;
        /* Màu chữ đậm vừa đủ để luôn nhìn thấy, chống đè CSS */
        background-color: transparent !important;
        padding: 14px 22px;
        border-radius: 12px;
        /* Bo góc mềm mại hơn */
        margin-bottom: 8px;
        font-weight: 500;
        text-align: left;
        transition: all 0.3s ease;
        border: 1px solid transparent;
    }

    .profile-sidebar .nav-pills .nav-link:hover {
        background-color: #f1f5f9 !important;
        /* Nền xám nhạt khi hover */
        color: #1e293b !important;
        /* Chữ đen đậm khi hover */
        border-color: #e2e8f0;
    }

    .profile-sidebar .nav-pills .nav-link.active {
        background-color: #e0e7ff;
        /* Nền màu Primary rất nhạt (indigo-100) */
        color: #4f46e5 !important;
        /* Chữ màu Primary đậm nét (indigo-600) */
        font-weight: 600;
        border-color: #c7d2fe;
        box-shadow: 0 4px 6px -1px rgba(79, 70, 229, 0.1), 0 2px 4px -1px rgba(79, 70, 229, 0.06);
    }

    .avatar-wrapper {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        overflow: hidden;
        margin: 0 auto;
        border: 3px solid #e5e7eb;
        position: relative;
    }

    .avatar-wrapper img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .order-card {
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        margin-bottom: 1rem;
        overflow: hidden;
    }

    .order-header {
        background: #f9fafb;
        padding: 12px 20px;
        border-bottom: 1px solid #e5e7eb;
        display: flex;
        justify-content: space-between;
    }

    .order-body {
        padding: 20px;
    }

    .order-status {
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.85rem;
    }

    .status-pending_payment {
        color: #f59e0b;
    }

    .status-shipping {
        color: #3b82f6;
    }

    .status-completed {
        color: #10b981;
    }

    .status-cancelled {
        color: #ef4444;
    }

    .status-returned {
        color: #6b7280;
    }

    /* Tabs Đơn Hàng */
    .order-tab-link {
        color: #64748b;
        font-weight: 500;
        transition: all 0.2s;
    }

    .order-tab-link:hover {
        background-color: #f8fafc;
        color: #334155;
    }

    .order-tab-link.active {
        color: #4f46e5;
        font-weight: 700;
        background-color: transparent;
    }
</style>

<div class="container py-5">
    <div class="row">

        <!-- Sidebar Bên Trái -->
        <div class="col-md-3 mb-4">
            <div class="card border-0 shadow-sm rounded-4 profile-sidebar">
                <div class="card-body p-4 text-center border-bottom">
                    <div class="avatar-wrapper mb-3">
                        <img src="<?= $user['avatar'] ? htmlspecialchars($user['avatar']) : 'https://ui-avatars.com/api/?name=' . urlencode($user['full_name'] ?: $user['username'] ?: 'User') . '&background=random' ?>"
                            alt="Avatar">
                    </div>
                    <h5 class="fw-bold mb-1">
                        <?= htmlspecialchars($user['full_name'] ?: $user['username'] ?: 'Người dùng MISA') ?>
                    </h5>
                    <p class="text-muted small mb-0"><i class="fa-solid fa-pen"></i> Sửa hồ sơ</p>
                </div>
                <div class="card-body p-3">
                    <div class="nav flex-column nav-pills" id="v-pills-tab" role="tablist" aria-orientation="vertical">
                        <button class="nav-link active" id="v-pills-profile-tab" data-bs-toggle="pill"
                            data-bs-target="#v-pills-profile" type="button" role="tab"><i
                                class="fa-regular fa-user me-2 w-20px"></i> Tài khoản của tôi</button>
                        <button class="nav-link" id="v-pills-address-tab" data-bs-toggle="pill"
                            data-bs-target="#v-pills-address" type="button" role="tab"><i
                                class="fa-solid fa-location-dot me-2 w-20px"></i> Sổ địa chỉ</button>
                        <button class="nav-link" id="v-pills-password-tab" data-bs-toggle="pill"
                            data-bs-target="#v-pills-password" type="button" role="tab"><i
                                class="fa-solid fa-lock me-2 w-20px"></i> Đổi mật khẩu</button>
                        <button class="nav-link" id="v-pills-orders-tab" data-bs-toggle="pill"
                            data-bs-target="#v-pills-orders" type="button" role="tab"><i
                                class="fa-solid fa-clipboard-list me-2 w-20px"></i> Đơn mua</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Nội dung Tab Bên Phải -->
        <div class="col-md-9">
            <?php if ($success_msg): ?>
                <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                    <i class="fa-solid fa-circle-check me-2"></i> <?= htmlspecialchars($success_msg) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            <?php if ($error_msg): ?>
                <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i> <?= htmlspecialchars($error_msg) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="tab-content" id="v-pills-tabContent">

                <!-- TAB HỒ SƠ -->
                <div class="tab-pane fade show active" id="v-pills-profile" role="tabpanel" tabindex="0">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-header bg-white border-bottom p-4">
                            <h5 class="fw-bold mb-0">Hồ Sơ Của Tôi</h5>
                            <p class="text-muted small mb-0 mt-1">Quản lý thông tin hồ sơ để bảo mật tài khoản</p>
                        </div>
                        <div class="card-body p-4">
                            <form method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="action" value="update_profile">
                                <div class="row">
                                    <div class="col-md-8 pe-md-4 border-end-md">
                                        <div class="row mb-3 align-items-center">
                                            <label class="col-sm-3 col-form-label text-muted text-sm-end">Tên đăng
                                                nhập</label>
                                            <div class="col-sm-9">
                                                <input type="text" readonly class="form-control-plaintext"
                                                    value="<?= htmlspecialchars($user['username'] ?: 'Chưa có') ?>">
                                            </div>
                                        </div>
                                        <div class="row mb-3 align-items-center">
                                            <label class="col-sm-3 col-form-label text-muted text-sm-end">Họ &
                                                Tên</label>
                                            <div class="col-sm-9">
                                                <input type="text" class="form-control" name="full_name"
                                                    value="<?= htmlspecialchars($user['full_name'] ?? '') ?>">
                                            </div>
                                        </div>
                                        <div class="row mb-3 align-items-center">
                                            <label class="col-sm-3 col-form-label text-muted text-sm-end">Email</label>
                                            <div class="col-sm-9">
                                                <input type="email" class="form-control" name="email"
                                                    value="<?= htmlspecialchars($user['email']) ?>" required>
                                            </div>
                                        </div>
                                        <div class="row mb-3 align-items-center">
                                            <label class="col-sm-3 col-form-label text-muted text-sm-end">Số điện
                                                thoại</label>
                                            <div class="col-sm-9">
                                                <input type="text" class="form-control" name="phone"
                                                    value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                                            </div>
                                        </div>
                                        <div class="row mb-3 align-items-center">
                                            <label class="col-sm-3 col-form-label text-muted text-sm-end">Giới
                                                tính</label>
                                            <div class="col-sm-9">
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" type="radio" name="gender"
                                                        value="male" <?= $user['gender'] === 'male' ? 'checked' : '' ?>>
                                                    Nam
                                                </div>
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" type="radio" name="gender"
                                                        value="female" <?= $user['gender'] === 'female' ? 'checked' : '' ?>> Nữ
                                                </div>
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" type="radio" name="gender"
                                                        value="other" <?= $user['gender'] === 'other' ? 'checked' : '' ?>>
                                                    Khác
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row mb-4 align-items-center">
                                            <label class="col-sm-3 col-form-label text-muted text-sm-end">Ngày
                                                sinh</label>
                                            <div class="col-sm-9">
                                                <input type="date" class="form-control" name="dob"
                                                    value="<?= $user['dob'] ?>">
                                            </div>
                                        </div>
                                        <div class="row mb-3">
                                            <div class="col-sm-9 offset-sm-3">
                                                <button type="submit" class="btn btn-primary px-4">Lưu Thông
                                                    Tin</button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4 text-center pt-3">
                                        <div class="avatar-wrapper mb-3 mx-auto" style="width: 150px; height: 150px;">
                                            <img id="avatarPreview"
                                                src="<?= $user['avatar'] ? htmlspecialchars($user['avatar']) : 'https://ui-avatars.com/api/?name=' . urlencode($user['full_name'] ?: $user['username'] ?: 'User') . '&background=random' ?>">
                                        </div>
                                        <input type="file" name="avatar" id="avatarUpload" class="d-none"
                                            accept=".jpg,.jpeg,.png,.gif" onchange="previewAvatar(event)">
                                        <label for="avatarUpload" class="btn btn-outline-secondary btn-sm">Chọn Ảnh
                                            Mới</label>
                                        <div class="form-text mt-2">Dung lượng file tối đa 1 MB<br>Định dạng: .JPEG,
                                            .PNG</div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- TAB SỔ ĐỊA CHỈ -->
                <div class="tab-pane fade" id="v-pills-address" role="tabpanel" tabindex="0">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div
                            class="card-header bg-white border-bottom p-4 d-flex justify-content-between align-items-center">
                            <h5 class="fw-bold mb-0">Địa Chỉ Của Tôi</h5>
                            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal"
                                data-bs-target="#addAddressModal">
                                <i class="fa-solid fa-plus me-1"></i> Thêm địa chỉ mới
                            </button>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($addresses)): ?>
                                <div class="text-center py-5 text-muted">
                                    <i class="fa-regular fa-map px-3 py-3 rounded-circle bg-light fs-1 mb-3"></i>
                                    <p>Bạn chưa có địa chỉ nào được lưu.</p>
                                </div>
                            <?php else: ?>
                                <ul class="list-group list-group-flush border-0">
                                    <?php foreach ($addresses as $addr): ?>
                                        <li class="list-group-item p-4">
                                            <div class="row align-items-center">
                                                <div class="col-md-9">
                                                    <div class="mb-1">
                                                        <span
                                                            class="fw-bold me-2"><?= htmlspecialchars($addr['receiver_name']) ?></span>
                                                        <span class="text-muted">|
                                                            <?= htmlspecialchars($addr['phone']) ?></span>
                                                    </div>
                                                    <p class="text-muted mb-2 mb-md-0">
                                                        <?= htmlspecialchars($addr['full_address']) ?>
                                                    </p>
                                                    <?php if ($addr['is_default']): ?>
                                                        <span class="badge border border-primary text-primary mt-1">Mặc định</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="col-md-3 text-md-end mt-3 mt-md-0">
                                                    <!-- Action Buttons -->
                                                    <div class="d-flex flex-column align-items-md-end">
                                                        <div class="mb-2">
                                                            <form method="POST" class="d-inline">
                                                                <input type="hidden" name="action" value="delete_address">
                                                                <input type="hidden" name="address_id"
                                                                    value="<?= $addr['id'] ?>">
                                                                <button type="submit"
                                                                    class="btn btn-link link-danger p-0 text-decoration-none small"
                                                                    onclick="return confirm('Xoá địa chỉ này?')">Xoá</button>
                                                            </form>
                                                        </div>
                                                        <?php if (!$addr['is_default']): ?>
                                                            <form method="POST">
                                                                <input type="hidden" name="action" value="set_default_address">
                                                                <input type="hidden" name="address_id" value="<?= $addr['id'] ?>">
                                                                <button type="submit" class="btn btn-outline-secondary btn-sm">Thiết
                                                                    lập mặc định</button>
                                                            </form>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- TAB ĐỔI MẬT KHẨU -->
                <div class="tab-pane fade" id="v-pills-password" role="tabpanel" tabindex="0">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-header bg-white border-bottom p-4">
                            <h5 class="fw-bold mb-0">Đổi Mật Khẩu</h5>
                            <p class="text-muted small mb-0 mt-1">Để bảo mật tài khoản, vui lòng không chia sẻ mật khẩu
                                cho người khác</p>
                        </div>
                        <div class="card-body p-4 p-md-5">
                            <form method="POST" class="w-md-75 mx-auto">
                                <input type="hidden" name="action" value="change_password">
                                <div class="mb-4 row align-items-center">
                                    <label class="col-sm-4 col-form-label text-muted text-sm-end">Mật khẩu hiện
                                        tại</label>
                                    <div class="col-sm-8">
                                        <input type="password" name="old_password" class="form-control" required>
                                    </div>
                                </div>
                                <div class="mb-4 row align-items-center">
                                    <label class="col-sm-4 col-form-label text-muted text-sm-end">Mật khẩu mới</label>
                                    <div class="col-sm-8">
                                        <input type="password" name="new_password" class="form-control" required>
                                    </div>
                                </div>
                                <div class="mb-4 row align-items-center">
                                    <label class="col-sm-4 col-form-label text-muted text-sm-end">Xác nhận mật
                                        khẩu</label>
                                    <div class="col-sm-8">
                                        <input type="password" name="confirm_password" class="form-control" required>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-sm-8 offset-sm-4">
                                        <button type="submit" class="btn btn-primary px-4">Xác Nhận</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- TAB ĐƠN MUA -->
                <div class="tab-pane fade" id="v-pills-orders" role="tabpanel" tabindex="0">
                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-3">
                        <div class="d-flex flex-wrap bg-white position-relative" id="order-tabs-wrapper">
                            <?php
                            $tabs = [
                                'all' => 'Tất cả',
                                'pending_payment' => 'Chờ thanh toán',
                                'shipping' => 'Vận chuyển',
                                'completed' => 'Đã giao',
                                'cancelled' => 'Đã hủy',
                                'returned' => 'Trả hàng'
                            ];
                            foreach ($tabs as $k => $v) {
                                $active = ($k === 'all') ? 'active' : '';
                                echo "<a href='javascript:void(0)' onclick=\"filterOrders('$k', this)\" class='flex-grow-1 text-center py-3 text-decoration-none order-tab-link $active'>$v</a>";
                            }
                            ?>
                            <div id="tab-sliding-line" class="position-absolute bottom-0" style="height: 3px; background: #4f46e5; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); width: 16.666%; left: 0;"></div>
                        </div>
                    </div>

                    <div id="orders-container" style="min-height: 200px;">
                        <?php if (empty($orders)): ?>
                            <div class="card border-0 shadow-sm rounded-4 empty-orders">
                                <div class="card-body text-center py-5">
                                    <img src="https://cdn-icons-png.flaticon.com/512/11329/11329060.png" width="120"
                                        class="mb-3 opacity-50" alt="Empty">
                                    <p class="text-muted">Chưa có đơn hàng</p>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="card border-0 shadow-sm rounded-4 empty-orders mb-3" style="display:none;">
                                <div class="card-body text-center py-5">
                                    <img src="https://cdn-icons-png.flaticon.com/512/11329/11329060.png" width="120"
                                        class="mb-3 opacity-50" alt="Empty">
                                    <p class="text-muted">Không tìm thấy đơn hàng trong trạng thái này</p>
                                </div>
                            </div>
                            <?php foreach ($orders as $order): ?>
                                <?php
                                // Mapping status display
                                $status_text = $tabs[$order['status']] ?? 'Không rõ';
                                $status_class = 'status-' . $order['status'];

                                // Fetch items for this order (simplified for Profile logic)
                                $item_stmt = $pdo->prepare("SELECT oi.*, p.name, p.image_url FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ? LIMIT 2");
                                $item_stmt->execute([$order['id']]);
                                $items = $item_stmt->fetchAll();
                                ?>
                                <div class="order-card shadow-sm bg-white" data-status="<?= $order['status'] ?>" style="transition: opacity 0.3s ease, transform 0.3s ease;">
                                <div class="order-header">
                                    <div>
                                        <i class="fa-solid fa-store me-2"></i> MISA_SHOP_OFFICIAL
                                    </div>
                                    <div class="order-status <?= $status_class ?>">
                                        <?= $status_text ?>
                                    </div>
                                </div>
                                <div class="order-body">
                                    <?php foreach ($items as $item): ?>
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="me-3 border rounded overflow-hidden" style="width: 80px; height: 80px;">
                                                <img src="<?= htmlspecialchars($item['image_url'] ?: 'https://via.placeholder.com/80') ?>"
                                                    class="w-100 h-100" style="object-fit:cover;">
                                            </div>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1 text-truncate" style="max-width:300px;">
                                                    <?= htmlspecialchars($item['name']) ?>
                                                </h6>
                                                <div class="text-muted small">x<?= $item['quantity'] ?></div>
                                            </div>
                                            <div class="text-danger fw-bold">
                                                <?= number_format($item['price'], 0, ',', '.') ?> đ
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="order-header bg-white border-top justify-content-end align-items-center py-3">
                                    <span class="me-3">Thành tiền: <strong
                                            class="fs-5 text-danger"><?= number_format($order['total_amount'], 0, ',', '.') ?>
                                            đ</strong></span>
                                    <button class="btn btn-primary px-4">Chi tiết</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- Modal Thêm Địa Chỉ -->
<div class="modal fade" id="addAddressModal" tabindex="-1" aria-labelledby="addAddressModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="POST">
            <input type="hidden" name="action" value="add_address">
            <div class="modal-header">
                <h1 class="modal-title fs-5" id="addAddressModalLabel">Thêm địa chỉ mới</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <input type="text" name="receiver_name" class="form-control" placeholder="Họ và tên" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <input type="text" name="phone" class="form-control" placeholder="Số điện thoại" required>
                    </div>
                </div>
                <div class="mb-3">
                    <textarea name="full_address" class="form-control" rows="3"
                        placeholder="Địa chỉ cụ thể (Tòa nhà, tên đường, Phường/Xã, Quận/Huyện, Tỉnh/Thành phố)"
                        required></textarea>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_default" value="1"
                        id="defaultAddressCheck">
                    <label class="form-check-label" for="defaultAddressCheck">
                        Đặt làm địa chỉ mặc định
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Trở lại</button>
                <button type="submit" class="btn btn-primary px-4">Lưu</button>
            </div>
        </form>
    </div>
</div>

<script>
    // Lọc đơn hàng với hiệu ứng Slide JS
    function filterOrders(status, el) {
        // Animate line
        let siblings = Array.from(el.parentNode.children).filter(c => c.tagName === 'A');
        let index = siblings.indexOf(el);
        let lineWidth = 100 / siblings.length;
        document.getElementById('tab-sliding-line').style.left = (index * lineWidth) + '%';
        
        // Active status
        siblings.forEach(s => s.classList.remove('active'));
        el.classList.add('active');

        let cards = document.querySelectorAll('.order-card');
        let emptyState = document.querySelector('.empty-orders');
        let visibleCount = 0;

        // Slide out effect
        cards.forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(15px)';
        });

        setTimeout(() => {
            cards.forEach(card => {
                if (status === 'all' || card.getAttribute('data-status') === status) {
                    card.style.display = 'block';
                    visibleCount++;
                    // Slide in
                    setTimeout(() => {
                        card.style.opacity = '1';
                        card.style.transform = 'translateY(0)';
                    }, 50);
                } else {
                    card.style.display = 'none';
                }
            });

            if (visibleCount === 0) {
                if (emptyState) emptyState.style.display = 'block';
            } else {
                if (emptyState) emptyState.style.display = 'none';
            }
        }, 300); // Wait for transition
    }

    // Logic Preview Avatar
    function previewAvatar(event) {
        var reader = new FileReader();
        reader.onload = function () {
            var output = document.getElementById('avatarPreview');
            output.src = reader.result;
        };
        reader.readAsDataURL(event.target.files[0]);
    }

    // Giữ lại Tab sau khi reload trang (Trừ Tab Orders vì Orders được điều khiển bởi URL Query Param)
    document.addEventListener("DOMContentLoaded", function () {
        const urlParams = new URLSearchParams(window.location.search);
        // Kiểm tra hash location để focus
        if (location.hash) {
            let triggerEl = document.querySelector(location.hash + '-tab');
            if (triggerEl) {
                let tab = new bootstrap.Tab(triggerEl);
                tab.show();
            }
        }
    });
</script>

<?php require_once 'includes/footer.php'; ?>