-- QLine Queuing System - database schema + sample data
-- Import this file into an EXISTING empty database (phpMyAdmin > Import).
-- Create the database first (CREATE DATABASE qline_db;), then import this file into it.
SET NAMES utf8mb4;
SET time_zone = '+08:00';   -- sample tickets use Philippine time, same as the app
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS queue_tickets;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS departments;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  student_no VARCHAR(20) NULL,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','staff','student') NOT NULL DEFAULT 'student',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE departments (
  department_id INT AUTO_INCREMENT PRIMARY KEY,
  department_name VARCHAR(80) NOT NULL UNIQUE,
  location VARCHAR(100) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE services (
  service_id INT AUTO_INCREMENT PRIMARY KEY,
  department_id INT NOT NULL,
  service_name VARCHAR(100) NOT NULL,
  prefix CHAR(1) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT fk_services_department FOREIGN KEY (department_id)
    REFERENCES departments(department_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE queue_tickets (
  ticket_id INT AUTO_INCREMENT PRIMARY KEY,
  ticket_number VARCHAR(10) NOT NULL,
  user_id INT NOT NULL,
  service_id INT NOT NULL,
  status ENUM('waiting','serving','done','cancelled','skipped') NOT NULL DEFAULT 'waiting',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  called_at DATETIME NULL,
  completed_at DATETIME NULL,
  served_by INT NULL,
  CONSTRAINT fk_tickets_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE RESTRICT,
  CONSTRAINT fk_tickets_service FOREIGN KEY (service_id) REFERENCES services(service_id) ON DELETE RESTRICT,
  CONSTRAINT fk_tickets_staff FOREIGN KEY (served_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default accounts (passwords are bcrypt hashes made with password_hash())
--   admin@qline.test   / Admin@123
--   staff@qline.test   / Staff@123
--   student@qline.test / Student@123   (all sample students use this password)
INSERT INTO users (user_id, student_no, full_name, email, password_hash, role) VALUES
(1, NULL, 'QLine Administrator', 'admin@qline.test', '$2y$10$F3HXmuC3OAR5klIaVE/hgOOaThtUC3MMFfA8NKB4/DKUqyK4dnkRC', 'admin'),
(2, NULL, 'Registrar Staff', 'staff@qline.test', '$2y$10$VL3Ux9qT5OJS4cssYz7Cb.B8zExvgu9MNTY7gsNeuCaHg0N890Vq2', 'staff'),
(3, NULL, 'Cashier Staff', 'cashier@qline.test', '$2y$10$VL3Ux9qT5OJS4cssYz7Cb.B8zExvgu9MNTY7gsNeuCaHg0N890Vq2', 'staff'),
(4, '2023-0001', 'Sample Student', 'student@qline.test', '$2y$10$Avn3uOs8ZKkFhVCIAoUqkucHGRqjobRgC9UD/UzRv4CBj3W4Vn7qe', 'student'),
(5, '2023-0002', 'Maria Santos', 'maria@qline.test', '$2y$10$Avn3uOs8ZKkFhVCIAoUqkucHGRqjobRgC9UD/UzRv4CBj3W4Vn7qe', 'student'),
(6, '2023-0003', 'Juan Dela Cruz', 'juan@qline.test', '$2y$10$Avn3uOs8ZKkFhVCIAoUqkucHGRqjobRgC9UD/UzRv4CBj3W4Vn7qe', 'student'),
(7, '2023-0004', 'Angela Reyes', 'angela@qline.test', '$2y$10$Avn3uOs8ZKkFhVCIAoUqkucHGRqjobRgC9UD/UzRv4CBj3W4Vn7qe', 'student'),
(8, '2023-0005', 'Mark Villanueva', 'markv@qline.test', '$2y$10$Avn3uOs8ZKkFhVCIAoUqkucHGRqjobRgC9UD/UzRv4CBj3W4Vn7qe', 'student'),
(9, '2023-0006', 'Patricia Gomez', 'patricia@qline.test', '$2y$10$Avn3uOs8ZKkFhVCIAoUqkucHGRqjobRgC9UD/UzRv4CBj3W4Vn7qe', 'student');

INSERT INTO departments (department_id, department_name, location) VALUES
(1, 'Registrar', 'Ground Floor, Admin Building'),
(2, 'Cashier', 'Ground Floor, Admin Building');

INSERT INTO services (service_id, department_id, service_name, prefix, is_active) VALUES
(1, 1, 'Request Transcript of Records', 'R', 1),
(2, 1, 'Enrollment Concerns', 'E', 1),
(3, 2, 'Tuition Payment', 'C', 1),
(4, 2, 'Refund Request', 'F', 1);

-- Sample tickets for today (so the dashboard has data)
INSERT INTO queue_tickets (ticket_number, user_id, service_id, status, created_at, called_at, completed_at, served_by) VALUES
('R001', 5, 1, 'done',      NOW() - INTERVAL 90 MINUTE, NOW() - INTERVAL 80 MINUTE, NOW() - INTERVAL 70 MINUTE, 2),
('R002', 6, 1, 'done',      NOW() - INTERVAL 85 MINUTE, NOW() - INTERVAL 68 MINUTE, NOW() - INTERVAL 55 MINUTE, 2),
('R003', 7, 1, 'skipped',   NOW() - INTERVAL 80 MINUTE, NOW() - INTERVAL 54 MINUTE, NOW() - INTERVAL 50 MINUTE, 2),
('R004', 8, 1, 'serving',   NOW() - INTERVAL 40 MINUTE, NOW() - INTERVAL 5 MINUTE, NULL, 2),
('R005', 9, 1, 'waiting',   NOW() - INTERVAL 20 MINUTE, NULL, NULL, NULL),
('E001', 5, 2, 'done',      NOW() - INTERVAL 75 MINUTE, NOW() - INTERVAL 60 MINUTE, NOW() - INTERVAL 45 MINUTE, 2),
('E002', 6, 2, 'waiting',   NOW() - INTERVAL 15 MINUTE, NULL, NULL, NULL),
('C001', 7, 3, 'done',      NOW() - INTERVAL 70 MINUTE, NOW() - INTERVAL 62 MINUTE, NOW() - INTERVAL 58 MINUTE, 3),
('C002', 8, 3, 'done',      NOW() - INTERVAL 60 MINUTE, NOW() - INTERVAL 50 MINUTE, NOW() - INTERVAL 44 MINUTE, 3),
('C003', 9, 3, 'serving',   NOW() - INTERVAL 30 MINUTE, NOW() - INTERVAL 3 MINUTE, NULL, 3),
('C004', 5, 3, 'waiting',   NOW() - INTERVAL 25 MINUTE, NULL, NULL, NULL),
('C005', 6, 3, 'waiting',   NOW() - INTERVAL 10 MINUTE, NULL, NULL, NULL),
('C006', 7, 3, 'cancelled', NOW() - INTERVAL 35 MINUTE, NULL, NULL, NULL),
('F001', 8, 4, 'waiting',   NOW() - INTERVAL 12 MINUTE, NULL, NULL, NULL);
