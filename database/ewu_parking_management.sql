-- ============================================================
-- EWU Smart Parking Management System
-- Database: ewu_parking_management
-- East West University - CSE302 Database Systems Final Project
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- Commented out for compatibility with shared hosting like InfinityFree / cPanel
-- DROP DATABASE IF EXISTS ewu_parking_management;
-- CREATE DATABASE ewu_parking_management
--   CHARACTER SET utf8mb4
--   COLLATE utf8mb4_unicode_ci;
-- USE ewu_parking_management;

-- ------------------------------------------------------------
-- 1. users
-- ------------------------------------------------------------
CREATE TABLE users (
  user_id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ewu_id        VARCHAR(20)  NOT NULL,
  full_name     VARCHAR(100) NOT NULL,
  email         VARCHAR(120) NOT NULL,
  phone         VARCHAR(20)  DEFAULT NULL,
  password      VARCHAR(255) NOT NULL,
  role          ENUM('Admin','Student','Faculty','Security') NOT NULL DEFAULT 'Student',
  status        ENUM('Active','Inactive','Pending','Rejected') NOT NULL DEFAULT 'Pending',
  remember_token VARCHAR(64) DEFAULT NULL,
  last_login    DATETIME DEFAULT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  UNIQUE KEY uk_users_ewu_id (ewu_id),
  UNIQUE KEY uk_users_email (email),
  KEY idx_users_role (role),
  KEY idx_users_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. vehicle_categories
-- ------------------------------------------------------------
CREATE TABLE vehicle_categories (
  category_id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_name VARCHAR(50)  NOT NULL,
  description   VARCHAR(255) DEFAULT NULL,
  status        ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (category_id),
  UNIQUE KEY uk_category_name (category_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. parking_floors
-- ------------------------------------------------------------
CREATE TABLE parking_floors (
  floor_id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  floor_name    VARCHAR(50)  NOT NULL,
  floor_level   INT NOT NULL DEFAULT 0,
  total_slots   INT UNSIGNED NOT NULL DEFAULT 0,
  description   VARCHAR(255) DEFAULT NULL,
  status        ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (floor_id),
  UNIQUE KEY uk_floor_name (floor_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. parking_slots
-- ------------------------------------------------------------
CREATE TABLE parking_slots (
  slot_id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  floor_id      INT UNSIGNED NOT NULL,
  slot_number   VARCHAR(20)  NOT NULL,
  slot_type     ENUM('Car','Motorcycle','Bicycle','Reserved','VIP') NOT NULL DEFAULT 'Car',
  status        ENUM('Available','Occupied','Reserved','Maintenance') NOT NULL DEFAULT 'Available',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (slot_id),
  UNIQUE KEY uk_floor_slot (floor_id, slot_number),
  KEY idx_slot_status (status),
  KEY idx_slot_type (slot_type),
  CONSTRAINT fk_slots_floor
    FOREIGN KEY (floor_id) REFERENCES parking_floors (floor_id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. vehicles
-- ------------------------------------------------------------
CREATE TABLE vehicles (
  vehicle_id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id              INT UNSIGNED NOT NULL,
  category_id          INT UNSIGNED NOT NULL,
  registration_number  VARCHAR(30)  NOT NULL,
  brand                VARCHAR(50)  DEFAULT NULL,
  model                VARCHAR(50)  DEFAULT NULL,
  colour               VARCHAR(30)  DEFAULT NULL,
  registration_date    DATE DEFAULT NULL,
  status               ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  created_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (vehicle_id),
  UNIQUE KEY uk_registration (registration_number),
  KEY idx_vehicles_user (user_id),
  KEY idx_vehicles_category (category_id),
  CONSTRAINT fk_vehicles_user
    FOREIGN KEY (user_id) REFERENCES users (user_id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_vehicles_category
    FOREIGN KEY (category_id) REFERENCES vehicle_categories (category_id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. bookings
-- ------------------------------------------------------------
CREATE TABLE bookings (
  booking_id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id         INT UNSIGNED NOT NULL,
  vehicle_id      INT UNSIGNED NOT NULL,
  slot_id         INT UNSIGNED NOT NULL,
  booking_date    DATE NOT NULL,
  start_time      TIME NOT NULL,
  end_time        TIME NOT NULL,
  booking_status  ENUM('Pending','Approved','Checked In','Completed','Cancelled')
                  NOT NULL DEFAULT 'Pending',
  notes           TEXT DEFAULT NULL,
  approved_by     INT UNSIGNED DEFAULT NULL,
  approved_at     DATETIME DEFAULT NULL,
  cancelled_at    DATETIME DEFAULT NULL,
  cancel_reason   VARCHAR(255) DEFAULT NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (booking_id),
  KEY idx_bookings_user (user_id),
  KEY idx_bookings_vehicle (vehicle_id),
  KEY idx_bookings_slot (slot_id),
  KEY idx_bookings_date (booking_date),
  KEY idx_bookings_status (booking_status),
  KEY idx_bookings_datetime (booking_date, start_time, end_time),
  CONSTRAINT fk_bookings_user
    FOREIGN KEY (user_id) REFERENCES users (user_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_bookings_vehicle
    FOREIGN KEY (vehicle_id) REFERENCES vehicles (vehicle_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_bookings_slot
    FOREIGN KEY (slot_id) REFERENCES parking_slots (slot_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_bookings_approver
    FOREIGN KEY (approved_by) REFERENCES users (user_id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT chk_booking_time CHECK (end_time > start_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 7. entry_exit_logs
-- ------------------------------------------------------------
CREATE TABLE entry_exit_logs (
  log_id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_id    INT UNSIGNED NOT NULL,
  checked_by    INT UNSIGNED NOT NULL,
  entry_time    DATETIME DEFAULT NULL,
  exit_time     DATETIME DEFAULT NULL,
  remarks       VARCHAR(255) DEFAULT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (log_id),
  KEY idx_logs_booking (booking_id),
  KEY idx_logs_checked_by (checked_by),
  KEY idx_logs_entry (entry_time),
  CONSTRAINT fk_logs_booking
    FOREIGN KEY (booking_id) REFERENCES bookings (booking_id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_logs_security
    FOREIGN KEY (checked_by) REFERENCES users (user_id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 8. parking_history
-- ------------------------------------------------------------
CREATE TABLE parking_history (
  history_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_id    INT UNSIGNED NOT NULL,
  user_id       INT UNSIGNED NOT NULL,
  vehicle_id    INT UNSIGNED NOT NULL,
  slot_id       INT UNSIGNED NOT NULL,
  action        ENUM('Booked','Approved','Cancelled','Entered','Exited','Completed') NOT NULL,
  action_by     INT UNSIGNED DEFAULT NULL,
  action_time   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  details       VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (history_id),
  KEY idx_history_booking (booking_id),
  KEY idx_history_user (user_id),
  KEY idx_history_action (action),
  KEY idx_history_time (action_time),
  CONSTRAINT fk_history_booking
    FOREIGN KEY (booking_id) REFERENCES bookings (booking_id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_history_user
    FOREIGN KEY (user_id) REFERENCES users (user_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_history_vehicle
    FOREIGN KEY (vehicle_id) REFERENCES vehicles (vehicle_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_history_slot
    FOREIGN KEY (slot_id) REFERENCES parking_slots (slot_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_history_actor
    FOREIGN KEY (action_by) REFERENCES users (user_id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- SAMPLE DATA
-- Password for all demo accounts: Password@123
-- Hash generated with password_hash(..., PASSWORD_DEFAULT)
-- ============================================================

-- All demo accounts use password: Password@123
INSERT INTO users (ewu_id, full_name, email, phone, password, role, status, last_login) VALUES
('ADMIN001', 'System Administrator', 'admin@ewubd.edu', '01700000001',
 '$2y$12$Wp9a51tbTnTv9p2XJ.r3ve6QInhkBDDpYTVQzIZxwpyvf2hkn3PTq', 'Admin', 'Active', NOW()),
('2020-1-60-001', 'Rahim Ahmed', 'rahim@student.ewubd.edu', '01700000002',
 '$2y$12$Wp9a51tbTnTv9p2XJ.r3ve6QInhkBDDpYTVQzIZxwpyvf2hkn3PTq', 'Student', 'Active', NOW()),
('2020-1-60-002', 'Karim Hassan', 'karim@student.ewubd.edu', '01700000003',
 '$2y$12$Wp9a51tbTnTv9p2XJ.r3ve6QInhkBDDpYTVQzIZxwpyvf2hkn3PTq', 'Student', 'Active', NULL),
('2021-2-60-015', 'Nusrat Jahan', 'nusrat@student.ewubd.edu', '01700000004',
 '$2y$12$Wp9a51tbTnTv9p2XJ.r3ve6QInhkBDDpYTVQzIZxwpyvf2hkn3PTq', 'Student', 'Active', NULL),
('FAC-001', 'Dr. Fatima Rahman', 'fatima@ewubd.edu', '01700000005',
 '$2y$12$Wp9a51tbTnTv9p2XJ.r3ve6QInhkBDDpYTVQzIZxwpyvf2hkn3PTq', 'Faculty', 'Active', NOW()),
('FAC-002', 'Prof. Mahbub Alam', 'mahbub@ewubd.edu', '01700000006',
 '$2y$12$Wp9a51tbTnTv9p2XJ.r3ve6QInhkBDDpYTVQzIZxwpyvf2hkn3PTq', 'Faculty', 'Active', NULL),
('SEC-001', 'Kamal Hossain', 'security@ewubd.edu', '01700000007',
 '$2y$12$Wp9a51tbTnTv9p2XJ.r3ve6QInhkBDDpYTVQzIZxwpyvf2hkn3PTq', 'Security', 'Active', NOW()),
('SEC-002', 'Jamal Uddin', 'security2@ewubd.edu', '01700000008',
 '$2y$12$Wp9a51tbTnTv9p2XJ.r3ve6QInhkBDDpYTVQzIZxwpyvf2hkn3PTq', 'Security', 'Active', NULL);

INSERT INTO vehicle_categories (category_name, description, status) VALUES
('Car', 'Four-wheeler passenger vehicles', 'Active'),
('Motorcycle', 'Two-wheeler motorcycles and scooters', 'Active'),
('Bicycle', 'Non-motorized bicycles', 'Active'),
('SUV', 'Sport Utility Vehicles', 'Active');

INSERT INTO parking_floors (floor_name, floor_level, total_slots, description, status) VALUES
('Basement B1', -1, 12, 'Underground parking - Cars & SUVs', 'Active'),
('Ground Floor', 0, 10, 'Main entrance level - Mixed', 'Active'),
('Level 1', 1, 10, 'First floor - Cars & Motorcycles', 'Active'),
('Level 2', 2, 8, 'Second floor - Faculty Reserved & VIP', 'Active');

INSERT INTO parking_slots (floor_id, slot_number, slot_type, status) VALUES
-- Basement B1
(1, 'B1-01', 'Car', 'Available'),
(1, 'B1-02', 'Car', 'Available'),
(1, 'B1-03', 'Car', 'Available'),
(1, 'B1-04', 'Car', 'Available'),
(1, 'B1-05', 'Car', 'Available'),
(1, 'B1-06', 'Car', 'Available'),
(1, 'B1-07', 'SUV', 'Available'),
(1, 'B1-08', 'SUV', 'Available'),
(1, 'B1-09', 'Car', 'Available'),
(1, 'B1-10', 'Car', 'Available'),
(1, 'B1-11', 'Car', 'Maintenance'),
(1, 'B1-12', 'Car', 'Available'),
-- Ground Floor
(2, 'G-01', 'Car', 'Available'),
(2, 'G-02', 'Car', 'Available'),
(2, 'G-03', 'Motorcycle', 'Available'),
(2, 'G-04', 'Motorcycle', 'Available'),
(2, 'G-05', 'Motorcycle', 'Available'),
(2, 'G-06', 'Bicycle', 'Available'),
(2, 'G-07', 'Bicycle', 'Available'),
(2, 'G-08', 'Car', 'Available'),
(2, 'G-09', 'Car', 'Available'),
(2, 'G-10', 'Car', 'Available'),
-- Level 1
(3, 'L1-01', 'Car', 'Available'),
(3, 'L1-02', 'Car', 'Available'),
(3, 'L1-03', 'Car', 'Available'),
(3, 'L1-04', 'Car', 'Available'),
(3, 'L1-05', 'Motorcycle', 'Available'),
(3, 'L1-06', 'Motorcycle', 'Available'),
(3, 'L1-07', 'Car', 'Available'),
(3, 'L1-08', 'Car', 'Available'),
(3, 'L1-09', 'Car', 'Available'),
(3, 'L1-10', 'Car', 'Available'),
-- Level 2 (Faculty / VIP)
(4, 'L2-01', 'Reserved', 'Available'),
(4, 'L2-02', 'Reserved', 'Available'),
(4, 'L2-03', 'Reserved', 'Available'),
(4, 'L2-04', 'VIP', 'Available'),
(4, 'L2-05', 'VIP', 'Available'),
(4, 'L2-06', 'Car', 'Available'),
(4, 'L2-07', 'Car', 'Available'),
(4, 'L2-08', 'Car', 'Available');

UPDATE parking_floors f
SET total_slots = (SELECT COUNT(*) FROM parking_slots s WHERE s.floor_id = f.floor_id);

INSERT INTO vehicles (user_id, category_id, registration_number, brand, model, colour, registration_date, status) VALUES
(2, 1, 'DHAKA-METRO-GA-11-1234', 'Toyota', 'Corolla', 'White', '2022-01-15', 'Active'),
(2, 2, 'DHAKA-METRO-HA-22-5678', 'Honda', 'CB150', 'Black', '2023-03-20', 'Active'),
(3, 1, 'DHAKA-METRO-GA-33-9012', 'Honda', 'Civic', 'Silver', '2021-06-10', 'Active'),
(4, 2, 'DHAKA-METRO-HA-44-3456', 'Yamaha', 'FZ', 'Blue', '2023-08-05', 'Active'),
(5, 1, 'DHAKA-METRO-GA-55-7890', 'Toyota', 'Camry', 'Black', '2020-11-22', 'Active'),
(5, 4, 'DHAKA-METRO-GA-66-1122', 'Mitsubishi', 'Pajero', 'Grey', '2019-04-18', 'Active'),
(6, 1, 'DHAKA-METRO-GA-77-3344', 'Nissan', 'Sunny', 'Red', '2022-09-30', 'Active');

INSERT INTO bookings (user_id, vehicle_id, slot_id, booking_date, start_time, end_time, booking_status, notes, approved_by, approved_at) VALUES
(2, 1, 1, CURDATE(), '08:00:00', '12:00:00', 'Approved', 'Morning class', 1, NOW()),
(2, 2, 15, CURDATE(), '13:00:00', '17:00:00', 'Pending', 'Afternoon lab', NULL, NULL),
(3, 3, 2, CURDATE(), '09:00:00', '14:00:00', 'Approved', NULL, 1, NOW()),
(5, 5, 33, CURDATE(), '08:30:00', '16:00:00', 'Checked In', 'Faculty parking', 1, DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(4, 4, 16, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '10:00:00', '15:00:00', 'Pending', NULL, NULL, NULL),
(6, 7, 23, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '09:00:00', '13:00:00', 'Completed', NULL, 1, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(2, 1, 3, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '08:00:00', '11:00:00', 'Completed', NULL, 1, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(5, 6, 34, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '08:00:00', '17:00:00', 'Pending', 'Conference day', NULL, NULL);

-- Mark checked-in slot as occupied
UPDATE parking_slots SET status = 'Occupied' WHERE slot_id = 33;
UPDATE parking_slots SET status = 'Reserved' WHERE slot_id IN (1, 2);

INSERT INTO entry_exit_logs (booking_id, checked_by, entry_time, exit_time, remarks) VALUES
(4, 7, DATE_SUB(NOW(), INTERVAL 30 MINUTE), NULL, 'Faculty vehicle entered'),
(6, 7, DATE_SUB(NOW(), INTERVAL 1 DAY) + INTERVAL 9 HOUR, DATE_SUB(NOW(), INTERVAL 1 DAY) + INTERVAL 13 HOUR, 'Completed visit'),
(7, 8, DATE_SUB(NOW(), INTERVAL 2 DAY) + INTERVAL 8 HOUR, DATE_SUB(NOW(), INTERVAL 2 DAY) + INTERVAL 11 HOUR, 'Student visit');

INSERT INTO parking_history (booking_id, user_id, vehicle_id, slot_id, action, action_by, action_time, details) VALUES
(1, 2, 1, 1, 'Booked', 2, DATE_SUB(NOW(), INTERVAL 3 HOUR), 'Booking created'),
(1, 2, 1, 1, 'Approved', 1, DATE_SUB(NOW(), INTERVAL 2 HOUR), 'Approved by admin'),
(2, 2, 2, 15, 'Booked', 2, DATE_SUB(NOW(), INTERVAL 1 HOUR), 'Booking created'),
(3, 3, 3, 2, 'Booked', 3, DATE_SUB(NOW(), INTERVAL 4 HOUR), 'Booking created'),
(3, 3, 3, 2, 'Approved', 1, DATE_SUB(NOW(), INTERVAL 3 HOUR), 'Approved by admin'),
(4, 5, 5, 33, 'Booked', 5, DATE_SUB(NOW(), INTERVAL 5 HOUR), 'Booking created'),
(4, 5, 5, 33, 'Approved', 1, DATE_SUB(NOW(), INTERVAL 4 HOUR), 'Approved by admin'),
(4, 5, 5, 33, 'Entered', 7, DATE_SUB(NOW(), INTERVAL 30 MINUTE), 'Vehicle entered campus'),
(6, 6, 7, 23, 'Booked', 6, DATE_SUB(NOW(), INTERVAL 2 DAY), 'Booking created'),
(6, 6, 7, 23, 'Approved', 1, DATE_SUB(NOW(), INTERVAL 2 DAY), 'Approved by admin'),
(6, 6, 7, 23, 'Entered', 7, DATE_SUB(NOW(), INTERVAL 1 DAY), 'Vehicle entered'),
(6, 6, 7, 23, 'Exited', 7, DATE_SUB(NOW(), INTERVAL 1 DAY), 'Vehicle exited'),
(6, 6, 7, 23, 'Completed', 7, DATE_SUB(NOW(), INTERVAL 1 DAY), 'Parking completed'),
(7, 2, 1, 3, 'Completed', 8, DATE_SUB(NOW(), INTERVAL 2 DAY), 'Parking completed');
