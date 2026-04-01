<?php
require_once 'includes/header.php';
?>
<div class="container mt-5">
    <div class="row">
        <!-- Sidebar Filter -->
        <div class="col-lg-3 mb-4">
            <div class="card border-0 shadow-sm rounded-4 sticky-top" style="top: 100px; z-index:10;">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-4">Lọc Sản Phẩm</h5>
                    
                    <h6 class="fw-semibold mb-3">Danh mục</h6>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" value="1" id="cat1">
                        <label class="form-check-label text-muted" for="cat1">Áo thun (12)</label>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" value="2" id="cat2">
                        <label class="form-check-label text-muted" for="cat2">Quần Jean (8)</label>
                    </div>
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" value="3" id="cat3">
                        <label class="form-check-label text-muted" for="cat3">Áo khoác (5)</label>
                    </div>
                    
                    <h6 class="fw-semibold mb-3">Mức giá</h6>
                    <input type="range" class="form-range" min="0" max="5" id="priceRange">
                    <div class="d-flex justify-content-between text-muted small mt-1">
                        <span>0đ</span>
                        <span>2.000.000đ</span>
                    </div>

                    <button class="btn btn-outline-primary w-100 mt-4">Áp Dụng Lọc</button>
                </div>
            </div>
        </div>

        <!-- Product Grid -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
                <h2 class="fw-bold m-0 fs-3">Tất Cả Sản Phẩm</h2>
                <div class="d-flex align-items-center">
                    <label class="me-2 text-muted text-nowrap">Sắp xếp:</label>
                    <select class="form-select border-0 shadow-sm bg-light">
                        <option>Mới nhất</option>
                        <option>Giá tăng dần</option>
                        <option>Giá giảm dần</option>
                    </select>
                </div>
            </div>

            <div class="row g-4 mb-5">
                <?php for($i = 1; $i <= 6; $i++): ?>
                <div class="col-12 col-sm-6 col-md-4">
                    <div class="card product-card h-100">
                        <div class="product-image-container">
                            <img src="https://images.unsplash.com/photo-1576566588028-4147f3842f27?auto=format&fit=crop&w=500&q=80" alt="Product" class="product-image">
                        </div>
                        <div class="card-body p-3 d-flex flex-column">
                            <h6 class="card-title fw-bold text-truncate mb-1">Mẫu Áo Phong Cách <?=$i?></h6>
                            <p class="text-muted small mb-2">Kho: 15</p>
                            <div class="mt-auto d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-danger">300.000đ</span>
                                <a href="cart.php?action=add&id=<?=$i?>" class="btn btn-primary btn-sm rounded-circle d-flex align-items-center justify-content-center" style="width:32px; height:32px;">
                                    <i class="fa-solid fa-cart-plus"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endfor; ?>
            </div>
            
            <!-- Pagination -->
            <nav aria-label="Page navigation" class="mt-4">
                <ul class="pagination justify-content-center">
                    <li class="page-item disabled"><a class="page-link" href="#"><i class="fa-solid fa-angle-left"></i></a></li>
                    <li class="page-item active"><a class="page-link" href="#">1</a></li>
                    <li class="page-item"><a class="page-link" href="#">2</a></li>
                    <li class="page-item"><a class="page-link" href="#">3</a></li>
                    <li class="page-item"><a class="page-link" href="#"><i class="fa-solid fa-angle-right"></i></a></li>
                </ul>
            </nav>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
