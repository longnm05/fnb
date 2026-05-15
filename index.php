<?php
session_start();
require_once 'db.php';

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SESSION['role'] !== 'Admin') {
    header("Location: products.php");
    exit();
}

// Fetch statistics
$supplier_count = $pdo->query("SELECT COUNT(*) FROM suppliers")->fetchColumn();
$material_count = $pdo->query("SELECT COUNT(*) FROM materials")->fetchColumn();
$order_count = $pdo->query("SELECT COUNT(*) FROM purchase_orders WHERE order_status = 'Pending'")->fetchColumn();

// Fetch recent suppliers
$stmt = $pdo->query("SELECT * FROM suppliers ORDER BY created_at DESC LIMIT 5");
$suppliers = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Cung Ứng FnB - Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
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
                <li><a href="index.php" class="active"><i class="fas fa-th-large"></i> Dashboard</a></li>
                <li><a href="admin_manage.php"><i class="fas fa-user-shield"></i> Quản Lý Admin</a></li>
                <?php endif; ?>
                
                <li><a href="products.php"><i class="fas fa-box"></i> Nguyên Liệu</a></li>
                
                <?php if ($_SESSION['role'] === 'Admin'): ?>
                <li><a href="orders_manage.php"><i class="fas fa-file-invoice-dollar"></i> Quản Lý Đơn Hàng</a></li>
                <?php endif; ?>
                
                <li><a href="profile.php"><i class="fas fa-users"></i> Hồ Sơ</a></li>
                <li><a href="logout.php" style="margin-top: auto; color: #e74c3c;"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="header">
                <h1>Hệ Thống Quản Trị</h1>
                <div class="header-user">
                    <div class="header-user-info">
                        <span class="name"><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                        <span class="role"><?php echo htmlspecialchars($_SESSION['role']); ?></span>
                    </div>
                    <div class="header-user-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                </div>
            </header>

            <!-- Statistics Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-truck"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Nhà Cung Cấp</h3>
                        <p><?php echo $supplier_count; ?></p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-carrot"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Nguyên Liệu</h3>
                        <p><?php echo $material_count; ?></p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Đơn Chờ Xử Lý</h3>
                        <p><?php echo $order_count; ?></p>
                    </div>
                </div>
                <!-- <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Tổng Chi Phí</h3>
                        <p>12.0M ₫</p>
                    </div>
                </div>-->
            </div>

            <!-- Table Section -->
            <section class="data-section">
                <div class="section-header">
                    <h2>Nhà Cung Cấp Mới Nhất</h2>
                    <a href="#" class="btn-primary">Xem tất cả</a>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Tên Nhà Cung Cấp</th>
                                <th>Email</th>
                                <th>Số Điện Thoại</th>
                                <th>Địa Chỉ</th>
                                <th>Trạng Thái</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($suppliers as $supplier): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($supplier['supplier_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($supplier['contact_email']); ?></td>
                                <td><?php echo htmlspecialchars($supplier['phone_number']); ?></td>
                                <td><?php echo htmlspecialchars($supplier['address']); ?></td>
                                <td>
                                    <span class="status-badge <?php echo $supplier['status'] == 'Active' ? 'status-active' : 'status-inactive'; ?>">
                                        <?php echo $supplier['status'] == 'Active' ? 'Hoạt động' : 'Ngừng'; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
</body>
</html>
