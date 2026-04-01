<?php
require_once 'includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section mb-5">
    <div class="container relative z-10">
        <h1 class="hero-title">Thời trang dẫn đầu xu hướng</h1>
        <p class="lead text-light mb-4 fs-4 opacity-75">Khám phá bộ sưu tập mùa mới nhất với phong cách độc đáo của MISA</p>
        <a href="products.php" class="btn btn-primary btn-lg rounded-pill px-5 py-3 fs-5 shadow-lg">Mua Sắm Ngay <i class="fa-solid fa-arrow-right ms-2"></i></a>
    </div>
</section>

<!-- Bộ Sưu Tập Nổi Bật -->
<section class="container mb-5">
    <div class="d-flex justify-content-between align-items-end mb-4">
        <div>
            <h2 class="fw-bold fs-2 text-dark">Sản Phẩm Mới</h2>
            <div class="bg-primary rounded mb-3" style="width: 60px; height: 4px;"></div>
        </div>
        <a href="products.php" class="text-decoration-none fw-semibold text-primary">Xem tất cả <i class="fa-solid fa-angle-right ms-1"></i></a>
    </div>

    <div class="row g-4">
        <!-- Vòng lặp mẫu cho sản phẩm. Sau này sẽ query từ PHP MySQL -->
        <?php for($i = 1; $i <= 4; $i++): ?>
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card product-card">
                <?php if($i == 1 || $i == 3): ?>
                    <span class="product-badge">NEW</span>
                <?php endif; ?>
                <div class="product-image-container">
                    <img src="https://images.unsplash.com/photo-1515886657613-9f3515b0c78f?auto=format&fit=crop&w=500&q=80" alt="Product" class="product-image">
                </div>
                <div class="card-body p-4 d-flex flex-column">
                    <h5 class="card-title fw-bold text-truncate mb-1">Áo Thun Thời Trang Nữ Phong Cách Hàn Quốc <?=$i?></h5>
                    <p class="text-muted small mb-3">Danh mục: Áo thun</p>
                    <div class="mt-auto d-flex justify-content-between align-items-center">
                        <span class="fs-5 fw-bold text-danger">350.000đ</span>
                        <a href="cart.php?action=add&id=<?=$i?>" class="btn btn-primary btn-sm rounded-circle" style="width:36px; height:36px; padding: 6px 0;" title="Thêm vào giỏ">
                            <i class="fa-solid fa-plus"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endfor; ?>
    </div>
</section>

<!-- Banner Khuyến Mãi -->
<section class="container mb-5 mt-5">
    <div class="rounded-4 overflow-hidden position-relative shadow-lg" style="background: linear-gradient(135deg, #ec4899, #8b5cf6); padding: 4rem 2rem;">
        <div class="row align-items-center">
            <div class="col-lg-6 text-white z-10 px-md-5 text-center text-md-start">
                <span class="badge bg-white text-dark rounded-pill px-3 py-2 fw-bold mb-3">MISA MEMBER</span>
                <h2 class="display-5 fw-bold mb-3 mt-2">Giảm Giá Mùa Hè</h2>
                <p class="lead mb-4 opacity-75">Trở thành thành viên để nhận ngay voucher giảm 20% cho đơn hàng đầu tiên.</p>
                <a href="login.php" class="btn btn-light btn-lg px-4 rounded-pill fw-bold text-primary">Đăng Ký Ngay</a>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
