<?php
session_start();
require_once 'db.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get data from POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['material_id'])) {
    header("Location: products.php");
    exit();
}

$material_id = $_POST['material_id'];
$supplier_id = $_POST['supplier_id'];
$quantity = (int)$_POST['quantity'];

// Fetch details for display
$stmt = $pdo->prepare("SELECT m.material_name, m.unit, s.supplier_name, sm.supply_price 
                       FROM materials m 
                       JOIN supplier_materials sm ON m.material_id = sm.material_id 
                       JOIN suppliers s ON sm.supplier_id = s.supplier_id 
                       WHERE m.material_id = ? AND s.supplier_id = ?");
$stmt->execute([$material_id, $supplier_id]);
$order_info = $stmt->fetch();

// Fetch User Info
$stmt = $pdo->prepare("SELECT full_name, phone_number, address FROM users WHERE admin_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user_info = $stmt->fetch();

if (!$order_info) {
    header("Location: products.php");
    exit();
}

$unit_price = $order_info['supply_price'];
$total_amount = $unit_price * $quantity;

// Handle Final Confirmation
if (isset($_POST['confirm_final'])) {
    try {
        $pdo->beginTransaction();

        // 1. Create Purchase Order
        $expected_date = $_POST['expected_date'];
        $notes = trim($_POST['notes']);
        
        $stmt = $pdo->prepare("INSERT INTO purchase_orders (supplier_id, admin_id, total_amount, order_status, expected_date) VALUES (?, ?, ?, 'Pending', ?)");
        $stmt->execute([$supplier_id, $_SESSION['user_id'], $total_amount, $expected_date]);
        $order_id = $pdo->lastInsertId();

        // 2. Add Order Details
        $stmt = $pdo->prepare("INSERT INTO order_details (order_id, material_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
        $stmt->execute([$order_id, $material_id, $quantity, $unit_price]);

        $pdo->commit();
        $success_msg = "Đặt hàng thành công! Mã đơn hàng: #" . $order_id;
    } catch (Exception $e) {
        $pdo->rollBack();
        $error_msg = "Lỗi khi xử lý đơn hàng: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xác Nhận Thanh Toán - FnB Supply</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .checkout-container {
            max-width: 900px;
            margin: 2rem auto;
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 2rem;
        }
        .checkout-card {
            background: white;
            padding: 2.5rem;
            border-radius: 20px;
            box-shadow: var(--shadow);
        }
        .order-item-detail {
            display: flex;
            gap: 1.5rem;
            padding: 1.5rem 0;
            border-bottom: 1px solid #eee;
        }
        .item-info h3 { margin-bottom: 5px; }
        .item-info p { color: #7f8c8d; font-size: 0.9rem; }
        
        .summary-card {
            background: #f9fdfa;
            padding: 2rem;
            border-radius: 20px;
            border: 2px solid #e8f5e9;
            height: fit-content;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
            font-size: 0.95rem;
        }
        .summary-total {
            border-top: 2px dashed #c8e6c9;
            padding-top: 1rem;
            margin-top: 1rem;
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--primary-dark);
        }
        .success-banner {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 2rem;
            border-radius: 15px;
            text-align: center;
            margin-bottom: 2rem;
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

                <li><a href="products.php" class="active"><i class="fas fa-box"></i> Nguyên Liệu</a></li>

                <?php if ($_SESSION['role'] === 'Admin'): ?>
                <li><a href="orders_manage.php"><i class="fas fa-file-invoice-dollar"></i> Quản Lý Đơn Hàng</a></li>
                <?php endif; ?>

                <li><a href="profile.php"><i class="fas fa-users"></i> Hồ Sơ</a></li>
                <li><a href="logout.php" style="margin-top: auto; color: #e74c3c;"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <header class="header">
                <h1>Xác Nhận Đơn Hàng</h1>
                <div class="header-user">
                    <div class="header-user-info">
                        <span class="name"><?php echo htmlspecialchars($user_info['full_name']); ?></span>
                        <span class="role"><?php echo htmlspecialchars($_SESSION['role']); ?></span>
                    </div>
                    <div class="header-user-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                </div>
            </header>

            <?php if (isset($success_msg)): ?>
                <div class="success-banner">
                    <i class="fas fa-check-circle" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                    <h2><?php echo $success_msg; ?></h2>
                    <p>Đơn hàng đã được ghi nhận vào hệ thống quản lý.</p>
                    <a href="index.php" class="btn-primary" style="display: inline-block; margin-top: 1.5rem;">Quay về Dashboard</a>
                </div>
            <?php elseif (isset($error_msg)): ?>
                <div class="alert alert-danger"><?php echo $error_msg; ?></div>
            <?php else: ?>
                <div class="checkout-container">
                    <div class="checkout-card">
                        <h2>Chi tiết nguyên liệu</h2>
                        <div class="order-item-detail">
                            <div class="item-info">
                                <h3><?php echo htmlspecialchars($order_info['material_name']); ?></h3>
                                <p>Đơn vị: <?php echo htmlspecialchars($order_info['unit']); ?></p>
                                <p>Nhà cung cấp: <strong><?php echo htmlspecialchars($order_info['supplier_name']); ?></strong></p>
                            </div>
                        </div>
                        
                        <div style="margin-top: 2rem;">
                            <div class="form-section-title" style="font-size: 1.2rem; font-weight: 700; margin-bottom: 1.5rem; padding-bottom: 10px; border-bottom: 2px solid #f0f2f5;">Xác nhận thông tin nhận hàng</div>
                            
                            <form action="checkout.php" method="POST" id="finalForm">
                                <input type="hidden" name="material_id" value="<?php echo $material_id; ?>">
                                <input type="hidden" name="supplier_id" value="<?php echo $supplier_id; ?>">
                                <input type="hidden" name="quantity" value="<?php echo $quantity; ?>">
                                <input type="hidden" name="confirm_final" value="1">
                                
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                                    <div class="form-group">
                                        <label>Họ và Tên</label>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($user_info['full_name']); ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Số điện thoại</label>
                                        <input type="text" class="form-control" name="confirm_phone" 
                                               value="<?php echo htmlspecialchars($user_info['phone_number']); ?>" 
                                               pattern="[0-9]{10}" title="Vui lòng nhập đúng 10 số điện thoại" required>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label>Địa chỉ nhận hàng</label>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($user_info['address']); ?>" required>
                                </div>

                                <div class="form-group">
                                    <label>Ngày dự kiến nhận hàng</label>
                                    <input type="date" name="expected_date" class="form-control" value="<?php echo date('Y-m-d', strtotime('+3 days')); ?>" required>
                                </div>

                                <div class="form-group">
                                    <label>Ghi chú đơn hàng (không bắt buộc)</label>
                                    <textarea name="notes" class="form-control" rows="3" placeholder="Ví dụ: Giao hàng trước 8h sáng..."></textarea>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="summary-card">
                        <h3>Tóm tắt chi phí</h3>
                        <div class="summary-row" style="margin-top: 1.5rem;">
                            <span>Đơn giá:</span>
                            <span><?php echo number_format($unit_price, 0, ',', '.'); ?> ₫</span>
                        </div>
                        <div class="summary-row">
                            <span>Số lượng:</span>
                            <span>x <?php echo $quantity; ?></span>
                        </div>
                        <div class="summary-total">
                            <span>Tổng tiền:</span>
                            <span><?php echo number_format($total_amount, 0, ',', '.'); ?> ₫</span>
                        </div>
                        
                        <button type="submit" form="finalForm" class="btn-primary" style="width: 100%; margin-top: 2rem; padding: 18px; font-size: 1.1rem;">
                            Xác Nhận Đặt Hàng
                        </button>
                        <p style="text-align: center; font-size: 0.8rem; color: #999; margin-top: 1rem;">
                            Bằng cách nhấn xác nhận, bạn đồng ý khởi tạo đơn nhập hàng này.
                        </p>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
