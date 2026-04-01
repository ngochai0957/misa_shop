<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../config/database.php';

// Phân quyền
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$admin_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Hàm Ghi Log (Audit Trail)
function logAdminAction($pdo, $admin_id, $type, $target, $target_id, $desc) {
    try {
        $stmt = $pdo->prepare("INSERT INTO admin_action_logs (admin_id, action_type, target_table, target_id, description) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$admin_id, $type, $target, $target_id, $desc]);
    } catch(PDOException $e) {} // Bỏ qua lỗi log phụ
}

// XỬ LÝ POST YÊU CẦU: THÊM, SỬA, XOÁ
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $id = $_POST['id'] ?? null;
        $name = trim($_POST['name'] ?? '');
        $cat_id = $_POST['category_id'] ?? null;
        $price = str_replace(',', '', $_POST['price'] ?? 0); // Loai bo dau phay neu co
        $stock = (int)($_POST['stock'] ?? 0);
        $desc = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'active';

        if(empty($cat_id)) $cat_id = null;

        if (empty($name) || $price <= 0) {
            $error = "Tên và giá sản phẩm không được hợp lệ.";
        } else {
            // Upload ảnh (nếu có)
            $img_url = $_POST['current_image'] ?? '';
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['image'];
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                    if(!is_dir('../assets/img/products')) {
                        mkdir('../assets/img/products', 0777, true);
                    }
                    $newName = 'prod_' . time() . '_' . rand(100, 999) . '.' . $ext;
                    $dest = '../assets/img/products/' . $newName;
                    if (move_uploaded_file($file['tmp_name'], $dest)) {
                        $img_url = 'assets/img/products/' . $newName; // Đường dẫn tương đối dùng cho CSDL
                    }
                } else {
                    $error = "Định dạng file ảnh không được hỗ trợ.";
                }
            }

            if (!$error) {
                if ($action === 'add') {
                    $stmt = $pdo->prepare("INSERT INTO products (category_id, name, description, price, stock, image_url, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$cat_id, $name, $desc, $price, $stock, $img_url, $status]);
                    $new_id = $pdo->lastInsertId();
                    logAdminAction($pdo, $admin_id, 'CREATE', 'products', $new_id, "Tạo mới: $name (Giá: ".number_format($price)."đ)");
                    $message = "Sản phẩm đã được tạo thành công.";
                } else {
                    $stmt = $pdo->prepare("UPDATE products SET category_id=?, name=?, description=?, price=?, stock=?, image_url=?, status=? WHERE id=?");
                    $stmt->execute([$cat_id, $name, $desc, $price, $stock, $img_url, $status, $id]);
                    logAdminAction($pdo, $admin_id, 'UPDATE', 'products', $id, "Cập nhật SP: $name (SL: $stock)");
                    $message = "Lưu thay đổi thành công.";
                }
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        
        // KIỂM TRA XOÁ MỀM HAY CỨNG
        $check = $pdo->prepare("SELECT id FROM order_items WHERE product_id = ? LIMIT 1");
        $check->execute([$id]);
        if ($check->fetch()) {
            // Đã bán: Chỉ được phép ẩn (Xoá Mềm)
            $pdo->prepare("UPDATE products SET status = 'inactive' WHERE id = ?")->execute([$id]);
            logAdminAction($pdo, $admin_id, 'SOFT_DELETE', 'products', $id, "Buộc XÓA MỀM (Ẩn đi) vì Sản phẩm đã dính Đơn hàng.");
            $message = "Đã ẩn sản phẩm (Không thể xoá vĩnh viễn đi do ảnh hưởng báo cáo lịch sử đơn hàng của khách).";
        } else {
            // Chưa từng bán: Xoá gốc luôn
            $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);
            logAdminAction($pdo, $admin_id, 'HARD_DELETE', 'products', $id, "Xoá vĩnh viễn Sản phẩm không phát sinh đơn.");
            $message = "Đã xoá vĩnh viễn Sản phẩm khỏi CSLD.";
        }
    }
}

// LẤY DATA
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
$products = $pdo->query("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC")->fetchAll();
$logs = $pdo->query("SELECT l.*, u.username FROM admin_action_logs l JOIN users u ON u.id = l.admin_id ORDER BY l.id DESC LIMIT 50")->fetchAll();

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<main class="main-content">
    
    <!-- TABS NỘI DUNG -->
    <ul class="nav nav-tabs border-0 mb-4 fw-medium" id="productTabs" role="tablist">
        <li class="nav-item border-0">
            <a class="nav-link text-dark active px-4 py-3 bg-white shadow-sm rounded-top-3 border-0" id="list-tab" data-bs-toggle="tab" href="#list" role="tab">Kho Hàng Hiển Thị</a>
        </li>
        <li class="nav-item border-0 ms-2">
            <a class="nav-link text-dark text-muted px-4 py-3 bg-white shadow-sm rounded-top-3 border-0 bg-opacity-50" id="logs-tab" data-bs-toggle="tab" href="#logs" role="tab"><i class="fa-solid fa-clock-rotate-left me-2"></i>Nhật Ký Chỉnh Sửa</a>
        </li>
    </ul>

    <?php if ($message): ?>
    <div class="alert alert-success alert-dismissible fade show shadow-sm rounded-3 border-0 bg-success bg-opacity-10 text-success fw-medium mb-4" role="alert">
        <i class="fa-solid fa-circle-check me-2"></i><?= htmlspecialchars($message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show shadow-sm rounded-3 border-0 bg-danger bg-opacity-10 text-danger fw-medium mb-4" role="alert">
        <i class="fa-solid fa-triangle-exclamation me-2"></i><?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>

    <div class="tab-content" id="productTabsContent">
        <!-- TAB QUẢN LÝ SẢN PHẨM -->
        <div class="tab-pane fade show active" id="list" role="tabpanel">
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-header bg-white border-bottom pt-4 pb-3 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">Tất Cả Sản Phẩm</h5>
                    <button class="btn btn-primary fw-medium px-4 py-2 rounded-3" onclick="openProductModal()">
                        <i class="fa-solid fa-plus me-2"></i>Thêm Mới
                    </button>
                </div>
                
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light text-muted small">
                                <tr>
                                    <th class="ps-4 fw-medium border-0 py-3">ẢNH</th>
                                    <th class="fw-medium border-0 py-3">SẢN PHẨM</th>
                                    <th class="fw-medium border-0 py-3">DANH MỤC</th>
                                    <th class="fw-medium border-0 py-3 text-end">GIÁ BÁN</th>
                                    <th class="fw-medium border-0 py-3 text-center">KHO</th>
                                    <th class="fw-medium border-0 py-3 text-center">TRẠNG THÁI</th>
                                    <th class="pe-4 fw-medium border-0 py-3 text-end">HÀNH ĐỘNG</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($products as $p): ?>
                                <tr>
                                    <td class="ps-4">
                                        <?php if($p['image_url']): ?>
                                            <img src="../<?= htmlspecialchars($p['image_url']) ?>" alt="img" class="rounded border" style="width: 48px; height: 48px; object-fit: cover;">
                                        <?php else: ?>
                                            <div class="bg-light rounded d-flex align-items-center justify-content-center text-muted border" style="width: 48px; height: 48px;">
                                                <i class="fa-regular fa-image"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark text-truncate" style="max-width: 250px;"><?= htmlspecialchars($p['name']) ?></div>
                                        <div class="small text-muted">ID: #<?= $p['id'] ?></div>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 rounded-pill px-3 py-1 fw-medium">
                                            <?= htmlspecialchars($p['cat_name'] ?: 'Khác') ?>
                                        </span>
                                    </td>
                                    <td class="text-end fw-bold text-danger">
                                        <?= number_format($p['price'], 0, ',', '.') ?>đ
                                    </td>
                                    <td class="text-center">
                                        <?php if($p['stock'] > 10): ?>
                                            <span class="fw-medium"><?= $p['stock'] ?></span>
                                        <?php elseif($p['stock'] > 0): ?>
                                            <span class="fw-bold text-warning"><?= $p['stock'] ?></span>
                                        <?php else: ?>
                                            <span class="fw-bold text-danger">Hết</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if($p['status'] == 'active'): ?>
                                            <span class="badge bg-success bg-opacity-10 text-success fw-medium"><i class="fa-solid fa-circle me-1" style="font-size: 0.5rem; vertical-align: middle;"></i> Đang bán</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger bg-opacity-10 text-danger fw-medium"><i class="fa-solid fa-eye-slash me-1"></i> Đã ẩn</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="pe-4 text-end">
                                        <button class="btn btn-sm btn-light text-primary me-1" onclick='openProductModal(<?= json_encode($p) ?>)'>
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn xoá thẻ này không? Việc xoá sẽ được ghi log bằng chính ID của bạn.');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                            <button class="btn btn-sm btn-light text-danger"><i class="fa-solid fa-trash-can"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB NHẬT KÝ HÀNH ĐỘNG -->
        <div class="tab-pane fade" id="logs" role="tabpanel">
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-header bg-white border-bottom pt-4 pb-3 px-4">
                    <h5 class="fw-bold mb-0">Lưu Vết Thao Tác - Audit Log</h5>
                    <p class="text-muted small mb-0 mt-1">Ghi chú lại toàn bộ các tương tác Add/Edit/Delete do các Quản trị viên thực hiện cho mục đích bảo mật dữ liệu.</p>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light text-muted small">
                                <tr>
                                    <th class="ps-4 fw-medium border-0 py-3">THỜI GIAN</th>
                                    <th class="fw-medium border-0 py-3">QUẢN TRỊ VIÊN</th>
                                    <th class="fw-medium border-0 py-3">LỆNH</th>
                                    <th class="fw-medium border-0 py-3">GIẢI TRÌNH (Description)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($logs as $log): ?>
                                <tr>
                                    <td class="ps-4 text-muted small"><?= date('d/m/Y H:i', strtotime($log['created_at'])) ?></td>
                                    <td class="fw-bold text-dark"><i class="fa-solid fa-user-shield text-info me-2"></i><?= htmlspecialchars($log['username']) ?></td>
                                    <td>
                                        <?php if($log['action_type'] === 'CREATE'): ?>
                                            <span class="badge bg-success">CREATE</span>
                                        <?php elseif($log['action_type'] === 'UPDATE'): ?>
                                            <span class="badge bg-warning text-dark">UPDATE</span>
                                        <?php elseif($log['action_type'] === 'SOFT_DELETE'): ?>
                                            <span class="badge bg-secondary">SOFT_DEL</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">HARD_DEL</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($log['description']) ?> <span class="text-muted small ms-2">(ID: <?= $log['target_id'] ?>)</span></td>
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

<!-- MODAL THÊM / SỬA SẢN PHẨM KHỔNG LỒ -->
<div class="modal fade" id="productModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <form id="productForm" method="POST" enctype="multipart/form-data">
                <div class="modal-header bg-light border-bottom-0 pb-0 pt-4 px-4">
                    <h5 class="modal-title fw-bold" id="modalTitle">Thêm Sản Phẩm Mới</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-4 py-4">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="prodId">
                    <input type="hidden" name="current_image" id="prodCurrentImage">
                    
                    <div class="row g-4">
                        <div class="col-md-5">
                            <!-- Image Uploader -->
                            <div class="border rounded-4 bg-light text-center position-relative d-flex align-items-center justify-content-center overflow-hidden h-100" style="min-height: 250px; border: 2px dashed #cbd5e1 !important;">
                                <img id="imagePreview" src="" class="position-absolute top-0 start-0 w-100 h-100 object-fit-cover" style="display: none; z-index: 1;">
                                <div class="text-muted p-4 position-relative" style="z-index: 2;" id="uploadPlaceholder">
                                    <i class="fa-solid fa-cloud-arrow-up fs-1 mb-2 text-primary"></i>
                                    <p class="fw-medium mb-1">Kéo thả ảnh vào đây</p>
                                    <p class="small opacity-75 mb-0">hoặc bấm để chọn (JPG, PNG)</p>
                                </div>
                                <input type="file" name="image" id="imageInput" class="position-absolute top-0 start-0 w-100 h-100 opacity-0" style="cursor: pointer; z-index: 3;">
                            </div>
                        </div>
                        <div class="col-md-7">
                            <div class="mb-3">
                                <label class="form-label fw-medium text-muted small">Danh mục <span class="text-danger">*</span></label>
                                <select name="category_id" id="prodCategory" class="form-select bg-light border-0 py-2">
                                    <option value="">-- Chọn danh mục --</option>
                                    <?php foreach($categories as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-medium text-muted small">Tên sản phẩm <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="prodName" class="form-control bg-light border-0 py-2" required>
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-6">
                                    <label class="form-label fw-medium text-muted small">Giá bán lẻ (VNĐ) <span class="text-danger">*</span></label>
                                    <input type="number" name="price" id="prodPrice" class="form-control bg-light border-0 py-2" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label fw-medium text-muted small">Số lượng kho <span class="text-danger">*</span></label>
                                    <input type="number" name="stock" id="prodStock" class="form-control bg-light border-0 py-2" value="0" required>
                                </div>
                            </div>
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label fw-medium text-muted small">Trạng thái bán</label>
                                    <select name="status" id="prodStatus" class="form-select bg-light border-0 py-2">
                                        <option value="active">🟢 Đang bán</option>
                                        <option value="inactive">🔴 Ẩn khỏi gian hàng</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-medium text-muted small">Mô tả đặc điểm sản phẩm</label>
                            <textarea name="description" id="prodDesc" class="form-control bg-light border-0" rows="4" placeholder="Khách hàng sẽ đọc thông tin này trên website..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0 px-4 pb-4">
                    <button type="button" class="btn btn-light fw-medium px-4 py-2" data-bs-dismiss="modal">Hủy bỏ</button>
                    <button type="submit" class="btn btn-primary fw-medium px-4 py-2 shadow-sm" id="btnSubmitForm">Hoàn Tất Thiết Lập</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Logic mở Modal Thêm / Cập nhật
const myModal = new bootstrap.Modal(document.getElementById('productModal'));
const imageInput = document.getElementById('imageInput');
const imagePreview = document.getElementById('imagePreview');
const uploadPlaceholder = document.getElementById('uploadPlaceholder');

function resetForm() {
    document.getElementById('productForm').reset();
    document.getElementById('modalTitle').textContent = 'Thêm Sản Phẩm Mới';
    document.getElementById('formAction').value = 'add';
    document.getElementById('prodId').value = '';
    document.getElementById('prodCurrentImage').value = '';
    
    imagePreview.style.display = 'none';
    imagePreview.src = '';
    uploadPlaceholder.style.display = 'block';
}

function openProductModal(prodData = null) {
    resetForm();
    if (prodData) {
        document.getElementById('modalTitle').textContent = 'Cập Nhật Sản Phẩm #' + prodData.id;
        document.getElementById('formAction').value = 'edit';
        document.getElementById('prodId').value = prodData.id;
        document.getElementById('prodCategory').value = prodData.category_id || '';
        document.getElementById('prodName').value = prodData.name;
        document.getElementById('prodPrice').value = parseInt(prodData.price, 10);
        document.getElementById('prodStock').value = prodData.stock;
        document.getElementById('prodStatus').value = prodData.status || 'active';
        document.getElementById('prodDesc').value = prodData.description || '';
        document.getElementById('prodCurrentImage').value = prodData.image_url || '';
        
        if (prodData.image_url) {
            imagePreview.src = '../' + prodData.image_url;
            imagePreview.style.display = 'block';
            uploadPlaceholder.style.opacity = '0';
        }
    }
    myModal.show();
}

// Hover Effect cho Ảnh (Cho phép re-upload bằng cách làm nhạt ảnh cũ đi)
imageInput.addEventListener('mouseenter', () => { if(imagePreview.src) imagePreview.style.opacity = '0.3'; uploadPlaceholder.style.opacity = '1'; });
imageInput.addEventListener('mouseleave', () => { if(imagePreview.src) imagePreview.style.opacity = '1'; uploadPlaceholder.style.opacity = '0'; });

// URL Preview File JS (Chạy ở Frontend)
imageInput.addEventListener('change', function(e) {
    if (this.files && this.files[0]) {
        let reader = new FileReader();
        reader.onload = function(e) {
            imagePreview.src = e.target.result;
            imagePreview.style.display = 'block';
            imagePreview.style.opacity = '1';
            uploadPlaceholder.style.opacity = '0';
        };
        reader.readAsDataURL(this.files[0]);
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
