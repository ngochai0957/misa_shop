<?php
require_once __DIR__ . '/config/database.php';

$email = 'admin_master@misa.vn';
$password = '123456';
$hash = password_hash($password, PASSWORD_DEFAULT);
$username = 'admin_misa';
$role = 'admin';
$full_name = 'Quản Trị Thượng Quyền';
// Cho thêm tí avatar
$avatar = 'https://ui-avatars.com/api/?name=Admin+Misa&background=random';

// Check if exists
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    $pdo->prepare("UPDATE users SET password = ?, role = ?, avatar = ?, full_name = ? WHERE email = ?")->execute([$hash, $role, $avatar, $full_name, $email]);
} else {
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name, role, avatar) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$username, $email, $hash, $full_name, $role, $avatar]);
}

echo "Thành công!";
