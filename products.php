<?php
session_start();
require_once 'db.php';

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Fetch all materials with supplier information
$query = "SELECT m.*, GROUP_CONCAT(CONCAT(s.supplier_id, ':', s.supplier_name, ':', sm.supply_price) SEPARATOR '|') as supplier_prices 
          FROM materials m 
          LEFT JOIN supplier_materials sm ON m.material_id = sm.material_id 
          LEFT JOIN suppliers s ON sm.supplier_id = s.supplier_id
          GROUP BY m.material_id";

$stmt = $pdo->prepare($query);
$stmt->execute();
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sản Phẩm Nguyên Liệu - FnB Supply</title>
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

        <!-- Main Content -->
        <main class="main-content">
            <header class="header">
                <h1>Nguyên Liệu Cung Ứng</h1>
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


            <!-- Product Grid -->
            <div class="product-grid">
                <?php if (count($products) > 0): ?>
                    <?php foreach ($products as $product): ?>
                        <div class="product-card">
                            <span class="category-badge">FnB Supply</span>
                            <div class="product-image-container">
                                <?php if ($product['image_url']): ?>
                                    <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['material_name']); ?>">
                                <?php else: ?>
                                    <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: #f8f9fa; color: var(--primary-color); font-size: 3rem;">
                                        <i class="fas fa-image"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="product-content">
                                <div class="product-title-row">
                                    <h3 class="product-name"><?php echo htmlspecialchars($product['material_name']); ?></h3>
                                    <span class="product-unit"><?php echo htmlspecialchars($product['unit']); ?></span>
                                </div>
                                <p class="product-desc">
                                    <?php echo htmlspecialchars($product['description']); ?>
                                </p>

                                <div class="price-container-standalone">
                                    <span class="main-price-label">Giá thấp nhất:</span>
                                    <?php 
                                    if ($product['supplier_prices']) {
                                        $prices = explode('|', $product['supplier_prices']);
                                        $min_price = PHP_INT_MAX;
                                        foreach ($prices as $p) {
                                            $parts = explode(':', $p);
                                            // Format: id:name:price
                                            $pr = isset($parts[2]) ? $parts[2] : PHP_INT_MAX;
                                            if ($pr < $min_price) $min_price = $pr;
                                        }
                                        echo '<div class="main-price">' . number_format($min_price, 0, ',', '.') . ' ₫</div>';
                                    } else {
                                        echo '<div class="main-price">Liên hệ</div>';
                                    }
                                    ?>
                                </div>
                            </div>
                            <div class="product-footer">
                                <button class="btn-order" onclick='openOrderModal(<?php echo json_encode($product); ?>)'>
                                    <i class="fas fa-shopping-basket"></i> Chọn Mua
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="grid-column: 1/-1; text-align: center; padding: 3rem; background: white; border-radius: 12px;">
                        <i class="fas fa-box-open" style="font-size: 3rem; color: #eee; margin-bottom: 1rem;"></i>
                        <p>Hiện chưa có nguyên liệu nào trong danh sách.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Order Modal -->
    <div id="orderModal" class="modal-overlay">
        <div class="modal-content">
            <span class="close-modal" onclick="closeOrderModal()">&times;</span>
            <div class="modal-header">
                <h2 id="modalProductName">Tên Sản Phẩm</h2>
                <p>Chọn nhà cung cấp phù hợp nhất với bạn</p>
            </div>
            
            <div id="supplierSelection" class="supplier-selection">
                <!-- Suppliers will be injected here -->
            </div>

            <div id="orderSetup" class="order-setup">
                <div class="quantity-input-group">
                    <label>Số lượng đặt:</label>
                    <input type="number" id="orderQuantity" value="1" min="1">
                </div>
                <button class="btn-primary" style="width: 100%; padding: 15px;" onclick="confirmOrder()">
                    <i class="fas fa-check-circle"></i> Xác Nhận Đặt Hàng
                </button>
            </div>
        </div>
    </div>

    <script>
        let currentProductId = null;
        function openOrderModal(product) {
            currentProductId = product.material_id;
            document.getElementById('modalProductName').innerText = product.material_name;
            const supplierContainer = document.getElementById('supplierSelection');
            supplierContainer.innerHTML = '';

            if (product.supplier_prices) {
                document.getElementById('orderSetup').style.display = 'block';
                const suppliers = product.supplier_prices.split('|');
                suppliers.forEach((s, index) => {
                    const [id, name, price] = s.split(':');
                    const card = document.createElement('div');
                    card.className = 'supplier-card' + (index === 0 ? ' selected' : '');
                    card.onclick = () => selectSupplier(card);
                    card.innerHTML = `
                        <input type="radio" name="supplier_choice" value="${id}" data-name="${name}" data-price="${price}" ${index === 0 ? 'checked' : ''}>
                        <div class="supplier-details">
                            <span class="name">${name}</span>
                            <span class="price">${Number(price).toLocaleString('vi-VN')} ₫</span>
                        </div>
                    `;
                    supplierContainer.appendChild(card);
                });
            } else {
                document.getElementById('orderSetup').style.display = 'none';
                supplierContainer.innerHTML = '<p style="color: #e74c3c; text-align: center; padding: 2rem 0;">Hiện chưa có nhà cung cấp nào báo giá cho sản phẩm này.</p>';
            }

            document.getElementById('orderModal').style.display = 'flex';
        }

        function closeOrderModal() {
            document.getElementById('orderModal').style.display = 'none';
        }

        function selectSupplier(element) {
            document.querySelectorAll('.supplier-card').forEach(c => c.classList.remove('selected'));
            element.classList.add('selected');
            element.querySelector('input').checked = true;
        }

        function confirmOrder() {
            const selectedSupplier = document.querySelector('input[name="supplier_choice"]:checked');
            if (!selectedSupplier) {
                alert('Vui lòng chọn nhà cung cấp!');
                return;
            }
            const qty = document.getElementById('orderQuantity').value;
            
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'checkout.php';
            
            const params = {
                material_id: currentProductId,
                supplier_id: selectedSupplier.value,
                quantity: qty
            };

            for (const key in params) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                input.value = params[key];
                form.appendChild(input);
            }

            document.body.appendChild(form);
            form.submit();
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('orderModal');
            if (event.target == modal) {
                closeOrderModal();
            }
        }
    </script>
</body>
</html>
