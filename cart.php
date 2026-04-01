<?php require_once 'includes/header.php'; ?>
<div class="container mt-5">
    <h2 class="fw-bold mb-4 fs-3">Giỏ Hàng Của Bạn</h2>
    <div class="row">
        <!-- Cart Items -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-4">
                    <div class="table-responsive">
                        <table class="table align-middle border-light">
                            <thead class="table-light text-muted small">
                                <tr>
                                    <th scope="col" style="width: 50%;">SẢN PHẨM</th>
                                    <th scope="col">ĐƠN GIÁ</th>
                                    <th scope="col" class="text-center">SỐ LƯỢNG</th>
                                    <th scope="col" class="text-end">TỔNG</th>
                                    <th scope="col"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php for($i=1; $i<=2; $i++): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="https://images.unsplash.com/photo-1576566588028-4147f3842f27?fit=crop&w=100&h=100&q=80" class="rounded-3 shadow-sm me-3" alt="Áo thun" style="width: 80px; height: 80px; object-fit: cover;">
                                            <div>
                                                <h6 class="fw-bold mb-1">Áo Thun Nữ Hàn Quốc <?=$i?></h6>
                                                <small class="text-muted">Kích cỡ: M</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="fw-semibold">300.000đ</td>
                                    <td>
                                        <div class="input-group input-group-sm mx-auto" style="width: 100px;">
                                            <button class="btn btn-outline-secondary" type="button">-</button>
                                            <input type="text" class="form-control text-center bg-light border-secondary" value="1">
                                            <button class="btn btn-outline-secondary" type="button">+</button>
                                        </div>
                                    </td>
                                    <td class="fw-bold text-danger text-end">300.000đ</td>
                                    <td class="text-end">
                                        <button class="btn btn-light btn-sm text-danger rounded-circle"><i class="fa-solid fa-trash"></i></button>
                                    </td>
                                </tr>
                                <?php endfor; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <a href="products.php" class="text-decoration-none fw-semibold text-primary"><i class="fa-solid fa-arrow-left me-2"></i>Tiếp tục mua sắm</a>
        </div>

        <!-- Order Summary -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 bg-light">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-4">Tóm Tắt Đơn Hàng</h5>
                    
                    <div class="d-flex justify-content-between mb-3 text-muted">
                        <span>Tạm tính</span>
                        <span class="fw-semibold text-dark">600.000đ</span>
                    </div>
                    <div class="d-flex justify-content-between mb-3 text-muted">
                        <span>Phí giao hàng</span>
                        <span class="fw-semibold text-dark">30.000đ</span>
                    </div>
                    <div class="d-flex justify-content-between mb-3 text-muted">
                        <span>Giảm giá</span>
                        <span class="fw-semibold text-success">-50.000đ</span>
                    </div>
                    
                    <hr class="border-secondary my-4">
                    
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <span class="fw-bold">Tổng cộng</span>
                        <span class="fs-4 fw-bold text-danger">580.000đ</span>
                    </div>

                    <div class="input-group mb-4">
                        <input type="text" class="form-control" placeholder="Mã giảm giá">
                        <button class="btn btn-outline-secondary" type="button">Áp dụng</button>
                    </div>

                    <a href="checkout.php" class="btn btn-primary w-100 py-3 rounded-3 fw-bold shadow-sm">Tiến Hành Thanh Toán <i class="fa-solid fa-credit-card ms-2"></i></a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
