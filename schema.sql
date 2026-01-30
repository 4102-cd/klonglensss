
-- Create Database (run once in MySQL)
-- CREATE DATABASE klonglens CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users(
  id INT AUTO_INCREMENT PRIMARY KEY,
  first_name VARCHAR(100) NOT NULL,
  last_name VARCHAR(100) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  email VARCHAR(255) UNIQUE NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS profiles(
  user_id INT PRIMARY KEY,
  national_id VARCHAR(13),
  address TEXT,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS equipment(
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  brand VARCHAR(100) NOT NULL,
  category ENUM('camera','lens','accessory') NOT NULL,
  description TEXT,
  price_per_day DECIMAL(10,2) NOT NULL,
  stock INT DEFAULT 1,
  image VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bookings(
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  equipment_id INT NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  total_price DECIMAL(10,2) NOT NULL,
  status ENUM('pending','confirmed','cancelled') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
  INDEX(equipment_id, start_date, end_date)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reviews(
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  equipment_id INT NOT NULL,
  rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
  comment TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Seed sample equipment
INSERT INTO equipment (name, brand, category, description, price_per_day, stock, image) VALUES
('Canon EOS R6 Mark II', 'Canon', 'camera', 'ฟูลเฟรมสำหรับงานเอนกประสงค์ ภาพนิ่งและวิดีโอ', 1200.00, 2, 'https://www.ec-mall.com/media/catalog/product/cache/55b8d9149c90ec27221b7d1ab8c3d7ed/c/_/c_a_canon-eos-r6-mark-ii-2.webp'),
('Sony A7 IV', 'Sony', 'camera', 'กล้องมิลเลอร์เลสคุณภาพสูง 4K60', 1400.00, 2, 'https://www.zoomcamera.net/wp-content/uploads/2021/10/Sony-Alpha-a7-IV-A7M4-Mirrorless-Digital-Camera-Body-Only-1.jpg'),
('Nikon z6 II', 'Nikon', 'camera', 'ฟิลลิ่งสีสวย คมชัด น้ำหนักเบา', 800.00, 1, 'https://www.zoomcamera.net/wp-content/uploads/2020/12/Nikon-Z6-III-Mirrorless-Camera-1.jpg'),
('RF 24-70mm f/2.8L', 'Canon', 'lens', 'ซูมมาตรฐานเอนกประสงค์ รูรับแสงกว้าง', 700.00, 2, 'https://th.canon/media/image/2019/08/27/b7c374f6bc5444e3a2104090eff89670_RF24-70mm+f2.8L+IS+USM_main.png'),
('FE 70-200mm f/2.8 GM', 'Sony', 'lens', 'เทเลซูมสุดคม เหมาะกับกีฬาและพอร์ตเทรต', 900.00, 1, 'https://store.sony.co.th/cdn/shop/products/a65cd33eef9edbf78f679c7e43bb1a2f_400x.png?v=1752830449'),
('Tripod Carbon Travel', 'Generic', 'accessory', 'ขาตั้งคาร์บอน น้ำหนักเบา พกพาสะดวก', 150.00, 3, 'https://www.zoomcamera.net/wp-content/uploads/2021/11/Nicefoto-Home-studio-Set-III-06.jpg');
