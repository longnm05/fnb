<?php
session_start();
require_once 'db.php';

// Access Control: Only Admin can access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: index.php");
    exit();
}

$message = '';
$error = '';

// Handle Status Update
if (isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'];
    $new_status = $_POST['status'];
    
    $stmt = $pdo->prepare("UPDATE purchase_orders SET order_status = ? WHERE order_id = ?");
    if ($stmt->execute([$new_status, $order_id])) {
        $message = "Cập nhật trạng thái đơn hàng #$order_id thành công!";
    } else {
        $error = "Lỗi khi cập nhật trạng thái.";
    }
}

// Fetch all orders with supplier and customer info
$query = "SELECT po.*, s.supplier_name, u.full_name as customer_name 
          FROM purchase_orders po
          JOIN suppliers s ON po.supplier_id = s.supplier_id
          JOIN users u ON po.admin_id = u.admin_id
          ORDER BY po.order_date DESC";
$orders = $pdo->query($query)->fetchAll();

// Fetch order details for a specific order if requested via AJAX or hidden div
function getOrderDetails($pdo, $order_id) {
    $stmt = $pdo->prepare("SELECT od.*, m.material_name, m.unit 
                           FROM order_details od
                           JOIN materials m ON od.material_id = m.material_id
                           WHERE od.order_id = ?");
    $stmt->execute([$order_id]);
    return $stmt->fetchAll();
}

?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Đơn Hàng - FnB Admin</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .order-table-container {
            background: white;
            padding: 2rem;
            border-radius: 16px;
            box-shadow: var(--shadow);
            margin-top: 2rem;
        }
        .order-table {
            width: 100%;
            border-collapse: collapse;
        }
        .order-table th, .order-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        .order-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #2c3e50;
        }
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .status-pending { background: #fff7e6; color: #fa8c16; }
        .status-completed { background: #f6ffed; color: #52c41a; }
        .status-cancelled { background: #fff1f0; color: #f5222d; }
        
        .action-select {
            padding: 5px;
            border-radius: 5px;
            border: 1px solid #ddd;
        }
        .btn-view {
            color: var(--primary-color);
            cursor: pointer;
            text-decoration: underline;
        }
        
        /* Details Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            width: 90%;
            max-width: 600px;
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
                <li><a href="index.php"><i class="fas fa-th-large"></i> Dashboard</a></li>
                <li><a href="admin_manage.php"><i class="fas fa-user-shield"></i> Quản Lý Admin</a></li>
                <li><a href="products.php"><i class="fas fa-box"></i> Nguyên Liệu</a></li>
                <li><a href="orders_manage.php" class="active"><i class="fas fa-file-invoice-dollar"></i> Quản Lý Đơn Hàng</a></li>
                <li><a href="profile.php"><i class="fas fa-users"></i> Hồ Sơ</a></li>
                <li><a href="logout.php" style="margin-top: auto; color: #e74c3c;"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="header">
                <h1>Quản Lý Đơn Hàng</h1>
                <div class="header-user">
                    <div class="header-user-info">
                        <span class="name"><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                        <span class="role"><?php echo htmlspecialchars($_SESSION['role']); ?></span>
                    </div>
                    <div class="header-user-avatar"><i class="fas fa-user"></i></div>
                </div>
            </header>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="order-table-container">
                <table class="order-table">
                    <thead>
                        <tr>
                            <th>Mã Đơn</th>
                            <th>Ngày Đặt</th>
                            <th>Người Đặt</th>
                            <th>Nhà Cung Cấp</th>
                            <th>Tổng Tiền</th>
                            <th>Trạng Thái</th>
                            <th>Thao Tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>#<?php echo $order['order_id']; ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($order['order_date'])); ?></td>
                            <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                            <td><?php echo htmlspecialchars($order['supplier_name']); ?></td>
                            <td><strong style="color: var(--primary-color)"><?php echo number_format($order['total_amount'], 0, ',', '.'); ?> ₫</strong></td>
                            <td>
                                <span class="status-badge status-<?php echo strtolower($order['order_status']); ?>">
                                    <?php 
                                        $s = $order['order_status'];
                                        if($s == 'Pending') echo 'Chờ xử lý';
                                        elseif($s == 'Completed') echo 'Hoàn thành';
                                        elseif($s == 'Cancelled') echo 'Đã hủy';
                                    ?>
                                </span>
                            </td>
                            <td>
                                <form action="orders_manage.php" method="POST" style="display: flex; gap: 5px;">
                                    <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                    <select name="status" class="action-select">
                                        <option value="Pending" <?php echo $order['order_status'] == 'Pending' ? 'selected' : ''; ?>>Chờ xử lý</option>
                                        <option value="Completed" <?php echo $order['order_status'] == 'Completed' ? 'selected' : ''; ?>>Hoàn thành</option>
                                        <option value="Cancelled" <?php echo $order['order_status'] == 'Cancelled' ? 'selected' : ''; ?>>Hủy đơn</option>
                                    </select>
                                    <button type="submit" name="update_status" class="btn-primary" style="padding: 5px 10px; font-size: 0.8rem;">Cập nhật</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>
