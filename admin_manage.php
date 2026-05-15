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

// Handle Material Addition
if (isset($_POST['add_material'])) {
    $name = trim($_POST['material_name']);
    $unit = trim($_POST['unit']);
    $desc = trim($_POST['description']);
    $image_path = ''; 

    if (isset($_FILES['material_image']) && $_FILES['material_image']['error'] == 0) {
        $target_dir = "assets/images/products/";
        $file_ext = pathinfo($_FILES['material_image']['name'], PATHINFO_EXTENSION);
        $new_filename = uniqid('prod_') . '.' . $file_ext;
        $target_file = $target_dir . $new_filename;

        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        if (in_array(strtolower($file_ext), $allowed)) {
            if (move_uploaded_file($_FILES['material_image']['tmp_name'], $target_file)) {
                $image_path = $target_file;
            } else {
                $error = "Không thể tải ảnh lên thư mục server.";
            }
        } else {
            $error = "Định dạng file không hỗ trợ.";
        }
    }

    if (empty($error) && !empty($name) && !empty($unit)) {
        $stmt = $pdo->prepare("INSERT INTO materials (material_name, unit, description, image_url) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$name, $unit, $desc, $image_path])) {
            $message = "Thêm nguyên liệu thành công!";
        } else {
            $error = "Lỗi khi thêm nguyên liệu vào database.";
        }
    }
}

// Handle Material Update
if (isset($_POST['update_material'])) {
    $id = $_POST['material_id'];
    $name = trim($_POST['material_name']);
    $unit = trim($_POST['unit']);
    $desc = trim($_POST['description']);
    $image_path = $_POST['current_image'];

    if (isset($_FILES['material_image']) && $_FILES['material_image']['error'] == 0) {
        $target_dir = "assets/images/products/";
        $file_ext = pathinfo($_FILES['material_image']['name'], PATHINFO_EXTENSION);
        $new_filename = uniqid('prod_') . '.' . $file_ext;
        $target_file = $target_dir . $new_filename;
        if (move_uploaded_file($_FILES['material_image']['tmp_name'], $target_file)) {
            $image_path = $target_file;
        }
    }

    $stmt = $pdo->prepare("UPDATE materials SET material_name = ?, unit = ?, description = ?, image_url = ? WHERE material_id = ?");
    if ($stmt->execute([$name, $unit, $desc, $image_path, $id])) {
        $message = "Cập nhật nguyên liệu thành công!";
    } else {
        $error = "Lỗi khi cập nhật nguyên liệu.";
    }
}

// Handle Supplier Addition
if (isset($_POST['add_supplier'])) {
    $name = trim($_POST['supplier_name']);
    $email = trim($_POST['contact_email']);
    $phone = trim($_POST['phone_number']);
    $address = trim($_POST['address']);

    if (!empty($name)) {
        $stmt = $pdo->prepare("INSERT INTO suppliers (supplier_name, contact_email, phone_number, address) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$name, $email, $phone, $address])) {
            $message = "Thêm nhà cung cấp thành công!";
        } else {
            $error = "Lỗi khi thêm nhà cung cấp.";
        }
    }
}

// Handle Supplier Update
if (isset($_POST['update_supplier'])) {
    $id = $_POST['supplier_id'];
    $name = trim($_POST['supplier_name']);
    $email = trim($_POST['contact_email']);
    $phone = trim($_POST['phone_number']);
    $address = trim($_POST['address']);

    $stmt = $pdo->prepare("UPDATE suppliers SET supplier_name = ?, contact_email = ?, phone_number = ?, address = ? WHERE supplier_id = ?");
    if ($stmt->execute([$name, $email, $phone, $address, $id])) {
        $message = "Cập nhật nhà cung cấp thành công!";
    } else {
        $error = "Lỗi khi cập nhật nhà cung cấp.";
    }
}

// Handle Material Deletion
if (isset($_GET['delete_material'])) {
    $id = $_GET['delete_material'];
    $stmt = $pdo->prepare("DELETE FROM materials WHERE material_id = ?");
    if ($stmt->execute([$id])) {
        $message = "Xóa nguyên liệu thành công!";
    } else {
        $error = "Không thể xóa nguyên liệu (có thể đang có đơn hàng liên quan).";
    }
}

// Handle Supplier Deletion
if (isset($_GET['delete_supplier'])) {
    $id = $_GET['delete_supplier'];
    $stmt = $pdo->prepare("DELETE FROM suppliers WHERE supplier_id = ?");
    if ($stmt->execute([$id])) {
        $message = "Xóa nhà cung cấp thành công!";
    } else {
        $error = "Không thể xóa nhà cung cấp.";
    }
}

// Handle Supplier-Material Link Deletion
if (isset($_GET['delete_link'])) {
    $s_id = $_GET['s_id'];
    $m_id = $_GET['m_id'];
    $stmt = $pdo->prepare("DELETE FROM supplier_materials WHERE supplier_id = ? AND material_id = ?");
    if ($stmt->execute([$s_id, $m_id])) {
        $message = "Hủy cung cấp nguyên liệu thành công!";
    } else {
        $error = "Lỗi khi hủy cung cấp nguyên liệu.";
    }
}

// Handle Supplier-Material Linking
if (isset($_POST['link_supplier'])) {
    $s_id = $_POST['supplier_id'];
    $m_id = $_POST['material_id'];
    $price = $_POST['supply_price'];

    if (!empty($s_id) && !empty($m_id) && !empty($price)) {
        $stmt = $pdo->prepare("INSERT INTO supplier_materials (supplier_id, material_id, supply_price) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE supply_price = ?");
        if ($stmt->execute([$s_id, $m_id, $price, $price])) {
            $message = "Cập nhật báo giá thành công!";
        } else {
            $error = "Lỗi khi cập nhật báo giá.";
        }
    }
}

// Fetch lists
$materials_list = $pdo->query("SELECT * FROM materials ORDER BY material_name")->fetchAll();
$suppliers_list = $pdo->query("SELECT * FROM suppliers ORDER BY supplier_name")->fetchAll();
$links_list = $pdo->query("SELECT sm.*, m.material_name, s.supplier_name 
                           FROM supplier_materials sm 
                           JOIN materials m ON sm.material_id = m.material_id 
                           JOIN suppliers s ON sm.supplier_id = s.supplier_id 
                           ORDER BY m.material_name, s.supplier_name")->fetchAll();

// Pre-fill Edit Data
$edit_m = null;
if (isset($_GET['edit_material'])) {
    $stmt = $pdo->prepare("SELECT * FROM materials WHERE material_id = ?");
    $stmt->execute([$_GET['edit_material']]);
    $edit_m = $stmt->fetch();
}

$edit_s = null;
if (isset($_GET['edit_supplier'])) {
    $stmt = $pdo->prepare("SELECT * FROM suppliers WHERE supplier_id = ?");
    $stmt->execute([$_GET['edit_supplier']]);
    $edit_s = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Hệ Thống - FnB Admin</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .admin-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 2rem;
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
        }
        .tab-btn {
            padding: 10px 20px;
            border: none;
            background: none;
            font-weight: 600;
            cursor: pointer;
            color: #7f8c8d;
            border-radius: 8px;
            transition: var(--transition);
        }
        .tab-btn.active {
            background: var(--primary-color);
            color: white;
        }
        .tab-content { display: none; }
        .tab-content.active { display: block; }

        .admin-list-container {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: var(--shadow);
        }
        .admin-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        .admin-table th, .admin-table td {
            text-align: left;
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
        }
        .admin-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #2c3e50;
        }
        .action-btns { display: flex; gap: 10px; }
        .btn-edit {
            color: #3498db;
            background: #ebf5fb;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 0.8rem;
        }
        .btn-delete {
            color: #e74c3c;
            background: #fdf2f2;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 0.8rem;
        }
        .admin-table img {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 5px;
        }

        /* Modal Styles for Admin Forms */
        .admin-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
            backdrop-filter: blur(5px);
        }
        .admin-modal-content {
            background: white;
            padding: 2.5rem;
            border-radius: 20px;
            width: 90%;
            max-width: 700px;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }
        .close-admin-modal {
            position: absolute;
            top: 20px;
            right: 20px;
            font-size: 1.5rem;
            cursor: pointer;
            color: #95a5a6;
        }
        .list-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        .btn-add-new {
            background: var(--primary-color);
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            transition: var(--transition);
        }
        .btn-add-new:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 204, 113, 0.3);
        }

        /* Modal Styles */
        .admin-modal {
            display: none;
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
            backdrop-filter: blur(5px);
        }
        .admin-modal-content {
            background: white;
            padding: 2.5rem;
            border-radius: 20px;
            width: 90%;
            max-width: 700px;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
        }
        .close-admin-modal {
            position: absolute;
            top: 20px; right: 20px;
            font-size: 1.5rem;
            cursor: pointer;
            color: #95a5a6;
        }
        .list-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        .btn-add-new {
            background: var(--primary-color);
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            border: none;
        }
        .admin-form-container {
            background: white;
        }
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }
        .full-width { grid-column: 1 / -1; }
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
                <li><a href="admin_manage.php" class="active"><i class="fas fa-user-shield"></i> Quản Lý Admin</a></li>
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
                <h1>Quản Lý Hệ Thống</h1>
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

            <div class="admin-tabs">
                <button class="tab-btn active" onclick="showTab('material-tab', this)">Quản Lý Nguyên Liệu</button>
                <button class="tab-btn" onclick="showTab('supplier-tab', this)">Quản Lý Nhà Cung Cấp</button>
                <button class="tab-btn" onclick="showTab('link-tab', this)">Gắn Nhà Cung Cấp & Giá</button>
            </div>

            <!-- Tab: Nguyên Liệu -->
            <div id="material-tab" class="tab-content active">
                <div id="materialModal" class="admin-modal" <?php echo ($edit_m) ? 'style="display: flex;"' : ''; ?>>
                    <div class="admin-modal-content">
                        <span class="close-admin-modal" onclick="closeAdminModal('materialModal')">&times;</span>
                        <h2><?php echo $edit_m ? 'Cập Nhật Nguyên Liệu' : 'Thêm Nguyên Liệu Mới'; ?></h2>
                        <form action="admin_manage.php" method="POST" enctype="multipart/form-data">
                            <?php if ($edit_m): ?>
                                <input type="hidden" name="material_id" value="<?php echo $edit_m['material_id']; ?>">
                                <input type="hidden" name="current_image" value="<?php echo $edit_m['image_url']; ?>">
                            <?php endif; ?>
                            <div class="form-grid" style="margin-top: 1.5rem;">
                                <div class="form-group">
                                    <label>Tên Nguyên Liệu</label>
                                    <input type="text" name="material_name" class="form-control" value="<?php echo $edit_m ? htmlspecialchars($edit_m['material_name']) : ''; ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Đơn Vị Tính</label>
                                    <input type="text" name="unit" class="form-control" value="<?php echo $edit_m ? htmlspecialchars($edit_m['unit']) : ''; ?>" required>
                                </div>
                                <div class="form-group full-width">
                                    <label>Ảnh Sản Phẩm</label>
                                    <input type="file" name="material_image" class="form-control" accept="image/*">
                                </div>
                                <div class="form-group full-width">
                                    <label>Mô Tả</label>
                                    <textarea name="description" class="form-control" rows="3"><?php echo $edit_m ? htmlspecialchars($edit_m['description']) : ''; ?></textarea>
                                </div>
                            </div>
                            <button type="submit" name="<?php echo $edit_m ? 'update_material' : 'add_material'; ?>" class="btn-primary" style="width: 100%; margin-top: 1.5rem;">
                                <?php echo $edit_m ? 'Cập Nhật' : 'Lưu Lại'; ?>
                            </button>
                        </form>
                    </div>
                </div>

                <div class="admin-list-container">
                    <div class="list-header">
                        <h3>Danh sách Nguyên Liệu</h3>
                        <button class="btn-add-new" onclick="openAdminModal('materialModal')"><i class="fas fa-plus"></i> Thêm Mới</button>
                    </div>
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Ảnh</th><th>Tên</th><th>Đơn Vị</th><th>Thao Tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($materials_list as $m): ?>
                            <tr>
                                <td><img src="<?php echo $m['image_url'] ?: 'assets/images/default.png'; ?>" alt=""></td>
                                <td><strong><?php echo htmlspecialchars($m['material_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($m['unit']); ?></td>
                                <td class="action-btns">
                                    <a href="admin_manage.php?edit_material=<?php echo $m['material_id']; ?>&tab=material-tab" class="btn-edit"><i class="fas fa-edit"></i></a>
                                    <a href="admin_manage.php?delete_material=<?php echo $m['material_id']; ?>" class="btn-delete" onclick="return confirm('Xóa?')"><i class="fas fa-trash"></i></a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab: Nhà Cung Cấp -->
            <div id="supplier-tab" class="tab-content">
                <div id="supplierModal" class="admin-modal" <?php echo ($edit_s) ? 'style="display: flex;"' : ''; ?>>
                    <div class="admin-modal-content">
                        <span class="close-admin-modal" onclick="closeAdminModal('supplierModal')">&times;</span>
                        <h2><?php echo $edit_s ? 'Cập Nhật Nhà Cung Cấp' : 'Thêm Nhà Cung Cấp Mới'; ?></h2>
                        <form action="admin_manage.php" method="POST">
                            <?php if ($edit_s): ?>
                                <input type="hidden" name="supplier_id" value="<?php echo $edit_s['supplier_id']; ?>">
                            <?php endif; ?>
                            <div class="form-grid" style="margin-top: 1.5rem;">
                                <div class="form-group">
                                    <label>Tên NCC</label>
                                    <input type="text" name="supplier_name" class="form-control" value="<?php echo $edit_s ? htmlspecialchars($edit_s['supplier_name']) : ''; ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>SĐT</label>
                                    <input type="text" name="phone_number" class="form-control" value="<?php echo $edit_s ? htmlspecialchars($edit_s['phone_number']) : ''; ?>">
                                </div>
                                <div class="form-group full-width">
                                    <label>Email</label>
                                    <input type="email" name="contact_email" class="form-control" value="<?php echo $edit_s ? htmlspecialchars($edit_s['contact_email']) : ''; ?>">
                                </div>
                                <div class="form-group full-width">
                                    <label>Địa Chỉ</label>
                                    <input type="text" name="address" class="form-control" value="<?php echo $edit_s ? htmlspecialchars($edit_s['address']) : ''; ?>">
                                </div>
                            </div>
                            <button type="submit" name="<?php echo $edit_s ? 'update_supplier' : 'add_supplier'; ?>" class="btn-primary" style="width: 100%; margin-top: 1.5rem;">
                                <?php echo $edit_s ? 'Cập Nhật' : 'Lưu Lại'; ?>
                            </button>
                        </form>
                    </div>
                </div>

                <div class="admin-list-container">
                    <div class="list-header">
                        <h3>Danh sách Nhà Cung Cấp</h3>
                        <button class="btn-add-new" onclick="openAdminModal('supplierModal')"><i class="fas fa-plus"></i> Thêm Mới</button>
                    </div>
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Tên NCC</th><th>SĐT</th><th>Email</th><th>Thao Tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($suppliers_list as $s): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($s['supplier_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($s['phone_number']); ?></td>
                                <td><?php echo htmlspecialchars($s['contact_email']); ?></td>
                                <td class="action-btns">
                                    <a href="admin_manage.php?edit_supplier=<?php echo $s['supplier_id']; ?>&tab=supplier-tab" class="btn-edit"><i class="fas fa-edit"></i></a>
                                    <a href="admin_manage.php?delete_supplier=<?php echo $s['supplier_id']; ?>" class="btn-delete" onclick="return confirm('Xóa?')"><i class="fas fa-trash"></i></a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab: Gắn Nhà Cung Cấp & Giá -->
            <div id="link-tab" class="tab-content">
                <!-- Modal for Linking Form -->
                <div id="linkModal" class="admin-modal" <?php echo (isset($_POST['link_supplier'])) ? 'style="display: flex;"' : ''; ?>>
                    <div class="admin-modal-content">
                        <span class="close-admin-modal" onclick="closeAdminModal('linkModal')">&times;</span>
                        <h2 style="margin-bottom: 1.5rem;">Cập Nhật Báo Giá</h2>
                        <div class="admin-form-container" style="box-shadow: none; padding: 0;">
                            <form action="admin_manage.php" method="POST">
                                <div class="form-grid">
                                    <div class="form-group">
                                        <label>Chọn Nguyên Liệu</label>
                                        <select name="material_id" class="form-control" required>
                                            <option value="">-- Chọn --</option>
                                            <?php foreach ($materials_list as $m): ?>
                                                <option value="<?php echo $m['material_id']; ?>"><?php echo htmlspecialchars($m['material_name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>Chọn Nhà Cung Cấp</label>
                                        <select name="supplier_id" class="form-control" required>
                                            <option value="">-- Chọn --</option>
                                            <?php foreach ($suppliers_list as $s): ?>
                                                <option value="<?php echo $s['supplier_id']; ?>"><?php echo htmlspecialchars($s['supplier_name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-group full-width">
                                        <label>Giá Cung Ứng (VNĐ)</label>
                                        <input type="number" name="supply_price" class="form-control" required>
                                    </div>
                                </div>
                                <button type="submit" name="link_supplier" class="btn-primary" style="width: 100%; margin-top: 1rem; padding: 15px;">
                                    <i class="fas fa-save"></i> Lưu Báo Giá
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- List Linkings -->
                <div class="admin-list-container" style="margin-top: 0;">
                    <div class="list-header">
                        <h3>Danh sách Báo Giá Hiện Tại</h3>
                        <button class="btn-add-new" onclick="openAdminModal('linkModal')">
                            <i class="fas fa-plus"></i> Thêm Báo Giá
                        </button>
                    </div>
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Nguyên Liệu</th>
                                <th>Nhà Cung Cấp</th>
                                <th>Giá Cung Ứng</th>
                                <th>Thao Tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($links_list as $l): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($l['material_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($l['supplier_name']); ?></td>
                                <td><span style="color: #27ae60; font-weight: 700;"><?php echo number_format($l['supply_price'], 0, ',', '.'); ?> ₫</span></td>
                                <td class="action-btns">
                                    <a href="admin_manage.php?delete_link=1&s_id=<?php echo $l['supplier_id']; ?>&m_id=<?php echo $l['material_id']; ?>&tab=link-tab" 
                                       class="btn-delete" onclick="return confirm('Hủy cung cấp nguyên liệu này cho nhà cung cấp này?')">
                                        <i class="fas fa-unlink"></i> Hủy
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script>
        function showTab(tabId, btn) {
            document.querySelectorAll('.tab-content').forEach(tab => tab.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.getElementById(tabId).classList.add('active');
            btn.classList.add('active');
        }

        function openAdminModal(modalId) {
            document.getElementById(modalId).style.display = 'flex';
        }
        function closeAdminModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
            if (window.location.search.includes('edit_') || window.location.search.includes('tab=')) {
                let targetTab = 'material-tab';
                if (modalId === 'supplierModal') targetTab = 'supplier-tab';
                if (modalId === 'linkModal') targetTab = 'link-tab';
                window.location.href = 'admin_manage.php?tab=' + targetTab;
            }
        }

        window.onload = function() {
            const urlParams = new URLSearchParams(window.location.search);
            const tab = urlParams.get('tab');
            if (tab) {
                const btn = document.querySelector(`button[onclick*='${tab}']`);
                if (btn) showTab(tab, btn);
            }
        }
    </script>
</body>
</html>
