-- =====================================================
--  DATABASE: MATERIAL_PURCHASE_MANAGEMENT
-- =====================================================

DROP DATABASE IF EXISTS material_management;
CREATE DATABASE material_management
CHARACTER SET utf8mb4
COLLATE utf8mb4_general_ci;

USE material_management;

-- =====================================================
-- 1. MATERIALS
-- =====================================================
CREATE TABLE materials (
  material_id INT AUTO_INCREMENT PRIMARY KEY,
  material_name VARCHAR(100) NOT NULL,
  image_url VARCHAR(255) DEFAULT NULL,
  unit VARCHAR(20) NOT NULL,
  description TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- 2. SUPPLIERS
-- =====================================================
CREATE TABLE suppliers (
  supplier_id INT AUTO_INCREMENT PRIMARY KEY,
  supplier_name VARCHAR(100) NOT NULL,
  contact_email VARCHAR(100) UNIQUE,
  phone_number VARCHAR(20),
  address TEXT,
  status ENUM('Active','Inactive') DEFAULT 'Active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- 3. SUPPLIER_MATERIALS (BẢNG TRUNG GIAN + GIÁ)
-- =====================================================
CREATE TABLE supplier_materials (
  supplier_id INT,
  material_id INT,
  supply_price DECIMAL(15,2) NOT NULL,
  PRIMARY KEY (supplier_id, material_id),
  FOREIGN KEY (supplier_id) REFERENCES suppliers(supplier_id) ON DELETE CASCADE,
  FOREIGN KEY (material_id) REFERENCES materials(material_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- 4. USERS
-- =====================================================
CREATE TABLE users (
  admin_id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) UNIQUE NOT NULL,
  password VARCHAR(255) NOT NULL,
  full_name VARCHAR(100),
  phone_number VARCHAR(15),
  address VARCHAR(255),
  role ENUM('Admin','Customer') DEFAULT 'Customer',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- 5. PURCHASE ORDERS
-- =====================================================
CREATE TABLE purchase_orders (
  order_id INT AUTO_INCREMENT PRIMARY KEY,
  supplier_id INT NOT NULL,
  admin_id INT NOT NULL,
  order_date DATETIME DEFAULT CURRENT_TIMESTAMP,
  expected_date DATETIME NOT NULL,
  actual_date DATETIME,
  total_amount DECIMAL(15,2) DEFAULT 0,
  order_status ENUM('Pending','Completed','Cancelled') DEFAULT 'Pending',
  FOREIGN KEY (supplier_id) REFERENCES suppliers(supplier_id),
  FOREIGN KEY (admin_id) REFERENCES users(admin_id)
) ENGINE=InnoDB;

-- =====================================================
-- 6. ORDER DETAILS
-- =====================================================
CREATE TABLE order_details (
  order_id INT,
  material_id INT,
  quantity INT NOT NULL,
  unit_price DECIMAL(15,2) NOT NULL,
  PRIMARY KEY (order_id, material_id),
  FOREIGN KEY (order_id) REFERENCES purchase_orders(order_id) ON DELETE CASCADE,
  FOREIGN KEY (material_id) REFERENCES materials(material_id)
) ENGINE=InnoDB;

-- =====================================================
-- DỮ LIỆU MẪU
-- =====================================================

-- Users
INSERT INTO users (username, password, full_name, phone_number, address, role) VALUES
('admin','123456','Quản trị viên','0911223344','Trung tâm điều hành','Admin'),
('staff01','123456','Nhân viên nhập kho','0988776655','Kho số 1','Customer');

-- Materials
INSERT INTO materials (material_name, unit, description, image_url) VALUES
('Hạt Cà Phê Arabica','Kg','Cà phê nguyên chất từ Đà Lạt', 'https://images.unsplash.com/photo-1559056199-641a0ac8b55e?w=500'),
('Sữa Tươi Tiệt Trùng','Thùng','Thùng 48 hộp 180ml', 'https://images.unsplash.com/photo-1550583724-b2692b85b150?w=500'),
('Trà Đen Phúc Long','Gói','Gói 500g trà thượng hạng', 'https://images.unsplash.com/photo-1594631252845-29fc4cc8cde9?w=500'),
('Đường Cát Trắng','Bao','Bao 50kg đường tinh luyện', 'https://images.unsplash.com/photo-1581441363689-1f3c3c414635?w=500');

-- Suppliers
INSERT INTO suppliers (supplier_name, contact_email, phone_number, address) VALUES
('Nông Trại Đà Lạt','dalatfarm@gmail.com','0911223344','Đà Lạt, Lâm Đồng'),
('Nhà Máy Sữa Vinamilk','vinamilk@gmail.com','0988776655','Bình Dương'),
('Tổng Kho Nguyên Liệu','tongkho@gmail.com','0900112233','TP.HCM');

-- Supplier Materials (giá NCC)
INSERT INTO supplier_materials VALUES
(1,1,280000), -- Nông Trại Đà Lạt bán Cà Phê
(2,2,350000), -- Vinamilk bán Sữa
(3,3,120000), -- Tổng Kho bán Trà
(3,4,950000); -- Tổng Kho bán Đường

-- Purchase order
INSERT INTO purchase_orders (supplier_id, admin_id, expected_date, total_amount)
VALUES (1,1,'2026-06-01',12000000);

-- Order details
INSERT INTO order_details VALUES
(1,1,50,240000);