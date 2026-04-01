<?php
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

// 1. Tổng đơn hàng đã xác nhận (shipping, completed)
$stmt = $pdo->query("SELECT count(id) FROM orders WHERE status IN ('shipping', 'completed')");
$confirmed_orders = $stmt->fetchColumn() ?: 0;

// 2. Số lượt truy cập (từ bảng page_views)
$stmt2 = $pdo->query("SELECT SUM(views) FROM page_views");
$total_views = $stmt2->fetchColumn() ?: 0;

// 3. Sản phẩm bán chạy nhất
$stmt3 = $pdo->query("
    SELECT p.name, SUM(oi.quantity) as total_sold
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.status != 'cancelled'
    GROUP BY oi.product_id
    ORDER BY total_sold DESC
    LIMIT 1
");
$best_seller = $stmt3->fetch();
$best_seller_name = $best_seller ? $best_seller['name'] : 'Chưa có dữ liệu';
$best_seller_qty = $best_seller ? $best_seller['total_sold'] : 0;

// 4. Khách hàng mới (Tháng này)
$this_month = date('Y-m');
$stmt4 = $pdo->prepare("SELECT count(id) FROM users WHERE role='user' AND DATE_FORMAT(created_at, '%Y-%m') = ?");
$stmt4->execute([$this_month]);
$new_users = $stmt4->fetchColumn() ?: 0;

// Lấy dữ liệu 7 ngày gần nhất cho Biểu đồ
$chart_labels = [];
$chart_data = [];
for($i=6; $i>=0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $chart_labels[] = date('d/m', strtotime("-$i days"));
    
    // Revenue of that date
    $st = $pdo->prepare("SELECT SUM(total_amount) FROM orders WHERE status = 'completed' AND DATE(created_at) = ?");
    $st->execute([$date]);
    $rev = $st->fetchColumn() ?: 0;
    $chart_data[] = $rev;
}

// 5 đơn hàng mới nhất cần xử lý
$recentStmt = $pdo->query("
    SELECT o.*, u.full_name, u.username 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC 
    LIMIT 5
");
$recent_orders = $recentStmt->fetchAll();

function getStatusBadge($status) {
    switch($status) {
        case 'pending_payment': return '<span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i> Chờ thanh toán</span>';
        case 'shipping': return '<span class="badge bg-primary"><i class="fa-solid fa-truck-fast me-1"></i> Đang giao</span>';
        case 'completed': return '<span class="badge bg-success"><i class="fa-solid fa-check me-1"></i> Đã giao</span>';
        case 'cancelled': return '<span class="badge bg-danger"><i class="fa-solid fa-xmark me-1"></i> Đã hủy</span>';
        case 'returned': return '<span class="badge bg-secondary"><i class="fa-solid fa-rotate-left me-1"></i> Trả hàng</span>';
        default: return '<span class="badge bg-light text-dark">Lỗi</span>';
    }
}
?>

<main class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Bảng Điều Khiển</h4>
            <p class="text-muted mb-0 small">Tổng quan tình hình kinh doanh của cửa hàng hôm nay</p>
        </div>
        <div>
            <button class="btn btn-primary d-flex align-items-center gap-2 shadow-sm rounded-3 px-3 py-2">
                <i class="fa-solid fa-download"></i> Báo cáo
            </button>
        </div>
    </div>

    <!-- 4 Khối Thống Kê (Top Widgets) -->
    <div class="row g-4 mb-4">
        <div class="col-12 col-md-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-icon bg-success bg-opacity-10 text-success me-3">
                    <i class="fa-solid fa-clipboard-check"></i>
                </div>
                <div>
                    <div class="text-muted fw-bold mb-1" style="font-size:0.75rem; text-transform:uppercase; letter-spacing:0.5px;">Đơn Lập Thành Công</div>
                    <h3 class="fw-bold mb-0 text-dark"><?= number_format($confirmed_orders) ?></h3>
                </div>
            </div>
        </div>
        
        <div class="col-12 col-md-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-icon bg-info bg-opacity-10 text-info me-3">
                    <i class="fa-solid fa-eye"></i>
                </div>
                <div>
                    <div class="text-muted fw-bold mb-1" style="font-size:0.75rem; text-transform:uppercase; letter-spacing:0.5px;">Lượt Xem Website</div>
                    <h3 class="fw-bold mb-0 text-dark"><?= number_format($total_views) ?></h3>
                </div>
            </div>
        </div>
        
        <div class="col-12 col-md-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-icon bg-warning bg-opacity-10 text-warning me-3">
                    <i class="fa-solid fa-crown"></i>
                </div>
                <div style="overflow: hidden;">
                    <div class="text-muted fw-bold mb-1" style="font-size:0.75rem; text-transform:uppercase; letter-spacing:0.5px;">Best Seller</div>
                    <h5 class="fw-bold mb-0 text-dark text-truncate" title="<?= htmlspecialchars($best_seller_name) ?>">
                        <?= htmlspecialchars($best_seller_name ?: 'Chưa có') ?>
                    </h5>
                    <?php if($best_seller_qty > 0): ?>
                    <small class="text-success"><i class="fa-solid fa-fire me-1"></i>Đã bán <?= $best_seller_qty ?></small>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-12 col-md-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #f3e8ff; color: #9333ea;">
                    <i class="fa-solid fa-user-plus"></i>
                </div>
                <div>
                    <div class="text-muted fw-bold mb-1" style="font-size:0.75rem; text-transform:uppercase; letter-spacing:0.5px;">KH Mới Tháng Này</div>
                    <h3 class="fw-bold mb-0 text-dark"><?= number_format($new_users) ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- Biểu Đồ Doanh Thu (Chart.js) -->
        <div class="col-12 col-xl-7">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-0 px-4 d-flex justify-content-between">
                    <h6 class="fw-bold text-dark mb-0">Biểu Đồ Doanh Thu Dòng Tiền (7 Ngày)</h6>
                </div>
                <div class="card-body p-4 w-100">
                    <canvas id="revenueChart" height="280"></canvas>
                </div>
            </div>
        </div>

        <!-- Bảng Đơn Hàng Mới Nhất -->
        <div class="col-12 col-xl-5">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white border-bottom pt-4 pb-3 px-4 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold text-dark mb-0">Hoạt Động Gần Đây</h6>
                    <a href="#" class="text-decoration-none small fw-medium" style="color:var(--admin-primary)">Xem tất cả</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light text-muted small" style="font-size: 0.8rem;">
                                <tr>
                                    <th class="ps-4 fw-medium border-0 py-3">MÃ ĐƠN</th>
                                    <th class="fw-medium border-0 py-3">KHÁCH HÀNG</th>
                                    <th class="fw-medium border-0 py-3 text-end">TỔNG TIỀN</th>
                                    <th class="pe-4 fw-medium border-0 py-3 text-end">TRẠNG THÁI</th>
                                </tr>
                            </thead>
                            <tbody style="font-size: 0.9rem;">
                                <?php if(empty($recent_orders)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">Chưa có đơn hàng nào.</td>
                                </tr>
                                <?php endif; ?>
                                <?php foreach($recent_orders as $o): ?>
                                <tr>
                                    <td class="ps-4 fw-bold text-dark">#<?= str_pad($o['id'], 5, '0', STR_PAD_LEFT) ?></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="bg-light rounded-circle d-flex align-items-center justify-content-center text-primary fw-bold" style="width:28px; height:28px; font-size:0.7rem;">
                                                <?= strtoupper(substr($o['full_name'] ?: $o['username'] ?: 'U', 0, 1)) ?>
                                            </div>
                                            <span class="text-dark fw-medium"><?= htmlspecialchars($o['full_name'] ?: $o['username'] ?: 'Khách hàng') ?></span>
                                        </div>
                                    </td>
                                    <td class="text-end fw-bold text-danger"><?= number_format($o['total_amount'], 0, ',', '.') ?>đ</td>
                                    <td class="pe-4 text-end"><?= getStatusBadge($o['status']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const ctx = document.getElementById('revenueChart').getContext('2d');
    
    // Gradient Color cho Line
    let gradient = ctx.createLinearGradient(0, 0, 0, 400);
    gradient.addColorStop(0, 'rgba(79, 70, 229, 0.5)'); // Indigo
    gradient.addColorStop(1, 'rgba(79, 70, 229, 0.0)');
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($chart_labels) ?>,
            datasets: [{
                label: 'Doanh thu (VNĐ)',
                data: <?= json_encode($chart_data) ?>,
                borderColor: '#4f46e5',
                backgroundColor: gradient,
                borderWidth: 3,
                pointBackgroundColor: '#ffffff',
                pointBorderColor: '#4f46e5',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6,
                fill: true,
                tension: 0.4 // Làm mượt đường line (Curve)
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#1b1b1b',
                    padding: 12,
                    callbacks: {
                        label: function(context) {
                            let label = context.dataset.label || '';
                            if (label) label += ': ';
                            if (context.parsed.y !== null) {
                                label += new Intl.NumberFormat('vi-VN').format(context.parsed.y) + ' đ';
                            }
                            return label;
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false, drawBorder: false },
                    ticks: { color: '#94a3b8', font: { family: "'Inter', sans-serif" } }
                },
                y: {
                    grid: { color: '#f1f5f9', borderDash: [5, 5], drawBorder: false },
                    ticks: {
                        color: '#94a3b8',
                        font: { family: "'Inter', sans-serif" },
                        callback: function(value, index, values) {
                            if(value >= 1000000) return (value / 1000000) + ' Tr';
                            return value / 1000 + ' k';
                        }
                    },
                    beginAtZero: true
                }
            }
        }
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
