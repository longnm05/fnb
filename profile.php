<?php
session_start();
require_once 'db.php';

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Fetch current user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE admin_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone_number']);
    $address = trim($_POST['address']);
    $new_password = $_POST['new_password'];
    
    if (empty($full_name)) {
        $error = "Họ tên không được để trống.";
    } else {
        try {
            if (!empty($new_password)) {
                // Update with password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET full_name = ?, phone_number = ?, address = ?, password = ? WHERE admin_id = ?");
                $stmt->execute([$full_name, $phone, $address, $hashed_password, $user_id]);
            } else {
                // Update without password
                $stmt = $pdo->prepare("UPDATE users SET full_name = ?, phone_number = ?, address = ? WHERE admin_id = ?");
                $stmt->execute([$full_name, $phone, $address, $user_id]);
            }
            
            // Update session
            $_SESSION['full_name'] = $full_name;
            $message = "Cập nhật thông tin thành công!";
            
            // Refresh local data
            $stmt = $pdo->prepare("SELECT * FROM users WHERE admin_id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
        } catch (Exception $e) {
            $error = "Lỗi khi cập nhật: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hồ Sơ Cá Nhân - FnB Supply</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .profile-wrapper {
            max-width: 800px;
            margin: 0 auto;
        }
        .profile-card {
            background: white;
            border-radius: 20px;
            padding: 3rem;
            box-shadow: var(--shadow);
            display: grid;
            grid-template-columns: 200px 1fr;
            gap: 3rem;
        }
        .profile-avatar-section {
            text-align: center;
        }
        .large-avatar {
            width: 150px;
            height: 150px;
            background: var(--primary-color);
            color: white;
            font-size: 4rem;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            margin: 0 auto 1.5rem;
            font-weight: 800;
            box-shadow: 0 10px 20px rgba(46, 204, 113, 0.3);
        }
        .role-badge {
            display: inline-block;
            padding: 5px 15px;
            background: #e8f8f0;
            color: var(--primary-color);
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 700;
        }
        .form-section-title {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f2f5;
            color: var(--text-color);
        }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-logo">
                <i class="fas fa-leaf"></i>
                <span>FnB Supply</span>
            </div>
            <ul class="nav-links">
                <?php if ($_SESSION['role'] === 'Admin'): ?>
                <li><a href="index.php"><i class="fas fa-th-large"></i> Dashboard</a></li>
                <li><a href="admin_manage.php"><i class="fas fa-user-shield"></i> Quản Lý Admin</a></li>
                <?php endif; ?>

                <li><a href="products.php"><i class="fas fa-box"></i> Nguyên Liệu</a></li>

                <?php if ($_SESSION['role'] === 'Admin'): ?>
                <li><a href="orders_manage.php"><i class="fas fa-file-invoice-dollar"></i> Quản Lý Đơn Hàng</a></li>
                <?php endif; ?>

                <li><a href="profile.php" class="active"><i class="fas fa-users"></i> Hồ Sơ</a></li>
                <li><a href="logout.php" style="margin-top: auto; color: #e74c3c;"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <header class="header">
                <h1>Hồ Sơ Của Tôi</h1>
                <div class="header-user">
                    <div class="header-user-info">
                        <span class="name"><?php echo htmlspecialchars($user['full_name']); ?></span>
                        <span class="role"><?php echo htmlspecialchars($user['role']); ?></span>
                    </div>
                    <div class="header-user-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                </div>
            </header>

            <div class="profile-wrapper">
                <?php if ($message): ?>
                    <div class="alert alert-success"><?php echo $message; ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <div class="profile-card">
                    <div class="profile-avatar-section">
                        <div class="large-avatar">
                            <i class="fas fa-user"></i>
                        </div>
                        <span class="role-badge"><?php echo $user['role']; ?></span>
                        <p style="margin-top: 1rem; color: #7f8c8d; font-size: 0.9rem;">
                            Thành viên từ: <br> <strong><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></strong>
                        </p>
                    </div>

                    <div class="profile-form-section">
                        <form action="profile.php" method="POST">
                            <div class="form-section-title">Thông tin cơ bản</div>
                            
                            <div class="form-group">
                                <label>Tên đăng nhập (Không thể đổi)</label>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" disabled style="background: #f8f9fa;">
                            </div>

                            <div class="form-group">
                                <label>Họ và Tên</label>
                                <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                                <div class="form-group">
                                    <label>Số điện thoại</label>
                                    <input type="text" name="phone_number" class="form-control" value="<?php echo htmlspecialchars($user['phone_number']); ?>">
                                </div>
                                <div class="form-group">
                                    <label>Địa chỉ</label>
                                    <input type="text" name="address" class="form-control" value="<?php echo htmlspecialchars($user['address']); ?>">
                                </div>
                            </div>

                            <div class="form-section-title" style="margin-top: 2rem;">Bảo mật</div>
                            <div class="form-group">
                                <label>Mật khẩu mới (Để trống nếu không muốn đổi)</label>
                                <input type="password" name="new_password" class="form-control" placeholder="********">
                            </div>

                            <button type="submit" name="update_profile" class="btn-primary" style="width: 100%; margin-top: 1.5rem; padding: 15px;">
                                <i class="fas fa-save"></i> Lưu Thay Đổi
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
