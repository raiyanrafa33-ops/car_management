CREATE DATABASE IF NOT EXISTS car_management
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE car_management;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(254) NOT NULL UNIQUE,
  phone VARCHAR(20) NOT NULL,
  nid_license VARCHAR(50) NOT NULL DEFAULT '',
  address VARCHAR(255) NOT NULL DEFAULT '',
  password_hash VARCHAR(255) NOT NULL,
  photo VARCHAR(100) NOT NULL DEFAULT '',
  role VARCHAR(20) NOT NULL DEFAULT 'customer',
  status VARCHAR(60) NOT NULL DEFAULT 'Active (Verified Customer)',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS cars (
  id INT AUTO_INCREMENT PRIMARY KEY,
  model_name VARCHAR(120) NOT NULL UNIQUE,
  engine VARCHAR(100) NOT NULL,
  power VARCHAR(50) NOT NULL,
  top_speed VARCHAR(50) NOT NULL,
  seats INT NOT NULL,
  price DECIMAL(12, 2) NOT NULL,
  image VARCHAR(100) NOT NULL,
  available TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_code VARCHAR(20) NOT NULL UNIQUE,
  user_id INT NOT NULL,
  car_id INT NOT NULL,
  car_model VARCHAR(120) NOT NULL,
  unit_price DECIMAL(12, 2) NOT NULL,
  tax_amount DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  total_amount DECIMAL(12, 2) NOT NULL,
  delivery_date DATE NOT NULL,
  delivery_address VARCHAR(255) NOT NULL,
  payment_method VARCHAR(50) NOT NULL,
  payment_status VARCHAR(30) NOT NULL DEFAULT 'Pending',
  transaction_ref VARCHAR(50) NOT NULL DEFAULT '',
  order_status VARCHAR(30) NOT NULL DEFAULT 'Pending',
  cancel_reason VARCHAR(500) NOT NULL DEFAULT '',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_orders_car FOREIGN KEY (car_id) REFERENCES cars(id)
);

-- Demo accounts (re-importing does not overwrite existing accounts)
-- Demo customer: sabbir / web123
-- Demo admin: admin / admin123
INSERT IGNORE INTO users
  (id, full_name, username, email, phone, nid_license, address, password_hash, role, status)
VALUES
  (1, 'Sabbir Ahmed', 'sabbir', 'sabbir.carsphere@gmail.com', '01712345678', 'DL-90821-BD', 'Uttara, Dhaka',
   '$2y$12$T8.N0WernPqBsQ2OygrYv.tEPt3COkfc7AYuQswVZCb8TPEkIc/di', 'customer', 'Active (Verified Customer)'),
  (2, 'Administrator', 'admin', 'admin@carsphere.com', '01700000000', 'ADMIN-001', 'CarSphere HQ, Dhaka',
   '$2y$12$Dm6V33y50Mle6Ju20SFqCOZyiBTKkI9v4574WyeoEpd.HRzpz9uG6', 'admin', 'Active (Administrator)');

-- Featured cars
INSERT IGNORE INTO cars
  (id, model_name, engine, power, top_speed, seats, price, image, available)
VALUES
  (1, 'Lamborghini Aventador SVJ', '6.5L V12', '759 hp', '350 km/h', 2, 520000.00, 'l.png', 1),
  (2, 'Rolls-Royce Phantom Series II', '6.75L Twin-Turbo V12', '563 hp', '250 km/h', 5, 470000.00, 'rr.png', 1),
  (3, 'Bugatti Chiron Pur Sport', '8.0L W16 Quad-Turbo', '1500 hp', '350 km/h', 2, 3600000.00, 'bug.png', 1),
  (4, 'Mercedes-Benz G 65 AMG', '6.0L Twin-Turbo V12', '621 hp', '230 km/h', 5, 300000.00, 'mb.png', 1),
  (5, 'Tesla Cybertruck', 'Electric Tri-Motor', '845 hp', '209 km/h', 5, 80000.00, 'tesla.png', 1);

-- Initial demo orders for Sabbir Ahmed
INSERT IGNORE INTO orders
  (id, order_code, user_id, car_id, car_model, unit_price, tax_amount, total_amount, delivery_date, delivery_address, payment_method, payment_status, transaction_ref, order_status)
VALUES
  (1, 'ORD-101', 1, 1, 'Lamborghini Aventador SVJ', 520000.00, 26000.00, 546000.00, '2026-11-10', 'Uttara, Dhaka', 'Bank Transfer', 'Paid', 'TXN-2026-84101', 'Delivered'),
  (2, 'ORD-102', 1, 2, 'Rolls-Royce Phantom Series II', 470000.00, 23500.00, 493500.00, '2026-11-25', 'Uttara, Dhaka', 'Credit / Debit Card', 'Paid', 'TXN-2026-84102', 'Confirmed'),
  (3, 'ORD-103', 1, 5, 'Tesla Cybertruck', 80000.00, 4000.00, 84000.00, '2026-12-28', 'Uttara, Dhaka', 'Cash on Delivery', 'Pending', 'TXN-2026-84103', 'Pending');
