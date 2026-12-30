-- CarSphere team demo. Import once from phpMyAdmin (server level).
-- NEW database only. No DROP, TRUNCATE or changes to the two old databases.
-- Currency USD. Admin: admin / admin123. Customer: sabbir / web123.
CREATE DATABASE IF NOT EXISTS carsphere_merged CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE carsphere_merged;

CREATE TABLE IF NOT EXISTS admins (
  display_name VARCHAR(100) NULL,
  email VARCHAR(254) NULL,
  UNIQUE KEY admin_email_unique (email),
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(254) NOT NULL UNIQUE,
  phone VARCHAR(20) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  nid_license VARCHAR(50) NOT NULL DEFAULT '',
  address VARCHAR(255) NOT NULL DEFAULT '',
  photo VARCHAR(100) NOT NULL DEFAULT '',
  status VARCHAR(60) NOT NULL DEFAULT 'Active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- One row per vehicle. Write brand, name and availability only for these derived fields.
CREATE TABLE IF NOT EXISTS cars (
  id INT AUTO_INCREMENT PRIMARY KEY,
  brand VARCHAR(100) NOT NULL,
  name VARCHAR(100) NOT NULL,
  model_name VARCHAR(201) GENERATED ALWAYS AS (CONCAT(brand,' ',name)) STORED,
  engine VARCHAR(100) NOT NULL DEFAULT '',
  power VARCHAR(50) NOT NULL DEFAULT '',
  top_speed VARCHAR(50) NOT NULL DEFAULT '',
  seats INT NULL,
  price DECIMAL(14,2) NOT NULL,
  description TEXT NULL,
  image VARCHAR(255) NOT NULL DEFAULT '',
  photo_data MEDIUMBLOB NULL,
  availability VARCHAR(20) NOT NULL DEFAULT 'Available',
  available TINYINT(1) GENERATED ALWAYS AS (availability = 'Available') STORED,
  CHECK (availability IN ('Available','Reserved','Sold')),
  CHECK (price > 0),
  CHECK (seats IS NULL OR seats > 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_code VARCHAR(20) NOT NULL UNIQUE,
  user_id INT NOT NULL,
  car_id INT NOT NULL,
  car_model VARCHAR(201) NOT NULL,
  unit_price DECIMAL(16, 2) NOT NULL,
  tax_amount DECIMAL(16, 2) NOT NULL DEFAULT 0.00,
  total_amount DECIMAL(16, 2) NOT NULL,
  delivery_date DATE NOT NULL,
  delivery_address VARCHAR(255) NOT NULL,
  payment_method VARCHAR(50) NOT NULL,
  payment_status VARCHAR(30) NOT NULL DEFAULT 'Pending',
  transaction_ref VARCHAR(50) NOT NULL DEFAULT '',
  order_status VARCHAR(30) NOT NULL DEFAULT 'Pending',
  cancel_reason VARCHAR(500) NOT NULL DEFAULT '',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_orders_car FOREIGN KEY (car_id) REFERENCES cars(id) ON DELETE RESTRICT,
  CHECK (order_status IN ('Pending','Confirmed','In Transit','Delivered','Cancellation Requested','Cancelled')),
  CHECK (payment_status IN ('Pending','Paid','Refunded')),
  CHECK (unit_price >= 0 AND tax_amount >= 0 AND total_amount = unit_price + tax_amount),
  INDEX history (user_id, created_at),
  INDEX reporting (order_status, payment_status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS contact_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  message TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS feedback (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
  message TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO admins (username,password_hash) VALUES ('admin','$2y$12$8W/VpOkzeEgvPxCud/MReuUQrajsF/1dfcanXis3rSwfD8Stf4YeO');
INSERT IGNORE INTO users (id,full_name,username,email,phone,password_hash,address)
  VALUES (1,'Sabbir Ahmed','sabbir','sabbir@example.com','01700000001','$2y$12$xifMa10LUKRLBWAsYp0lYeAfH0xUIpseES.SzLa1VdWATBx.Mel/a','Uttara, Dhaka');

INSERT IGNORE INTO cars (id,brand,name,price,image,engine,power,top_speed,seats,description,availability) VALUES
(1,'Lamborghini','Aventador SVJ',520000,'l.png','6.5L V12','759 hp','350 km/h',2,'A high-performance flagship super sports car with a roaring naturally aspirated V12 engine.','Sold'),
(2,'Rolls-Royce','Phantom Series II',470000,'rr.png','6.75L Twin-Turbo V12','563 hp','250 km/h',5,'The pinnacle of luxury motoring with an ultra-smooth V12 and a magic carpet ride.','Reserved'),
(3,'Bugatti','Chiron Pur Sport',3600000,'bug.png','8.0L W16 Quad-Turbo','1500 hp','350 km/h',2,'A track-focused hypercar with a big rear wing and explosive agility.','Available'),
(4,'Mercedes-Benz','G 65 AMG Final Edition',300000,'mb.png','6.0L Twin-Turbo V12','621 hp','230 km/h',5,'An exclusive luxury SUV with an iconic boxy design and bronze trim.','Available'),
(5,'Tesla','Cybertruck',80000,'tesla.png','Electric Tri-Motor','845 hp','209 km/h',5,'A futuristic electric pickup truck with a stainless-steel body and huge towing power.','Reserved');

-- Initial demo orders for Sabbir Ahmed
INSERT IGNORE INTO orders
  (id, order_code, user_id, car_id, car_model, unit_price, tax_amount, total_amount, delivery_date, delivery_address, payment_method, payment_status, transaction_ref, order_status, created_at)
VALUES
  (1, 'ORD-101', 1, 1, 'Lamborghini Aventador SVJ', 520000.00, 26000.00, 546000.00, '2026-11-10', 'Uttara, Dhaka', 'Bank Transfer', 'Paid', 'TXN-2026-84101', 'Delivered','2026-10-01 10:00:00'),
  (2, 'ORD-102', 1, 2, 'Rolls-Royce Phantom Series II', 470000.00, 23500.00, 493500.00, '2026-11-25', 'Uttara, Dhaka', 'Credit / Debit Card', 'Paid', 'TXN-2026-84102', 'Confirmed','2026-11-01 10:00:00'),
  (3, 'ORD-103', 1, 5, 'Tesla Cybertruck', 80000.00, 4000.00, 84000.00, '2026-12-28', 'Uttara, Dhaka', 'Cash on Delivery', 'Pending', 'TXN-2026-84103', 'Pending','2026-12-01 10:00:00');
