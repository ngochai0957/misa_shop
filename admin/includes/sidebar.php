    <!-- SIDEBAR -->
    <aside class="sidebar d-flex flex-column h-100 pb-3">
        <!-- Logo -->
        <a href="index.php" class="p-4 d-flex align-items-center gap-2 border-bottom text-decoration-none" style="height: var(--topbar-height);">
            <div class="bg-primary text-white rounded-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 36px; height: 36px; font-size: 1.1rem;">
                <i class="fa-solid fa-store"></i>
            </div>
            <h5 class="fw-bold mb-0 text-dark" style="letter-spacing: -0.5px;">MISA ADMIN</h5>
        </a>
        
        <!-- Menu -->
        <div class="p-3 flex-grow-1 overflow-auto">
            <p class="text-uppercase text-muted fw-bold mb-3 ms-2 mt-2" style="font-size:0.7rem; letter-spacing:0.8px;">Bảng Điều Khiển</p>
            <ul class="nav nav-pills flex-column mb-auto gap-1">
                <li class="nav-item">
                    <?php $basename = basename($_SERVER['PHP_SELF']); ?>
                    <a href="index.php" class="nav-link fw-medium py-2 px-3 rounded-3 <?= $basename == 'index.php' ? 'active shadow-sm' : 'text-secondary hover-bg-light' ?>" style="<?= $basename == 'index.php' ? 'background:#4f46e5; color:#fff;' : '' ?>">
                        <i class="fa-solid fa-chart-pie me-2 w-20px <?= $basename == 'index.php' ? 'text-white' : 'text-muted' ?>"></i> Tổng quan
                    </a>
                </li>
            </ul>

            <p class="text-uppercase text-muted fw-bold mb-3 ms-2 mt-4" style="font-size:0.7rem; letter-spacing:0.8px;">Quản Lý Kinh Doanh</p>
            <ul class="nav nav-pills flex-column mb-auto gap-1">
                <li class="nav-item">
                    <a href="products.php" class="nav-link fw-medium py-2 px-3 rounded-3 <?= $basename == 'products.php' ? 'active shadow-sm' : 'text-secondary hover-bg-light' ?>" style="<?= $basename == 'products.php' ? 'background:#4f46e5; color:#fff;' : '' ?>">
                        <i class="fa-solid fa-box-open me-2 w-20px <?= $basename == 'products.php' ? 'text-white' : 'text-muted' ?>"></i> Sản phẩm
                    </a>
                </li>
                <li class="nav-item">
                    <a href="#" class="nav-link text-secondary fw-medium py-2 px-3 rounded-3 hover-bg-light">
                        <i class="fa-solid fa-tags me-2 w-20px text-muted"></i> Tệp danh mục
                    </a>
                </li>
                <li class="nav-item">
                    <a href="#" class="nav-link text-secondary fw-medium py-2 px-3 rounded-3 hover-bg-light d-flex justify-content-between align-items-center">
                        <div><i class="fa-solid fa-clipboard-list me-2 w-20px text-muted"></i> Đơn hàng</div>
                        <span class="badge bg-danger rounded-pill px-2">9</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="#" class="nav-link text-secondary fw-medium py-2 px-3 rounded-3 hover-bg-light">
                        <i class="fa-solid fa-users me-2 w-20px text-muted"></i> Khách hàng
                    </a>
                </li>
            </ul>
        </div>
        
        <!-- Info Footer -->
        <div class="p-4 border-top">
            <div class="text-muted d-flex align-items-center gap-2">
                <i class="fa-solid fa-circle-check text-success fs-5"></i>
                <div style="font-size: 0.75rem;">
                    <strong>Hệ thống Ổn định</strong><br>
                    Phiên bản 1.0.0
                </div>
            </div>
        </div>
    </aside>
