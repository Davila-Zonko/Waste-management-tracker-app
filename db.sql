-- EcoTrack Waste Management Database Schema
CREATE DATABASE IF NOT EXISTS ecotrack CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ecotrack;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  avatar VARCHAR(255) DEFAULT NULL,
  location VARCHAR(150) DEFAULT NULL,
  role ENUM('user','admin') DEFAULT 'user',
  is_active TINYINT(1) DEFAULT 1,
  preferred_unit ENUM('kg','liters') DEFAULT 'kg',
  email_notifications TINYINT(1) DEFAULT 1,
  app_notifications TINYINT(1) DEFAULT 1,
  theme VARCHAR(10) DEFAULT 'light',
  reset_token VARCHAR(100) DEFAULT NULL,
  reset_expires DATETIME DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE waste_categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  icon VARCHAR(10) DEFAULT '♻️',
  color VARCHAR(20) DEFAULT '#22c55e',
  is_recyclable TINYINT(1) DEFAULT 1,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO waste_categories (name, icon, color, is_recyclable) VALUES
  ('Plastic',  '🧴', '#3b82f6', 1),
  ('Glass',    '🍾', '#06b6d4', 1),
  ('Organic',  '🌿', '#22c55e', 1),
  ('Metal',    '🔩', '#f59e0b', 1),
  ('Paper',    '📄', '#8b5cf6', 1),
  ('General',  '🗑️', '#6b7280', 0);

CREATE TABLE waste_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  category_id INT NOT NULL,
  weight DECIMAL(8,2) DEFAULT NULL,
  volume DECIMAL(8,2) DEFAULT NULL,
  unit ENUM('kg','liters') DEFAULT 'kg',
  log_date DATE NOT NULL,
  notes TEXT DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (category_id) REFERENCES waste_categories(id)
);

CREATE TABLE recycling_goals (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  target_percent INT DEFAULT 70,
  month INT NOT NULL,
  year INT NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE badges (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  badge_type VARCHAR(50) NOT NULL,
  earned_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE pickup_zones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  description TEXT DEFAULT NULL,
  is_active TINYINT(1) DEFAULT 1
);

INSERT INTO pickup_zones (name, description) VALUES
  ('Zone A - Downtown', 'City center coverage area'),
  ('Zone B - Suburbs North', 'Northern residential areas'),
  ('Zone C - Suburbs South', 'Southern residential areas');

CREATE TABLE pickups (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  zone_id INT DEFAULT NULL,
  waste_type VARCHAR(80) NOT NULL,
  pickup_date DATE NOT NULL,
  time_slot VARCHAR(30) NOT NULL,
  status ENUM('pending','confirmed','completed','cancelled') DEFAULT 'pending',
  reminder_sent TINYINT(1) DEFAULT 0,
  notes TEXT DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (zone_id) REFERENCES pickup_zones(id)
);

CREATE TABLE notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  message TEXT NOT NULL,
  type VARCHAR(30) DEFAULT 'info',
  is_read TINYINT(1) DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Default admin account (password: Admin@1234)
INSERT INTO users (name, email, password, role) VALUES
  ('EcoTrack Admin', 'admin@ecotrack.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');
