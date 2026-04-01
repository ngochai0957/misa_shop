<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/database.php';

// Chỉ nhận dạng callback từ Google GSI
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['credential'])) {
    $id_token = $_POST['credential'];
    
    // Yêu cầu xác minh Token với API Google
    $url = "https://oauth2.googleapis.com/tokeninfo?id_token=" . $id_token;
    
    // Có thể dùng CURL
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    // Bỏ qua SSL check trên XAMPP local cho tiện (thực tế KHÔNG NÊN)
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 
    $response = curl_exec($ch);
    curl_close($ch);
    
    $payload = json_decode($response, true);
    
    if (isset($payload['email'])) {
        $email = $payload['email'];
        $google_id = $payload['sub'];
        $full_name = $payload['name'] ?? 'Google User';

        // Kiểm tra xem đã tồn tại Google ID chưa
        $stmt = $pdo->prepare("SELECT * FROM users WHERE google_id = ? LIMIT 1");
        $stmt->execute([$google_id]);
        $user = $stmt->fetch();

        if ($user) {
            // Đã có tài khoản liên kết Google
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            header('Location: index.php');
            exit;
        } else {
            // Chưa có Google ID, kiểm tra xem Email đã đăng ký chưa
            $stmt2 = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
            $stmt2->execute([$email]);
            $existing_user = $stmt2->fetch();

            if ($existing_user) {
                // Email đã có, nhưng chưa nối với Google -> Cập nhật Google ID
                $upd = $pdo->prepare("UPDATE users SET google_id = ? WHERE id = ?");
                $upd->execute([$google_id, $existing_user['id']]);

                $_SESSION['user_id'] = $existing_user['id'];
                $_SESSION['username'] = $existing_user['full_name'];
                $_SESSION['role'] = $existing_user['role'];
                header('Location: index.php');
                exit;
            } else {
                // Đăng ký mới luôn
                // Sinh password rác cho tài khoản dạng này
                $random_pass = password_hash(bin2hex(random_bytes(10)), PASSWORD_DEFAULT);
                $ins = $pdo->prepare("INSERT INTO users (email, google_id, full_name, password) VALUES (?, ?, ?, ?)");
                $ins->execute([$email, $google_id, $full_name, $random_pass]);
                $new_id = $pdo->lastInsertId();

                $_SESSION['user_id'] = $new_id;
                $_SESSION['username'] = $full_name;
                $_SESSION['role'] = 'user';
                header('Location: index.php');
                exit;
            }
        }
    } else {
        echo "Xác thực Google thất bại hoặc Token không hợp lệ.";
    }
} else {
    // Truy cập trực tiếp thì văng ra login
    header('Location: login.php');
    exit;
}
?>
