<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Validate admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}
require_once __DIR__ . '/../../config/database.php';

// Tính doanh thu tháng này
$this_month = date('Y-m');
$last_month = date('Y-m', strtotime('-1 month'));

$stmtThis = $pdo->prepare("SELECT SUM(total_amount) FROM orders WHERE status = 'completed' AND DATE_FORMAT(created_at, '%Y-%m') = ?");
$stmtThis->execute([$this_month]);
$revenue_this = (float)$stmtThis->fetchColumn();

// Doanh thu tháng trước
$stmtLast = $pdo->prepare("SELECT SUM(total_amount) FROM orders WHERE status = 'completed' AND DATE_FORMAT(created_at, '%Y-%m') = ?");
$stmtLast->execute([$last_month]);
$revenue_last = (float)$stmtLast->fetchColumn();

$growth = 0;
if ($revenue_last > 0) {
    $growth = (($revenue_this - $revenue_last) / $revenue_last) * 100;
} else if ($revenue_this > 0) {
    $growth = 100; 
}
$growth_color = '';
$growth_icon = '';
if ($growth > 0) {
    $growth_color = 'text-success';
    $growth_icon = 'fa-arrow-trend-up';
} elseif ($growth < 0) {
    $growth_color = 'text-danger';
    $growth_icon = 'fa-arrow-trend-down';
} else {
    $growth_color = 'text-secondary';
    $growth_icon = 'fa-minus';
}

// Get admin details
$stmtAdmin = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmtAdmin->execute([$_SESSION['user_id']]);
$admin = $stmtAdmin->fetch();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MISA Shop - Quản Trị Hệ Thống</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --sidebar-width: 250px;
            --topbar-height: 70px;
            --admin-bg: #f8fafc;
            --admin-primary: #4f46e5;
        }
        body { background-color: var(--admin-bg); font-family: 'Inter', sans-serif; overflow-x: hidden; color: #334155; }
        
        /* Layout Structure */
        .sidebar { width: var(--sidebar-width); height: 100vh; position: fixed; top: 0; left: 0; background: #fff; z-index: 1000; transition: 0.3s; border-right: 1px solid #e2e8f0; }
        .topbar { height: var(--topbar-height); position: fixed; top: 0; right: 0; width: calc(100% - var(--sidebar-width)); background: #fff; z-index: 999; border-bottom: 1px solid #e2e8f0; transition: 0.3s; padding: 0 1.5rem; display: flex; align-items: center; justify-content: space-between; }
        .main-content { margin-left: var(--sidebar-width); margin-top: var(--topbar-height); padding: 1.5rem 2rem; transition: 0.3s; min-height: calc(100vh - var(--topbar-height)); }
        
        /* Dashboard UI Elements */
        .stat-card { background: #fff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.02); }
        .stat-icon { width: 52px; height: 52px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; }
        
        /* Topbar Header Utilities */
        .topbar-icon { font-size: 1.25rem; color: #64748b; cursor: pointer; position: relative; margin-left: 1rem; transition: color 0.2s; }
        .topbar-icon:hover { color: var(--admin-primary); }
        .avatar-top { width: 42px; height: 42px; border-radius: 50%; object-fit: cover; border: 2px solid #e2e8f0; }
        .cursor-pointer { cursor: pointer; }
        
        /* Sidebar Menu Classes */
        .hover-bg-light:hover { background-color: #f1f5f9; color: var(--admin-primary) !important; }
        .hover-bg-light:hover i { color: var(--admin-primary) !important; }
        .w-20px { width: 24px; text-align: center; }
    </style>
</head>
<body>

    <!-- TOPBAR -->
    <header class="topbar">
        <div class="d-flex align-items-center">
            <div class="revenue-box d-none d-md-flex flex-column justify-content-center">
                <span class="text-muted fw-medium" style="font-size: 0.75rem; text-transform:uppercase; letter-spacing:0.5px;">Doanh thu T<?= date('n/Y') ?></span>
                <div class="d-flex align-items-end gap-3">
                    <div class="fw-bold fs-5 text-dark" style="line-height:1.2;"><?= number_format($revenue_this, 0, ',', '.') ?> <span class="fs-6">đ</span></div>
                    <?php if($growth !== 0): ?>
                    <div class="small <?= $growth_color ?> fw-medium" style="margin-bottom:2px;">
                        <i class="fa-solid <?= $growth_icon ?>"></i> <?= abs(round($growth, 1)) ?>% tháng trước
                    </div>
                    <?php else: ?>
                    <div class="small text-muted fw-medium" style="margin-bottom:2px;">
                        Chưa có biến động
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-3">
            <div class="topbar-icon" title="Ngôn ngữ hiện tại"><i class="fa-solid fa-earth-asia"></i></div>
            <div class="topbar-icon" title="Hộp thư chờ">
                <i class="fa-regular fa-envelope"></i>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:0.6rem; transform: translate(-50%, -10%);">1</span>
            </div>
            <div class="topbar-icon" title="Thông báo tổng">
                <i class="fa-regular fa-bell"></i>
                <span class="position-absolute top-0 start-100 translate-middle p-1 bg-warning border border-light rounded-circle" style="transform: translate(-60%, 20%);"></span>
            </div>
            
            <div class="vr mx-2 text-muted"></div>
            
            <div class="dropdown">
                <div class="d-flex align-items-center gap-2 cursor-pointer" data-bs-toggle="dropdown" aria-expanded="false">
                    <div class="text-end d-none d-sm-block">
                        <div class="fw-bold text-dark" style="font-size: 0.9rem;"><?= htmlspecialchars($admin['full_name'] ?: $admin['username']) ?></div>
                        <div class="text-muted" style="font-size: 0.75rem;">Administrator</div>
                    </div>
                    <?php $ava = $admin['avatar'] ? '../'.htmlspecialchars($admin['avatar']) : 'https://ui-avatars.com/api/?name='.urlencode($admin['username']).'&background=4f46e5&color=fff'; ?>
                    <img src="<?= $ava ?>" class="avatar-top">
                </div>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2 rounded-3">
                    <li><a class="dropdown-item py-2" href="../index.php"><i class="fa-solid fa-house me-2 w-20px text-muted"></i>Quay lại Shop</a></li>
                    <li><a class="dropdown-item py-2" href="../profile.php"><i class="fa-regular fa-user me-2 w-20px text-muted"></i>Hồ sơ</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item py-2 text-danger" href="../logout.php"><i class="fa-solid fa-arrow-right-from-bracket me-2 w-20px"></i>Đăng xuất</a></li>
                </ul>
            </div>
        </div>
    </header>
