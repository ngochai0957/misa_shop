<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
// Để sử dụng DB ở các trang, include header.php là được vì header có chứa nó
require_once __DIR__ . '/../config/database.php';

// Tính lượt truy cập theo Session
if (!isset($_SESSION['has_visited_today'])) {
  $today = date('Y-m-d');
  $pdo->prepare("INSERT INTO page_views (view_date, views) VALUES (?, 1) ON DUPLICATE KEY UPDATE views = views + 1")->execute([$today]);
  $_SESSION['has_visited_today'] = true;
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>MISA Shop - Thời trang phong cách</title>
  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Font Awesome Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
  <!-- Custom Style -->
  <link rel="stylesheet" href="assets/css/style.css">

  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>

<body>

  <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
    <div class="container">
      <a class="navbar-brand fw-bold" href="index.php"><i class="fa-solid fa-store me-2"></i>MISA SHOP</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#misanavbarC"
        aria-controls="misanavbarC" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="misanavbarC">
        <ul class="navbar-nav me-auto mb-2 mb-lg-0">
          <li class="nav-item">
            <a class="nav-link" aria-current="page" href="index.php">Trang Chủ</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="products.php">Sản Phẩm</a>
          </li>
        </ul>
        <form class="d-flex me-3" role="search" action="products.php" method="GET">
          <input class="form-control me-2" type="search" name="search" placeholder="Tìm sản phẩm..."
            aria-label="Search">
          <button class="btn btn-outline-light" type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
        </form>
        <ul class="navbar-nav mb-2 mb-lg-0">
          <li class="nav-item">
            <a class="nav-link" href="cart.php">
              <i class="fa-solid fa-cart-shopping"></i> Giỏ hàng
              <span class="badge text-bg-warning rounded-pill">0</span>
            </a>
          </li>
          <?php if (isset($_SESSION['user_id'])): ?>
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fa-regular fa-user"></i> Xin chào, <?= htmlspecialchars($_SESSION['username'] ?? 'User') ?>
              </a>
              <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="profile.php">Thông tin tài khoản</a></li>
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                  <li><a class="dropdown-item" href="admin/index.php">Quản lý Admin</a></li>
                <?php endif; ?>
                <li>
                  <hr class="dropdown-divider">
                </li>
                <li><a class="dropdown-item text-danger" href="logout.php">Đăng xuất</a></li>
              </ul>
            </li>
          <?php else: ?>
            <li class="nav-item">
              <a class="nav-link" href="login.php">Đăng nhập</a>
            </li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </nav>

  <!-- Nội dung chính -->
  <main class="min-vh-100 pb-5">